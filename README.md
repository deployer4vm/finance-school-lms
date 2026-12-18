# Finance School

Finance School adalah rancangan platform pendidikan keuangan yang menggabungkan kemampuan LMS Smart Academy dan ekosistem pembelajaran StartMuslim menggunakan sistem Synapse baru.

Dokumentasi ini merupakan acuan perencanaan dan implementasi, bukan pernyataan bahwa fitur telah dibangun atau siap produksi.

## Mulai membaca

1. [Indeks, status, dan keputusan proyek](docs/README.md)
2. [Konsep bisnis dan ruang lingkup](docs/01-konsep-bisnis.md)
3. [Kebutuhan produk, role, dan aturan bisnis](docs/02-kebutuhan-dan-aturan-bisnis.md)
4. [DFD dan flowchart proses](docs/03-dfd-dan-flowchart.md)
5. [ERD dan kamus data](docs/04-erd-dan-kamus-data.md)
6. [Arsitektur dan integrasi](docs/05-arsitektur-dan-integrasi.md)
7. [Roadmap, migrasi, pengujian, dan release](docs/06-roadmap-dan-delivery.md)

## Isi workspace saat baseline

```text
finance-school/
├── base/                  # Package engine vm-engine/synapse
├── module/
│   ├── synapps-auth/
│   ├── synapps-fallback/
│   ├── synmod-cms/
│   ├── synmod-fm/
│   ├── synmod-example/    # Referensi implementasi
│   └── v3-sample/         # Aplikasi Laravel sample; calon acuan host
├── app/                   # Host Finance School, dependency dan environment sendiri
└── docs/                  # Blueprint Finance School
```

Host lokal telah diinisialisasi; status verifikasi dan batas cakupannya ada di [fase 0](docs/07-fase-0-kesiapan-dan-keputusan.md). Repo sample tetap menjadi referensi terpisah.

## Menjalankan host lokal

Gunakan PHP 8.5, Node 22.12+ dalam major 22, serta Composer modern. Jalankan dari `app/`, dengan executable yang benar pada PATH. Dependency lokal membutuhkan folder `base/` dan `module/` dalam susunan workspace ini; app belum merupakan artifact production mandiri.

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan synapps:config
php artisan migrate --no-interaction
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Langkah copy/key hanya untuk instalasi baru, jangan menimpa `.env` yang sudah dipakai. Untuk SQLite baru, buat file kosong `app/database/database.sqlite` sebelum migration jika belum tersedia. Environment lokal saat ini sudah dibuat dan dimigrasi, sehingga tidak perlu mengulang inisialisasi key.

Verifikasi fondasi yang sudah terpasang:

```sh
sh bin/check-foundation
```

`PHP_BIN=php85 sh bin/check-foundation` dapat dipakai bila nama executable PHP 8.5 adalah `php85`. Pastikan Node 22 berada di PATH. `composer test` hanya menjalankan suite Foundation; suite demo/package lama dari sample tidak dinyatakan lulus.

## Role dan admin awal

Jalankan dari `app/`:

```sh
php artisan db:seed --class=AcademyRolesSeeder
php artisan academy:admin email-anda@example.com --name="Nama Administrator"
```

Ganti contoh email/nama dengan identitas admin yang sebenarnya. Command meminta password tersembunyi minimal 12 karakter beserta konfirmasi, menolak akun/email yang sudah ada, dan membuat audit event. Role yang diberikan adalah Platform Admin, bukan developer bypass. Tidak ada password pada argumen command atau akun default. Command menolak mode `--no-interaction`.

Admin dibuat dengan email belum terverifikasi dan OTP aktif; gunakan alur verifikasi/resend aplikasi. Pada environment lokal pesan memakai log, bukan pengiriman SMTP nyata. Jangan membagikan isi log atau OTP. Command provisioning tidak mengirim pesan secara otomatis.

Role dasar: WebDev (`dev`) adalah level tertinggi, diikuti Super Admin (`super-admin`) dan Platform Admin (`admin`), Reviewer, Instructor, Finance Operator dan Student (`user`, mengikuti default registrasi auth). Seeder idempotent dan tidak mereset permission yang sudah diedit. Instructor memperoleh izin membuat draft serta membaca/mengubah kelas miliknya atau kelas yang ditugaskan kepadanya. Admin dapat mengelola seluruh draft sesuai izin ACL. Reviewer mendapat izin review pada kelas yang ditugaskan kepadanya; finance belum memperoleh izin mutasi akademik.

Fondasi data pada modul `academy` dan `commerce` sudah tersedia. Pengelolaan identitas draft kelas dan katalog publik sudah dapat digunakan. Editor modul/materi, penugasan, review/publikasi, dan revisi versi sudah tersedia. Upload privat, player bacaan/video/audio/PDF, progress, dan akses pilot melalui console sudah tersedia. Evaluasi akhir pilihan ganda dan sertifikat digital sudah tersedia. Checkout memakai simulator lokal atau Payment Hub untuk VA sesuai konfigurasi environment. Lihat [gate rilis dan staging](docs/06-roadmap-dan-delivery.md#kandidat-rilis-produksi).

## Kelas dan katalog — tahap awal 27 November 2026 (histori)

- Publik: `/academy/courses` untuk katalog/pencarian (12 kelas per halaman), `/academy/courses/{slug}` untuk ringkasan, silabus, dan preview bacaan.
- Pengelola: `/apps/academy/courses` untuk daftar (20 per halaman), pembuatan, dan perubahan identitas draft. Menu **Kelas** mengikuti ACL Synapse.
- Form menerima judul, alamat kelas (slug), dan ringkasan. Identitas pembuat, UUID, status draft, dan nomor versi ditetapkan server. Tidak ada tombol publikasi pada tahap ini.
- Instruktur hanya dapat melihat/mengubah kelas buatan sendiri atau kelas yang ditugaskan kepadanya; assignment pengajar belum memiliki UI.
- Versi yang memiliki tanggal terbit dan kelas berstatus selain draft ditolak bila diubah melalui endpoint draft. Revisi konten terbit memerlukan workflow versi baru pada tahap selanjutnya.
- Katalog memilih versi tertinggi yang sudah terbit dengan tanggal tidak di masa depan, hanya pada kelas berstatus published. Draft, arsip dan revisi mendatang tidak tampil.
- Preview publik saat ini hanya **bacaan** yang ditandai `is_preview`. Isi materi lain dan konfigurasi lesson tidak dikirim pada halaman publik. Bacaan ditampilkan sebagai teks yang di-escape; belum mendukung rich text/media player.
- Database lokal belum diisi kelas demo atau akun baru. Untuk mencoba backend, buat admin melalui command interaktif di atas. Jangan mengubah status database secara manual untuk melewati workflow publikasi.

Verifikasi: suite Foundation **68 tes / 165 assertion lulus**, Pint pada berkas terkait lulus, Vite production build berhasil. Tampilan katalog kosong dan pencarian diperiksa manual melalui browser pada ukuran biasa dan layar kecil. Backend, silabus berisi materi, dan batas preview diuji melalui feature test terisolasi; belum diperiksa manual memakai akun admin. Ini belum deployment atau pengujian seluruh suite vendor.


## Editor materi, review, dan publikasi — tahap editorial 27 November 2026 (histori)

Buka menu **Kelas → Modul dan review**. Halaman `/apps/academy/courses/{publicId}/curriculum` mengelola versi terkini; form identitas tetap tersedia melalui tautan **Identitas kelas**.

1. Admin membuat draft, lalu menetapkan instruktur dan reviewer aktif pada bagian **Instruktur dan reviewer**. Reviewer harus memiliki izin review dan berbeda dari pembuat serta instruktur kelas. Pengaju juga tidak boleh menjadi reviewer persetujuannya sendiri.
2. Admin/instruktur yang berwenang menambahkan modul dan materi, lalu mengatur urutannya. Urutan lebih kecil tampil lebih dahulu; jika sama, ID menjadi pembeda. Modul hanya dapat dihapus setelah semua materinya dihapus. Penghapusan draft memerlukan tombol konfirmasi dan belum memiliki pemulihan.
3. Materi mendukung bacaan teks biasa serta referensi sumber HTTPS untuk video/audio/dokumen. Hanya bacaan dapat diberi preview publik. URL sumber disimpan pada konfigurasi materi dan tidak ditampilkan pada halaman publik; sumber tersebut belum diputar/diunduh oleh peserta. Belum tersedia upload aset, rich text, quiz, assignment, atau live session pada editor ini.
4. Pilih aturan **semua materi wajib diselesaikan**, serta kebijakan **tanpa sertifikat** atau **pemeriksaan kelulusan sebelum sertifikat**. Pilihan wajib eksplisit; tidak ada kebijakan default yang dianggap disetujui. Ini konfigurasi editorial: progress, pemeriksaan kelulusan, dan penerbitan sertifikat belum aktif.
5. **Ajukan untuk review** memvalidasi judul/ringkasan, instruktur dan reviewer independen, kebijakan, modul yang berisi materi, sumber/isi yang valid, serta minimal satu materi wajib. Draft yang belum lengkap tetap draft dan menampilkan alasan penolakan.
6. Saat **menunggu review**, konten, aturan, dan penugasan terkunci. Reviewer yang ditugaskan dapat menyetujui atau meminta perbaikan dengan catatan wajib. Permintaan perbaikan mengembalikan versi ke draft.
7. Admin dengan izin publikasi memilih **Terbitkan kelas** setelah persetujuan. Status reviewer/persetujuan dan kesiapan konten diperiksa lagi; judul, ringkasan, silabus, dan bacaan preview versi ini tampil di katalog. Publikasi tidak menjual atau memberikan akses belajar secara otomatis.
8. Penulis yang berwenang dapat **menarik pengajuan** saat review atau setelah disetujui, dengan alasan wajib. Persetujuan dibatalkan; versi harus direview kembali. Gunakan ini bila pengajuan perlu diperbaiki atau reviewer perlu diganti.
9. Setelah terbit, gunakan **Buat draft revisi**. Identitas versi, aturan dan kurikulum disalin ke versi berikutnya dengan ID baru; approval tidak disalin. Course tetap published, versi lama tetap tampil sampai revisi lolos review dan diterbitkan. Slug yang pernah terbit tidak dapat diganti melalui editor. Enrollment yang sudah ada tetap terikat pada versi sebelumnya.

Izin terpisah: `academy.courses` untuk authoring scoped, `academy.review` untuk reviewer yang ditugaskan, `academy.publish` untuk penerbitan, dan `academy.assignments` untuk penugasan oleh admin. Seeder idempotent tidak menimpa permission yang sebelumnya diubah. Reviewer dapat membaca kelas tugasnya, tanpa mendapat hak mengubah materi. Riwayat submit, keputusan, penarikan, publikasi, dan pembuatan revisi dicatat bersama aktor, waktu, versi, dan catatan.

Migration tambahan `2026_11_27_030052_add_course_editorial_workflow.php` menambahkan status editorial pada course version, tabel reviewer, serta event editorial; versi yang sudah memiliki `published_at` ditandai published saat migrasi. Operasi editorial menggunakan transaksi dan mengunci course/versi; token versi menolak form kurikulum dari versi yang sudah digantikan. Kesiapan concurrency pada MySQL/PostgreSQL belum diuji; verifikasi saat ini memakai SQLite.

Hasil: **96 tes / 322 assertion lulus**, Pint lulus, Vite production build berhasil. Tes mencakup editor, object scope, source/preview, readiness, review independen, penarikan, penguncian, publikasi, penyalinan revisi, dan enrollment pin. Snapshot halaman dari fixture tes diperiksa melalui browser pada desktop dan 390 px; ini pemeriksaan visual, bukan E2E form submission melalui akun sungguhan. Tidak ada akun, kelas demo, atau publikasi nyata yang dibuat di database aplikasi lokal.


## Upload privat dan learning player — tahap pembelajaran 27 November 2026 (histori)

### Cara menyiapkan materi

1. Buka **Kelas → Modul dan review**, lalu tambah/edit materi dengan jenis bacaan, video, audio, atau dokumen. Untuk media, pilih **Upload file privat setelah menyimpan materi**, kemudian simpan identitas materi terlebih dahulu.
2. Buka **Upload file materi** pada materi yang baru disimpan. Format video: MP4/WebM; audio: MP3/WAV/OGG; dokumen: PDF. Maksimal **100 MB per file**, dengan pemeriksaan ekstensi dan MIME sesuai jenis materi. Video harus memakai codec yang dapat diputar browser; belum ada transcoding atau adaptive streaming.
3. File disimpan pada disk lokal privat `storage/app/private/academy-materials`, dengan nama acak dan metadata terpisah. Tidak menggunakan disk publik File Manager, symlink publik, atau URL file mentah. Pengelola/reviewer yang berhak dapat membuka file melalui endpoint pemeriksaan khusus.
4. Upload/ganti file hanya diizinkan pada draft versi terkini. Revisi menyalin referensi asset lama; penggantian membuat asset baru dan tidak menghapus file versi sebelumnya. Asset tidak dimutasi di tempat. Pembersihan file yang tidak lagi direferensikan belum tersedia, sehingga jangan menghapus file lama secara manual.
5. Ajukan review dan publikasikan seperti workflow editorial. **Media non-bacaan kini wajib memiliki upload privat yang tersedia**, bukan sekadar referensi URL. Referensi HTTPS lama tetap dapat disimpan sebagai catatan draft, tetapi tidak diputar oleh player atau dianggap memenuhi kesiapan publikasi. Preview publik tetap khusus bacaan.

PHP lokal saat pemeriksaan memiliki `upload_max_filesize=200M` dan `post_max_size=200M`, sehingga cukup untuk batas aplikasi 100 MB. Pada server tujuan periksa PHP web/FPM dan batas body reverse proxy; CLI lokal bukan bukti konfigurasi server produksi. Upload belum mendukung resume/chunk, CDN privat, storage S3, atau konversi format.

### Akses peserta untuk pilot

Peserta harus mempunyai akun aktif dan hak akses (entitlement) yang aktif. Player tidak membuat grant gratis dari request peserta. Integrasi pembelian/subscription belum membuat grant otomatis; operator console dapat memberikan akses pilot secara eksplisit dari direktori `app/`:

```sh
php artisan academy:access peserta@example.com dasar-perencanaan-keuangan --until="2027-01-01T23:59:59+07:00"
# Alternatif jika operator memang memilih tanpa tanggal akhir:
php artisan academy:access peserta@example.com dasar-perencanaan-keuangan --no-expiry
# Mencabut hanya grant console-pilot:
php artisan academy:access peserta@example.com dasar-perencanaan-keuangan --revoke
```

Email, slug, dan tanggal di atas adalah contoh; gunakan identitas peserta/kelas sebenarnya dan masa akses yang telah diputuskan. Pilih tepat satu opsi. Command hanya untuk operator yang sudah memiliki akses console server; ini bukan endpoint peserta dan tidak mengautentikasi operator melalui akun web. Perubahan dicatat pada activity log sebagai sumber console. Grant aktif yang sudah ada tidak diam-diam diperpanjang; cabut dahulu bila perlu mengganti masa berlakunya. Pencabutan tidak mengubah grant pembelian/subscription lain atau progress. Akun, role, enrollment, dan pembayaran tidak dibuat oleh command ini.

### Alur peserta dan progress

- Masuk ke akun, buka kelas di katalog, lalu pilih **Mulai atau lanjutkan belajar**. POST memeriksa hak akses dan membuat satu enrollment current pada versi terbit saat pertama dimulai. Pemanggilan ulang mempertahankan enrollment/versi yang sama.
- **Kelas saya** berada di `/academy/learning`. Player di `/academy/learning/{enrollmentId}/lessons/{lessonId?}` menampilkan daftar materi, bacaan teks yang di-escape, video/audio native, atau tautan PDF privat. Materi sebelumnya/berikutnya mengikuti urutan modul dan lesson. Urutan belum dikunci sebagai prerequisite.
- Semua request player, file, dan progress memeriksa akun aktif, pemilik enrollment, status enrollment, versi terbit, serta entitlement. ID lesson harus berada pada versi enrollment tersebut. Draft/revisi baru tidak dapat diminta melalui enrollment lama.
- File memakai endpoint berizin yang mendukung byte-range untuk video; respons media dan halaman player tidak boleh disimpan sebagai cache publik. Akses diperiksa lagi pada request file berikutnya setelah grant/subscription berakhir. Data yang sudah diterima atau buffer browser bukan mekanisme DRM.
- Posisi video/audio disimpan berkala sekitar **15 detik**, saat pause/akhir pemutaran, atau tombol **Simpan posisi sekarang**. Browser berusaha menyimpan saat halaman ditinggalkan; penutupan mendadak/offline dapat melewatkan kiriman terakhir. Pesan gagal tidak mengklaim tersimpan.
- Posisi terakhir dan posisi terjauh disimpan terpisah. Resume memulihkan posisi saat metadata siap; penunjuk `last_lesson_id` membuka materi terakhir yang disimpan, termasuk bila timestamp antar-kiriman sama.
- **Tandai materi selesai** adalah konfirmasi peserta setelah mempelajari materi, bukan bukti durasi tonton. Penyelesaian bersifat idempotent dan tidak dihapus oleh autosave berikutnya. Jumlah/persentase didasarkan pada materi wajib; materi opsional tidak mempercepat completion.
- Jika semua materi wajib selesai dan aturan versi adalah `all_mandatory_lessons`, enrollment menjadi `completed`. Ini penyelesaian pembelajaran, belum status lulus penilaian atau penerbitan sertifikat. Tidak ada ambang persentase tonton/retake/kelulusan otomatis yang diasumsikan.
- Grant berakhir atau dicabut membuat akses tidak aktif; progress tetap disimpan. Revisi terbit baru tidak memindahkan progress/enrollment lama. Membatalkan enrollment atau re-enroll otomatis belum disediakan bagi peserta.

Migration `2026_11_27_064529_create_academy_lesson_assets_and_progress.php` dan `2026_11_27_065425_add_last_lesson_to_academy_enrollments.php` sudah diterapkan lokal. Suite Foundation: **133 tes / 520 assertion lulus**; Pint dan build Vite berhasil, syntax JS diperiksa. Pengujian meliputi upload/MIME/ukuran, isolasi dan penggantian asset, Range, akses lintas akun/versi, expiry/subscription, enrollment idempotent, resume, completion dan command akses pilot.

Snapshot halaman fixture diuji di browser pada desktop dan 390 px: video contoh publik MDN berhasil diputar, posisi 2 detik berhasil dipulihkan, serta kegagalan penyimpanan menampilkan pesan yang benar. Endpoint akses/progress/streaming diuji melalui feature test SQLite; belum ada browser E2E upload-login-autosave ke database sungguhan, load test, atau uji database produksi. Tidak ada akun, grant, media pelajaran, atau enrollment nyata baru yang dibuat pada database aplikasi lokal. File contoh pratinjau berada di direktori sementara dan bukan materi produk.


## Assessment dan sertifikat — pembaruan terbaru 27 November 2026

### Menyiapkan evaluasi pada draft kelas

1. Buka **Kelas → Modul dan review → Atur evaluasi akhir**. Penulis yang memiliki izin dan scope kelas dapat membuat satu evaluasi akhir per course version. Reviewer yang ditugaskan dapat membacanya, termasuk kunci, sebagai bagian dari pemeriksaan editorial.
2. Isi judul, nilai minimum lulus (bilangan bulat 1–100), maksimal percobaan (1–20), jeda setelah gagal (0–10080 menit), serta mode tanpa batas waktu atau durasi 1–1440 menit. Pilihan wajib eksplisit; tidak ada nilai kelulusan/retake yang dipilih otomatis untuk produk. Rentang angka adalah batas teknis editor.
3. Kebijakan nilai yang didukung adalah **skor terbaik; setelah lulus tidak mengulang**. Sebelum lulus peserta dapat mencoba lagi selama batas percobaan dan cooldown mengizinkan. Semua soal berbobot sama.
4. Tambah minimal satu dan maksimal 100 soal pilihan ganda. Setiap soal berisi pertanyaan, empat pilihan berbeda, satu kunci jawaban, dan urutan. Soal/aturan dapat diubah atau dihapus hanya saat draft. Isian form yang gagal validasi dipertahankan agar dapat diperbaiki.
5. Di **Aturan kelas**, pilih kebijakan sertifikat: **tanpa sertifikat**, **pemeriksaan kelulusan reviewer**, atau **otomatis setelah evaluasi lulus dan materi wajib selesai**. Kebijakan otomatis tidak dapat diajukan bila evaluasi/soal belum lengkap.
6. Submit/review/publish mengunci evaluasi bersama kurikulum. Revisi course menyalin aturan dan soal dengan ID baru; attempt, progress, dan sertifikat peserta lama tetap mengikuti versi enrollment semula.

Evaluasi ini merupakan final assessment terpisah dari lesson. Bank soal bersama, randomisasi soal, essay, rubrik/tugas upload, pretest/module quiz, pengacakan pilihan, proctoring, reset attempt dan pengubahan nilai manual belum tersedia.

### Peserta mengikuti evaluasi

- Dari player pilih **Evaluasi akhir dan hasil**. Seluruh materi wajib harus selesai sebelum POST mulai evaluasi diizinkan. Membuka halaman belum memulai attempt; tombol mulai membuat attempt. Jika attempt aktif sudah ada, tombol mulai kembali melanjutkan attempt yang sama.
- Attempt menyimpan snapshot pertanyaan, pilihan, kunci, dan ambang lulus di server. Form peserta hanya menerima pertanyaan/pilihan, ID attempt, dan informasi waktu. Kunci/snapshot privat tidak dikirim, termasuk setelah gagal. Hasil menampilkan nilai agregat dan status; belum ada pembahasan per soal.
- Peserta menjawab semua soal dan mengirim. Jawaban baru tersimpan saat diterima server; belum ada autosave jawaban draft. Menutup/reload halaman dapat menghilangkan pilihan yang belum dikirim, tetapi tidak menghentikan batas waktu atau membuat attempt baru.
- Server memvalidasi seluruh ID soal dan pilihan dari snapshot, lalu menghitung nilai. Payload nilai/status lulus dari browser diabaikan. Kelulusan memakai perbandingan rasio tepat sebelum pembulatan tampilan, sehingga nilai pecahan di bawah ambang tidak dibulatkan menjadi lulus.
- Pada mode timed, deadline dihitung dari waktu server saat mulai. Kiriman yang diterima pada atau setelah deadline menjadi **expired**, nilai 0, dan menghabiskan satu percobaan meskipun jawabannya benar. Timer browser membantu mengirim saat habis; server tetap menentukan hasil bila JavaScript mati atau jam perangkat berubah.
- Attempt yang kedaluwarsa juga ditutup ketika peserta memulai lagi. Cooldown dihitung dari waktu selesai/deadline attempt terakhir. Habisnya batas/jeda ditolak server. Kiriman ulang pada attempt yang sudah selesai mengembalikan hasil lama; tidak menilai ulang atau menerbitkan sertifikat kedua.
- Seluruh route evaluasi memeriksa akun, pemilik enrollment, versi terbit, status enrollment, dan entitlement aktif. Attempt dari enrollment/evaluasi lain ditolak. Akses yang berakhir sebelum submit tidak dapat dipakai mengirim jawaban; riwayat tetap tersimpan.
- Bila versi memiliki evaluasi, status pembelajaran `completed` kini memerlukan materi wajib selesai **dan evaluasi lulus**. Autosave posisi tidak bisa melewati syarat ini dan tidak membatalkan kelulusan yang sudah diperoleh. Kelas lama tanpa evaluasi mempertahankan aturan penyelesaian materinya.

### Penerbitan dan pemeriksaan sertifikat

**Otomatis (`after_assessment`):** setelah attempt lulus, server memeriksa ulang materi wajib dan policy, lalu membuat sertifikat unik per enrollment dalam transaksi yang sama. Tidak ada endpoint peserta untuk membuat sertifikat dari ID/score bebas.

**Manual (`manual_review`):** reviewer membuka **Kelulusan dan sertifikat peserta** pada kurikulum kelas. Sertifikat dapat disetujui setelah materi wajib lengkap dan evaluasi lulus jika evaluasi dikonfigurasi. Reviewer harus aktif, mempunyai izin `academy.certificates.create`, ditugaskan ke kelas, dan berbeda dari peserta, pembuat kelas, serta instruktur kelas. Kelas manual tanpa evaluasi tetap dapat diperiksa berdasarkan aturan materi yang dipilih, untuk kompatibilitas kebijakan sebelumnya.

**Tanpa sertifikat (`none`):** peserta tetap dapat lulus evaluasi, tetapi sertifikat tidak diterbitkan. Bukan semua kelas wajib menyediakan sertifikat.

Setiap sertifikat membekukan nama peserta, judul/versi kelas, nama penerbit, nomor unik, dan tanggal terbit. Perubahan profil atau revisi kelas tidak mengubah dokumen lama. Penerbitan/revocation dicatat pada `academy_certificate_events`; actor otomatis bernilai null, persetujuan manual dan pencabutan mencatat akun pengelolanya.

Peserta membuka **Sertifikat saya** di `/academy/certificates`. Hanya pemilik yang dapat membuka dokumen lengkap. Akses dokumen yang sudah diperoleh tidak bergantung pada entitlement belajar yang masih aktif, tetapi akun tetap harus aktif. **Cetak / simpan PDF** memakai dialog cetak browser, dengan stylesheet A4 landscape. Ini sertifikat digital HTML siap cetak, **belum generator/download PDF server**, belum QR atau tanda tangan digital. Belum tersedia email sertifikat, template custom, masa kedaluwarsa, atau penggantian nama dokumen terbit.

Verifikasi publik menggunakan token acak 64 karakter, menampilkan nomor, kelas/versi, penerbit, tanggal, serta status berlaku/dicabut. Halaman ini tidak menampilkan nama peserta, email, nilai, alasan pencabutan, atau data akun, dan diberi noindex serta rate limit. Dokumen lengkap menyertakan URL verifikasinya. Status berlaku berarti record sistem belum dicabut, bukan tanda tangan kriptografis atau akreditasi eksternal.

Admin dengan izin `academy.certificates.update` dapat mencabut sertifikat dari halaman kelulusan dengan alasan wajib. Reviewer biasa tidak dapat mencabut. Record dan audit dipertahankan, verifikasi segera menunjukkan dicabut pada request berikutnya, dan permintaan penerbitan ulang tidak mengaktifkan kembali sertifikat yang sama. Mekanisme koreksi/reissue terpisah belum tersedia.

### Bukti verifikasi lokal

Migration `2026_11_27_083617_create_academy_assessments_and_certificates.php` sudah diterapkan. Role admin/reviewer mendapat permission sertifikat secara idempotent; perubahan permission yang sudah ada tidak direset. Tidak ada akun, nilai atau sertifikat sungguhan yang dibuat pada database aplikasi lokal.

Suite Foundation **161 tes / 692 assertion lulus**. Pint, syntax JavaScript, dan build Vite berhasil. Cakupan mencakup validasi soal/config, scope penulis, publikasi dan revisi, snapshot kunci, nilai/threshold, deadline tepat, expired attempt, cooldown/limit, isolasi peserta/versi, completion gate, penerbitan unik/manual, penolakan self-review, pencabutan, snapshot identitas, serta privasi halaman verifikasi.

Snapshot fixture evaluasi diperiksa pada desktop dan 390 px; tampilan sertifikat diperiksa pada desktop. Ini bukan browser E2E login-submit-terbit terhadap data sungguhan. File PDF hasil dialog cetak belum diekspor atau diperiksa lintas browser, pengujian concurrency/database produksi dan seluruh suite vendor belum dilakukan. Tidak ada dependency baru atau deployment produksi pada tahap ini.
