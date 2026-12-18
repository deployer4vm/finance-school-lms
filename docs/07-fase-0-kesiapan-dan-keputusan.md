# Fase 0 — kesiapan fondasi dan keputusan

Baseline audit lokal: 26 November 2026. Status terbaru (27 November 2026): **IN PROGRESS — fondasi lokal, player/progress, evaluasi pilihan ganda, dan sertifikat digital tersedia**.

Tabel audit awal di bawah dipertahankan sebagai histori. Hasil implementasi berikut membedakan pemeriksaan lokal dari CI remote dan kesiapan produksi.

## Hasil implementasi host lokal

### Evaluasi dan sertifikat — pembaruan terbaru

Pada 27 November 2026, satu evaluasi akhir pilihan ganda per course version sudah tersedia: editor aturan/soal, submit berdasarkan snapshot, timer dan batas percobaan server, cooldown, serta skor terbaik. Nilai minimum, jumlah percobaan, jeda, dan mode waktu harus dipilih eksplisit di draft dan diperiksa pada alur editorial. Revisi menyalin evaluasi; attempt lama tetap pada versi enrollment.

Materi wajib selesai menjadi prasyarat mulai evaluasi. Jika evaluasi ada, pembelajaran completed memerlukan evaluasi lulus; score browser tidak dipercaya. Sertifikat mendukung none/manual_review/after_assessment, unik per enrollment, snapshot identitas, persetujuan reviewer independen, pencabutan admin, serta verifikasi publik dengan data minimum. Dokumen berupa HTML siap cetak/simpan PDF melalui browser; belum generator PDF server, QR atau tanda tangan digital.

Bukti terbaru: **161 tes / 692 assertion lulus**, Pint, syntax JS, dan Vite build berhasil. Migration assessment/certificate telah diterapkan dan role disinkronkan tanpa membuat akun. UI evaluasi diperiksa pada desktop/390 px dan sertifikat pada desktop menggunakan fixture; belum browser E2E atau ekspor PDF lintas browser. Tidak ada penilaian atau sertifikat nyata yang diterbitkan.

Batas: pilihan ganda final assessment, tanpa essay/assignment grading, question bank/randomisasi, reset attempt, proctoring, atau penilaian manual per jawaban. Gate fase 0, kebijakan produk/kurikulum pilot, checkout/fulfillment, dan pengujian produksi yang belum selesai tetap terbuka. Bagian berikut merupakan histori implementasi sebelumnya.

### Upload dan learning player — histori tahap sebelumnya

Pada 27 November 2026, upload privat per materi (video MP4/WebM, audio MP3/WAV/OGG, PDF; maksimum 100 MB), pemeriksaan file oleh reviewer, dan player peserta sudah tersedia. Sumber media wajib diupload sebelum submit; referensi URL eksternal tidak dianggap materi siap putar. Asset lama dipertahankan ketika revisi mengganti file.

Peserta dengan entitlement aktif dapat mulai dari katalog, membuka Kelas saya, membaca/menonton/mendengarkan, membuka PDF, melanjutkan posisi terakhir, dan menandai materi selesai. Progress terikat enrollment dan versi, mencatat posisi terakhir/terjauh serta waktu penyelesaian. Penyelesaian semua materi wajib mengubah status pembelajaran menjadi completed; tidak menerbitkan sertifikat atau menghitung nilai. Akses player/media/progress diperiksa ulang terhadap pemilik, status akun/enrollment, versi, dan entitlement termasuk subscription.

Command operator `academy:access` menyediakan grant pilot dengan tanggal akhir eksplisit atau pilihan tanpa expiry, serta pencabutan grant pilot. Tidak membuat akun atau mengubah grant pembelian/subscription lain. Detail penggunaan ada pada README host.

Bukti terbaru: **133 tes / 520 assertion lulus**, Pint, syntax JS dan build Vite berhasil; kedua migration aset/progress dan last_lesson_id diterapkan lokal. Snapshot UI diperiksa pada desktop/390 px dengan pemutaran contoh video, resume, dan pesan gagal simpan. Kontrol akses dan persistence diuji dengan feature test SQLite, bukan browser E2E terhadap akun sungguhan. Tidak ada data pilot sungguhan yang diprovisioning.

Checkout/fulfillment otomatis, assessment, sertifikat, storage/transcoding skala produksi dan gate fase 0 yang belum selesai tetap pekerjaan selanjutnya. Status ini tidak menyatakan platform siap produksi. Bagian berikut merupakan histori implementasi sebelumnya.

### Editor kurikulum dan workflow editorial — histori tahap sebelumnya

Pada 27 November 2026, editor modul/materi, penugasan admin, kebijakan kelas, submit/review/publish, penarikan pengajuan, serta draft revisi sudah diimplementasikan. Status per versi: draft → in_review → approved → published. Reviewer dapat mengembalikan ke draft dengan catatan; penulis dapat menarik pengajuan dengan alasan, sehingga approval wajib diulang. Reviewer wajib independen dan ditugaskan. Konten dikunci selama review dan setelah approval/publikasi.

Versi revisi menyalin kurikulum dengan ID baru dan tanpa approval. Versi terbit sebelumnya tetap tampil sampai revisi dipublikasikan; enrollment lama tidak berpindah versi. Riwayat editorial dicatat pada tabel khusus. Migration editorial sudah diterapkan dan role reviewer/admin sudah disinkronkan tanpa membuat akun.

Bukti terbaru: **96 tes / 322 assertion lulus**, Pint lulus, build frontend berhasil. Snapshot UI dari fixture tes diperiksa pada desktop dan lebar 390 px; tidak ada klaim E2E melalui akun sungguhan. Reference video/audio/dokumen tersimpan sebagai URL HTTPS; baru bacaan yang mendukung preview publik. Player, asset upload, assessment/progress, fulfillment dan penerbitan sertifikat belum aktif. Kebijakan sertifikat harus dipilih eksplisit per kelas.

Fase 0 tetap terbuka karena CI remote, review schema/policy, dan kurikulum pilot belum selesai. Bagian implementasi sebelumnya berikut dipertahankan sebagai histori tahap.

### Pembaruan kelas dan katalog — 27 November 2026

Identitas draft kelas (judul, slug, ringkasan) dapat dibuat dan diedit melalui menu Kelas. Admin mengikuti ACL; instruktur dibatasi ke kelas yang dibuat atau ditugaskan kepadanya. Identitas pemilik/status/versi tidak dipercaya dari payload. Endpoint update menolak perubahan versi terbit dan kelas non-draft.

Katalog publik menampilkan versi terbaru yang sudah terbit, pencarian judul, paginasi, silabus, serta preview bacaan. Halaman publik tidak mengirim isi materi non-preview, konfigurasi lesson, atau URL media privat. Draft, arsip dan revisi mendatang tersembunyi.

Hasil terbaru: **68 tes / 165 assertion lulus**, format Pint dan build Vite berhasil. Katalog kosong/pencarian diperiksa di browser pada ukuran biasa dan layar kecil; backend serta silabus berisi materi diperiksa dengan feature test. Belum ada akun/admin atau kelas demo baru. Izin role lokal sudah disinkronkan tanpa mereset perubahan permission yang ada.

Batas tahap: editor ini baru identitas draft. Editor modul/lesson, assignment pengajar melalui UI, review/publikasi, revisi versi, learning path UI, checkout/subscription dan learning player masih pekerjaan berikutnya. Katalog kosong merupakan keadaan normal sebelum kurikulum pilot selesai dan workflow publikasi tersedia. Fase 0 belum dinyatakan selesai.

### Pembaruan role dan schema inti

- Modul directory `academy` dan `commerce` dibuat dengan kontrak module 2; keduanya lulus module validation. Autoload model/factory sudah terdaftar pada host.
- Migration `2026_11_26_081526_create_academy_foundation_tables.php` diterapkan ke SQLite lokal dan membuat 13 tabel domain. Course → version → module → lesson, instructor assignment, learning path/version/komponen, enrollment, subscription plan/katalog/periode, dan course entitlement tersedia sebagai fondasi data.
- Role seeder membuat enam role tanpa membuat akun: dev, admin, reviewer, instructor, finance, user. Slug `user` berarti Student karena dipakai default pendaftaran package auth. Pada pembaruan 27 November, instructor mendapat izin draft kelas dengan pembatasan pemilik/assignment; reviewer dan finance belum memiliki izin mutasi akademik. Platform admin mendapat izin awal CMS/FM dan pengelolaan user terbatas; tidak mendapat developer bypass.
- `academy:admin` menyediakan provisioning akun baru secara interaktif, password tersembunyi dan ter-hash, minimum 12 karakter/konfirmasi, OTP aktif, email belum verified, serta audit event. Akun lama tidak dipromosikan/reset. Tidak ada admin sungguhan yang dibuat pada database lokal (users tetap 0); identitas/password dipilih operator saat menjalankan command.
- Layanan `CourseAccess` memeriksa grant dan periode efektif di server. Subscription expired/cancelled/pending tidak memberi akses; grant pembelian yang masih valid tetap berlaku. Layanan ini belum dipasang pada endpoint player/download karena endpoint bisnis belum dibuat.
- FK gabungan mencegah enrollment memakai versi course lain serta grant memakai subscription user lain. Enrollment aktif ganda ditolak, histori cancelled dapat dipertahankan. Model subscription menolak akhir periode yang tidak lebih besar dari awal.
- Suite Foundation pada tahap schema: **49 test / 93 assertion lulus**, meliputi regresi fondasi sebelumnya serta role, provisioning, relasi/ownership, expiry, pembatalan terjadwal dan overlap pembelian. Ini belum pengujian MySQL, browser E2E, checkout, atau seluruh suite package.
- Harga plan, currency dan durasi dibiarkan nullable pada draft; tidak ada harga/durasi/auto-debit yang dianggap disetujui. Kebijakan penawaran dan validasi publish tetap pekerjaan berikutnya.

### Histori inisialisasi host

- Host baru dibuat pada `app/` dari file tracked sample. Sample dan engine tidak dipindahkan. Tidak menyalin `.env`, `.git`, vendor atau data lokal sample.
- Composer 2.11.3 dipakai melalui `/private/tmp/finance-school-composer.phar`; Composer global tidak diubah. Untuk setup berikutnya sediakan Composer modern sendiri, jangan mengandalkan keberadaan file temporary.
- Lock host baru memasang Synapse 4.1.0, auth 3.6.0, fallback 2.1.0, CMS 2.5.0, FM 2.2.0, Laravel 13.44.1 dan Livewire 4.4.10. Versi package lokal berasal dari metadata path repository sesuai versi checkout, bukan release baru yang dipublikasikan.
- Constraint engine pada composer.json Fallback/CMS/FM lokal diperluas ke `^4.0` sambil mempertahankan major 3. Perubahan belum di-commit/push; metadata baru tidak membuktikan semua fitur package kompatibel. Engine dan auth tidak membutuhkan perubahan source.
- Dependency accounting/CRM/region/queue/example tidak dipasang dalam host. Import JavaScript example dikeluarkan. Demo todos pada salinan host diarsipkan di `/private/tmp/finance-school-scaffold-reference/todos`; source asal tetap tersedia pada sample. Lock sample salinan dan workflow sample salinan juga diarsipkan pada direktori yang sama; tidak ada data sumber yang dihapus.
- Environment/key baru dan SQLite `app/database/database.sqlite` hanya untuk lokal. Email memakai log. Tidak membuat akun demo/admin atau menyentuh DB project lama.
- Migration fondasi lulus, termasuk schema auth/CMS/FM/fallback dan infrastruktur engine. Schema academy/commerce belum dibuat.
- Discovery/config berhasil; ada warning metadata legacy contract 1 dan `is_package` pada module.json. Warning belum ditutup, bukan error build.
- `npm ci` memakai Node 22.23.1; build berhasil setelah Vite `resolve.preserveSymlinks` mengatasi resolusi npm package dari symlink Composer.
- Foundation suite: **13 test / 24 assertion lulus**. Cakupan: home termasuk locale redirect, login, guest redirect, peserta tanpa backend access, admin tanpa permission, developer dapat membuka CMS/FM, route demo tidak aktif, pesan validasi Indonesia. Ini HTTP integration smoke, bukan browser E2E atau seluruh suite package.
- Composer manifest validation dan check-platform-reqs lulus. Audit pada saat Composer update melaporkan tidak ada advisory. Tidak ada audit keamanan menyeluruh yang diklaim.
- Pint pada test baru lulus. Perintah `--dirty` tidak tersedia karena host belum repository Git; formatting dilakukan dengan path eksplisit.
- Workflow GitHub sample yang memakai `composer setup` tidak diaktifkan pada host karena script/dependency/topologi repo berbeda. CI remote menunggu keputusan repository dan akses package private. Script lokal `app/bin/check-foundation` menyediakan gate build + test yang bisa dipakai runner setelah provisioning.

Source/referensi teknis: [Composer path repositories](https://getcomposer.org/doc/05-repositories.md#path), [Laravel HTTP testing](https://laravel.com/framework/docs/http-tests), dan [Vite preserveSymlinks](https://vite.dev/config/shared-options.html#resolve-preservesymlinks). Bukti lulus di atas berasal dari eksekusi lokal, bukan dari dokumentasi eksternal.

## Arah produk dari percakapan

Konsep: calon peserta melihat katalog/silabus/preview dan materi publik, memperoleh akses melalui pembelian kelas satuan, paket, atau subscription, kemudian belajar dan memenuhi syarat sertifikat.

Konfirmasi pengguna: learning path, kelas/program satuan, dan subscription masuk scope peluncuran. Subscription memberi akses katalog tertentu selama periode aktif; lama akses pembelian satuan dan learning path belum ditetapkan. Peluncuran menggunakan satu website Sekolah Keuangan untuk semua peserta. Dashboard institusi, domain/branding khusus, serta tenant isolation menjadi pengembangan lanjutan.

### Tiga pilihan produk

| Pilihan | Pengalaman peserta | Hak akses |
|---|---|---|
| Kelas/program satuan | Memilih satu program dan menyelesaikan materi/evaluasinya | Program yang dibeli, mengikuti masa akses penawaran |
| Learning path | Mengikuti rangkaian kelas dengan urutan dan target kompetensi | Kelas dalam path sesuai penawaran dan aturan progression |
| Subscription | Mengakses katalog yang termasuk paket selama periode aktif | Hanya resource yang termasuk plan dan periode aktif |

Learning path adalah struktur pembelajaran, subscription adalah cara memperoleh akses. Apakah sebuah learning path termasuk subscription ditentukan konfigurasi penawaran; tidak semua kelas/path otomatis termasuk semua plan. Bundle biasa adalah paket komersial beberapa kelas dan tidak otomatis menjadi learning path. Scope bundle mandiri belum diputuskan terpisah.

Satu akun dapat memiliki beberapa sumber akses. Subscription berakhir tidak mencabut hak pembelian lain yang masih valid, dan tidak menghapus histori belajar. Sertifikat program memerlukan syarat kelulusan program; sertifikat learning path tersendiri masih perlu kebijakan yang disepakati. Auto-renewal subscription belum diputuskan.

## Evidence teknis

| Pemeriksaan | Hasil | Implikasi |
|---|---|---|
| Workspace | base, enam checkout dalam module, docs | Root belum repository Git; belum ada app/ |
| Git package | Semua checkout terpantau bersih saat audit | Tidak ada perubahan source aplikasi dari audit ini |
| Engine lokal | base composer alias 4.1.x-dev; PHP ^8.5, Laravel ^13.0, Livewire ^4.0 | Target stack baru perlu integrasi engine 4 |
| Lock sample | Synapse v3.12.2, auth v3.5.1, Laravel v13.43.0, Livewire v4.4.9 | Lock bukan bukti penggunaan base lokal terbaru |
| Auth lokal | Menerima Synapse ^3.10 atau ^4.0 | Constraint engine 4 sudah tersedia |
| CMS/FM/Fallback/Example | Masing-masing masih membatasi engine ke major 3 | Resolusi normal dengan engine lokal 4 tidak selaras |
| Host sample | Meminta accounting, CRM, region dan queue selain fondasi | Perlu seleksi dependency Finance School |
| Path repository sample | packages/synmod-accounting, packages/synmod-crm, packages/synmod-region tidak ada | composer install sample belum dapat dianggap reproducible |
| Vendor | Tidak tersedia pada base/sample yang diperiksa | Belum bisa menjalankan suite atau Artisan host |
| PHP | php85 tersedia, 8.5.13 | Runtime calon host tersedia |
| Extension PHP | pdo_sqlite, pdo_mysql, mbstring, xml, zip, gd, intl, openssl loaded | Pemeriksaan awal extension lulus; bukan platform check seluruh dependency |
| Node default | v10.24.0 | Tidak cocok dengan dependency frontend sample |
| Node alternatif | v22.23.1 tersedia dan bisa dijalankan | Dapat dipilih eksplisit tanpa mengganti default sistem |
| Frontend lock | Vite 8.2.2 dan Laravel Vite Plugin 3.2.0 meminta Node ^20.19.0 atau >=22.12.0 | Node 22.23.1 memenuhi engine deklaratif |
| Composer shell | 2.6.6, menampilkan deprecation pada PHP aktif | Gunakan Composer kompatibel PHP 8.5 untuk host setelah verifikasi |
| CI sample | PHP 8.5, Node 22, composer setup dan ci:check | Workflow tersedia, belum terbukti berjalan untuk workspace baru |
| Konfigurasi CMS sample | analytics.fake = true | Data demo harus ditinjau sebelum aplikasi nyata |

Versi dependency di tabel berasal dari manifest dan lockfile, bukan installed vendor. Percobaan memuat library Semver internal Composer melalui URL phar gagal karena lokasi internal tidak tersedia; tidak ada hasil solver Composer yang diklaim lulus. Konflik major diidentifikasi dari constraint manifest.

Sumber: `../base/composer.json`, `../module/*/composer.json`, `../module/v3-sample/composer.lock`, `../module/v3-sample/package-lock.json`, `../module/v3-sample/.github/workflows/tests.yml`, dan `../module/v3-sample/synapps/config/modules.json` relatif terhadap docs.

## Rancangan tindakan teknis

1. Gunakan aplikasi host Finance School terpisah dari engine dan package reusable. Lokasi usulan tetap `app/`; source sample dipertahankan sebagai acuan.
2. Dependency minimum: engine, auth, fallback, CMS dan FM. Example untuk referensi development. Accounting/CRM/region/queue package dievaluasi berdasarkan kebutuhan, bukan otomatis disalin dari sample. Laravel queue bawaan berbeda dari package queue tambahan.
3. Selaraskan constraint engine 4 pada checkout modul melalui perubahan lokal yang dapat direview, lalu uji package dan host. Jangan memakai alias engine 4 sebagai 3 untuk menyembunyikan konflik.
4. Root Composer host memakai path repository ke base/module untuk lokal; lock yang dihasilkan harus sesuai set package yang benar-benar dipakai. Production memerlukan strategi source/package terkunci yang dapat diakses CI.
5. Pilih PHP 8.5 dan Node 22.23.1 secara eksplisit pada command/CI; periksa Composer tanpa mengubah instalasi global secara diam-diam.
6. Buat database lokal/testing khusus Finance School. Jangan memakai environment, secret, database atau storage produksi dari sample/sistem lama.
7. Lakukan fresh install, migration, smoke auth/CMS/FM, build dan test sebelum menyatakan fondasi lulus.

Tidak menjalankan composer setup sample langsung: command tersebut dapat membuat environment, generate key dan migrate sekaligus sebelum konfigurasi target dikonfirmasi.

## Keputusan yang memengaruhi langkah berikutnya

| Keputusan | Status | Bagian yang bergantung |
|---|---|---|
| Pilihan produk saat launch | Dikonfirmasi: learning path, kelas/program satuan, subscription | Ketiganya menjadi gate paid launch |
| Satu academy atau beberapa institusi/tenant? | Dikonfirmasi: satu academy publik; fitur institusi menyusul | Launch tidak memerlukan package tenancy, seat dan portal institusi |
| Masa akses pembelian satuan/paket | Belum ditetapkan | Entitlement policy dan checkout |
| Provider payment | Belum ditetapkan | Adapter, webhook dan rekonsiliasi |
| Kurikulum, instructor, reviewer pilot | Belum ditetapkan | Konten pilot dan acceptance akademik |
| Kelulusan, retake, refund | Belum ditetapkan | Assessment, certificate dan commerce policy |

Keputusan bisnis tidak perlu menghambat pengecekan teknis independen, tetapi schema/implementasi yang bergantung padanya tidak boleh menganggap jawaban telah disetujui.

## Checklist keluar fase 0

- [x] Inventaris workspace dan status checkout.
- [x] Perbandingan manifest/lock engine dan modul.
- [x] Pemeriksaan PHP, extension dan kandidat Node.
- [x] Identifikasi dependency sample yang belum tersedia.
- [x] Pilihan produk launch dikonfirmasi: learning path, kelas/program satuan, subscription.
- [x] Segmen awal: peserta umum dalam satu academy.
- [x] Model institusi/tenant: satu website bersama; fitur institusi di fase lanjutan.
- [x] Host Finance School tersedia dengan konfigurasi sendiri.
- [x] Constraint lokal selaras dan Composer dependency resolution lulus.
- [x] Dependency terpasang dan lockfile host tersedia.
- [x] Migration serta smoke auth/CMS/FM lulus pada database khusus.
- [x] Frontend build dan suite Foundation lulus lokal.
- [ ] CI remote host lulus setelah repository/package provisioning ditetapkan.
- [x] Schema dasar academy/commerce dan role awal diimplementasikan serta diuji lokal.
- [ ] Review schema/policy bisnis final; izin instructor/reviewer/finance sesuai endpoint scoped.
- [ ] Wireframe journey utama serta kurikulum pilot direview.

Fase 0 tetap terbuka sampai gate di atas terpenuhi. Perubahan host dan tiga manifest package lokal dijelaskan pada hasil implementasi; sample asli dan konfigurasi global tetap dipertahankan. Belum ada deployment produksi.
