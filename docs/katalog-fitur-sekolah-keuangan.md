# Katalog fitur Sekolah Keuangan

**Edisi 26 November 2026 · Finance School · Rencana pengembangan sebelum fase 0**

Katalog ini memuat **64 fitur yang direncanakan** untuk Sekolah Keuangan, hasil penggabungan kebutuhan Smart Academy dan StartMuslim pada sistem Synapse baru. Setiap fitur bernomor mewakili satu kebutuhan pengguna; beberapa langkah yang menghasilkan satu keluaran dijelaskan bersama.

Seluruh fitur di sini merupakan target produk, bukan klaim sudah tersedia pada aplikasi baru. Fitur dasar package tetap memerlukan konfigurasi dan integrasi. Penanda fase menunjukkan urutan usulan: **F1** LMS pilot, **F2** paid launch, **F3** institusi, **F4** ekosistem, dan **F5** pertumbuhan/opsional. Fase 0 menyiapkan fondasi dan menutup keputusan bisnis. Fase dapat disesuaikan bila peluncuran B2B didahulukan.

Konfirmasi scope: kelas/program satuan, learning path, dan subscription masuk peluncuran komersial F2. Bundle mandiri dibedakan dari learning path dan belum ditetapkan scope peluncurannya. Harga, masa akses pembelian, isi subscription dan renewal masih menunggu keputusan bisnis.

## 0. Daftar isi

| Bagian | Jumlah fitur | Target utama |
|---|---:|---|
| [1. Website dan penemuan program](#1-website-dan-penemuan-program) | 8 | Visitor dan calon peserta |
| [2. Akun dan ruang belajar peserta](#2-akun-dan-ruang-belajar-peserta) | 8 | Student |
| [3. Evaluasi dan bukti hasil belajar](#3-evaluasi-dan-bukti-hasil-belajar) | 8 | Student dan instructor |
| [4. Instructor dan pengelolaan kurikulum](#4-instructor-dan-pengelolaan-kurikulum) | 8 | Instructor dan reviewer |
| [5. Pelatihan institusi](#5-pelatihan-institusi) | 8 | Institution admin |
| [6. Pembelian dan pembayaran](#6-pembelian-dan-pembayaran) | 8 | Student dan finance operator |
| [7. Ekosistem dan keterlibatan peserta](#7-ekosistem-dan-keterlibatan-peserta) | 8 | Student dan pengelola program |
| [8. Administrasi dan operasional platform](#8-administrasi-dan-operasional-platform) | 8 | Platform admin dan operator |
| **Total** | **64** | |

Jumlah tersebut menghitung kebutuhan produk pada heading empat tingkat. Label fase dan cakupan berlaku pada setiap fitur, bukan berarti semua fitur masuk MVP.

## 1. Website dan penemuan program

Pengunjung menemukan program pendidikan keuangan yang sesuai sebelum membuat akun atau membeli akses. Contoh topik: keuangan pribadi, UMKM, koperasi, keuangan syariah, dan pelatihan karyawan. Kurikulum final ditetapkan pengelola akademik.

#### 1.1. Beranda dan informasi program — F1

Lihat pengenalan Sekolah Keuangan, program unggulan, manfaat belajar, dan langkah mengikuti kelas. Pengelola dapat menyesuaikan susunan halaman melalui CMS dan page builder sesuai kebutuhan publikasi.

#### 1.2. Katalog, kategori, dan pencarian kelas — F1

Cari kelas berdasarkan kata kunci dan saring menurut kategori, tingkat, instructor, serta akses gratis atau berbayar sesuai data yang tersedia. Hasil hanya menampilkan kelas yang telah dipublikasikan.

#### 1.3. Detail kelas dan silabus — F1

Baca tujuan belajar, sasaran peserta, prasyarat, silabus, instructor, durasi, jadwal, serta ketentuan kelulusan dan sertifikat. Harga dan masa akses ditampilkan ketika penawaran berbayar diaktifkan pada F2.

#### 1.4. Preview materi dan latihan pengantar — F1

Coba materi atau latihan yang ditandai sebagai preview sebelum mendaftar. Hasil latihan tamu tidak dianggap sebagai hasil resmi kelulusan, dan materi premium tetap memerlukan hak akses.

#### 1.5. Profil instructor dan institusi — F1/F3

Kenali keahlian instructor serta kelas yang diampunya pada F1. Profil institusi dan program terkait ditambahkan pada F3 sesuai informasi yang disetujui untuk ditampilkan kepada publik.

#### 1.6. Artikel literasi keuangan — F1

Baca artikel menurut kategori atau tag dan temukan program belajar yang relevan. Tim editorial dapat menyusun, menjadwalkan, dan memperbarui konten edukasi.

#### 1.7. FAQ, panduan, dan kontak — F1

Temukan panduan pendaftaran, belajar, sertifikat, dan ketentuan layanan. Calon peserta dapat mengirim pertanyaan melalui formulir kontak; panduan pembayaran ditambahkan saat F2.

#### 1.8. Halaman kampanye dan materi promosi — F4

Pengelola menyusun landing page untuk program khusus, workshop, atau kegiatan institusi. Banner dan galeri mendukung publikasi dengan tautan menuju program yang sesuai.

[Kembali ke daftar isi](#0-daftar-isi)

## 2. Akun dan ruang belajar peserta

Peserta menggunakan akun pribadi untuk mengakses program, menyimpan aktivitas, dan melanjutkan pembelajaran. Akses mengikuti kelas atau program yang menjadi haknya.

#### 2.1. Registrasi dan verifikasi akun — F1

Buat akun peserta, verifikasi alamat email, dan kirim ulang tautan verifikasi bila diperlukan. Akun peserta tidak dapat memilih sendiri peran administratif saat registrasi.

#### 2.2. Login, pemulihan akun, dan keamanan — F1

Masuk, keluar, memulihkan password, dan menggunakan verifikasi tambahan sesuai pengaturan keamanan. Integrasi Google/SSO merupakan perluasan yang perlu dipilih dan diverifikasi pada fase 0; tidak diasumsikan sudah disediakan oleh package auth.

#### 2.3. Profil dan preferensi peserta — F1/F4

Kelola nama, foto, dan data profil yang diperlukan pada F1. Pilihan minat belajar dan preferensi pengingat dilengkapi pada F4; perubahan email tetap memerlukan verifikasi.

#### 2.4. Dashboard dan kelas saya — F1

Lihat kelas yang terdaftar, status pembelajaran, tugas yang perlu diperbaiki, dan program yang telah selesai. Peserta dapat langsung melanjutkan aktivitas terakhir yang masih dapat diakses.

#### 2.5. Pendaftaran kelas dan status akses — F1/F2/F3

Daftar kelas gratis pada F1 dan peroleh akses pembelian pada F2. Penugasan institusi ditambahkan pada F3; alasan belum dapat mengakses, masa berlaku, kuota, atau penutupan pendaftaran ditampilkan dengan jelas.

#### 2.6. Pemutar dan pembaca materi — F1

Pelajari materi teks, dokumen/PDF, video atau audio, serta lampiran pendukung yang tersedia. Unduh hanya file yang memang diizinkan oleh pengelola kelas dan hak akses peserta.

#### 2.7. Progress dan urutan belajar — F1

Simpan posisi membaca atau menonton dan lihat persentase penyelesaian kelas. Materi wajib serta urutan belajar mengikuti aturan kelas; melewati tampilan materi saja tidak otomatis memenuhi syarat penyelesaian.

#### 2.8. Riwayat dan akses setelah selesai — F1

Lihat program yang sudah selesai, hasil belajar, dan sertifikat terkait. Pembukaan kembali materi mengikuti masa akses dan kebijakan versi kelas, sementara histori hasil belajar tetap dipertahankan.

[Kembali ke daftar isi](#0-daftar-isi)

## 3. Evaluasi dan bukti hasil belajar

Evaluasi mengukur pemahaman dan penerapan materi. Peserta dapat melihat syarat yang harus dipenuhi, sedangkan instructor memiliki jejak penilaian yang dapat ditelusuri.

#### 3.1. Pretest kemampuan awal — F1

Kerjakan pretest sebelum belajar bila diwajibkan kelas. Hasil menjadi acuan kemampuan awal dan pembanding hasil akhir, bukan otomatis menentukan kelulusan.

#### 3.2. Quiz per modul — F1

Uji pemahaman setelah materi atau modul tertentu. Batas waktu, passing score, pengacakan soal, dan jumlah kesempatan mengikuti konfigurasi evaluasi yang berlaku.

#### 3.3. Tugas praktik dan pengumpulan berkas — F1

Kirim jawaban atau file tugas sesuai instruksi, misalnya latihan menyusun anggaran atau membaca arus kas. Lampiran dan jawaban hanya dapat dibuka oleh pihak yang memiliki akses penilaian.

#### 3.4. Penilaian, revisi, dan pengumpulan ulang — F1

Instructor memberikan nilai dan catatan; peserta memperbaiki tugas ketika diminta. Versi submission sebelumnya tetap tersimpan agar perubahan dan keputusan penilaian dapat ditelusuri.

#### 3.5. Evaluasi akhir dan remedial — F1

Ikuti evaluasi akhir setelah prasyarat terpenuhi. Jika belum lulus, peserta melihat kesempatan remedial atau retake sesuai aturan kelas, termasuk jeda dan batas percobaan.

#### 3.6. Hasil, riwayat percobaan, dan pembahasan — F1

Lihat nilai dan status setiap percobaan. Pembahasan atau jawaban benar ditampilkan hanya pada waktu yang diizinkan pengelola agar integritas evaluasi tetap terjaga.

#### 3.7. Penyelesaian kelas dan ulasan — F1

Kelas selesai setelah seluruh materi serta evaluasi wajib terpenuhi. Peserta dapat memberikan ulasan; bila pengisian ulasan diwajibkan, isi penilaian positif atau negatif tidak menentukan kelulusan.

#### 3.8. Sertifikat dan verifikasi publik — F1

Peserta yang memenuhi syarat dapat mengunduh sertifikat bernomor unik. Pihak lain dapat memverifikasi keasliannya melalui kode/QR dengan data publik minimum; pengelola berwenang dapat mencabut sertifikat disertai alasan.

[Kembali ke daftar isi](#0-daftar-isi)

## 4. Instructor dan pengelolaan kurikulum

Instructor menyiapkan kelas dalam lingkup penugasannya. Reviewer memeriksa isi sebelum publikasi, sedangkan pengelola menentukan penawaran komersial secara terpisah.

#### 4.1. Pendaftaran dan persetujuan contributor — F4

Calon instructor mengajukan profil keahlian dan dokumen pendukung untuk ditinjau pengelola. Pada pilot F1, akun dan penugasan instructor dapat dikelola admin tanpa portal pengajuan mandiri.

#### 4.2. Workspace dan kelas yang diampu — F1

Lihat draft, kelas aktif, peserta, serta tugas yang memerlukan penilaian. Instructor hanya mengelola kelas yang dibuat atau ditugaskan kepadanya sesuai izin.

#### 4.3. Penyusunan kelas dan silabus — F1

Susun judul, tujuan, manfaat, prasyarat, kategori, jadwal, kuota, serta module dan lesson. Pengelola menetapkan materi wajib, aturan urutan, dan ketentuan penyelesaian.

#### 4.4. Materi multimedia dan lampiran — F1

Tambahkan teks, PDF, video/audio, instruksi tugas, dan lampiran melalui editor serta pemilih file. Cover publik dan dokumen pembelajaran private dikelola sesuai tujuan penggunaannya.

#### 4.5. Bank soal dan penyusunan evaluasi — F1

Kelola soal reusable lalu susun pretest, quiz, atau evaluasi akhir. Tetapkan bobot, pembahasan, passing score, timer, dan kebijakan retake; fasilitas import/export soal dapat dilengkapi bertahap sesuai kebutuhan authoring.

#### 4.6. Review, revisi, dan publikasi — F1

Ajukan kelas untuk ditinjau reviewer dan perbaiki catatannya sebelum publikasi. Preview membantu memeriksa materi dan syarat belajar dari sisi peserta.

#### 4.7. Versi kurikulum dan pengarsipan — F1

Terbitkan perubahan substansial sebagai versi baru agar riwayat peserta lama tetap konsisten. Kelas yang dihentikan dapat diarsipkan tanpa menghilangkan transaksi atau hasil belajar yang telah tercatat.

#### 4.8. Pemantauan peserta dan pertanyaan kelas — F1/F4

Pantau progress, nilai, dan submission peserta pada F1. Inbox pertanyaan serta jawaban instructor pada materi ditambahkan pada F4 dengan akses mengikuti kelas yang diampu.

[Kembali ke daftar isi](#0-daftar-isi)

## 5. Pelatihan institusi

Institusi mengelola pelatihan kelompok untuk karyawan, anggota, atau peserta program. Delapan fitur berikut ditargetkan pada F3, kecuali portal khusus yang memerlukan keputusan tenancy tersendiri.

#### 5.1. Profil institusi dan penanggung jawab — F3

Simpan identitas institusi, kontak, dan admin yang bertanggung jawab. Data internal dibedakan dari profil yang boleh tampil di website publik.

#### 5.2. Keanggotaan dan kelompok peserta — F3

Tambahkan peserta ke institusi dan kelompokkan menurut unit, angkatan, atau program. Satu akun tetap memiliki histori belajar pribadi meskipun keanggotaannya berubah.

#### 5.3. Impor dan undangan peserta — F3

Gunakan templat untuk memvalidasi dan mengimpor daftar peserta, lalu kirim undangan sesuai proses aktivasi. Sistem menampilkan data duplikat atau tidak valid agar dapat diperbaiki sebelum diterapkan.

#### 5.4. Paket pelatihan dan alokasi seat — F3

Lihat kapasitas serta periode paket yang dimiliki institusi dan alokasikan seat kepada peserta. Alokasi bersamaan tidak boleh melebihi kapasitas kontrak.

#### 5.5. Penugasan kelas dan tenggat — F3

Tugaskan kelas kepada anggota atau kelompok dan tentukan tenggat sesuai program. Peserta menerima informasi penugasan serta dapat melihat kewajiban belajarnya.

#### 5.6. Dashboard capaian institusi — F3

Pantau seat terpakai, peserta aktif, progress, penyelesaian, serta hasil evaluasi dalam lingkup institusi. Admin institusi tidak dapat membuka data peserta institusi lain.

#### 5.7. Laporan dan ekspor hasil pelatihan — F3

Saring laporan menurut program, kelompok, periode atau status peserta dan unduh hasil sesuai izin. Laporan dapat dipakai untuk evaluasi efektivitas pelatihan dan pertanggungjawaban program.

#### 5.8. Portal khusus institusi — Opsional setelah keputusan tenancy

Sediakan branding, domain, katalog atau konfigurasi khusus bila dibutuhkan kontrak layanan. Isolasi tenant, penyimpanan, dan pengelolaannya harus ditentukan pada fase 0 apabila kemampuan ini menjadi syarat peluncuran.

[Kembali ke daftar isi](#0-daftar-isi)

## 6. Pembelian dan pembayaran

Peserta membeli hak akses belajar, sedangkan tim finance memantau pembayaran dan penyelesaiannya. Pembelian tidak mengubah definisi materi atau riwayat belajar.

#### 6.1. Produk, penawaran, dan masa akses — F2

Pengelola menetapkan kelas yang dijual, harga, mata uang, dan periode akses. Ringkasan penawaran menjelaskan apa yang diperoleh peserta sebelum membayar.

#### 6.2. Checkout, diskon, dan voucher — F2

Peserta memeriksa pilihan produk, voucher yang berlaku, dan total akhir sebelum membuat order. Harga serta diskon dihitung sistem dan disimpan sebagai rincian transaksi saat pemesanan.

#### 6.3. Metode dan instruksi pembayaran — F2

Pilih metode dari provider yang diaktifkan dan ikuti instruksi pembayaran. Provider pertama ditetapkan pada fase 0; VA, QRIS, e-wallet, kartu atau PayPal hanya ditampilkan jika integrasinya telah dipilih dan diverifikasi.

#### 6.4. Konfirmasi dan aktivasi akses — F2

Pantau status pending, paid, failed atau expired. Pembayaran yang telah diverifikasi mengaktifkan hak akses sekali; pembaruan status berulang tidak menghasilkan pembelian atau enrollment ganda.

#### 6.5. Riwayat order dan receipt — F2

Peserta membuka rincian produk, nominal, status, serta receipt transaksi miliknya. Tim finance dapat menelusuri payment attempt terkait sesuai izin.

#### 6.6. Pembayaran manual dan rekonsiliasi — F2, bila metode manual dipilih

Peserta mengirim bukti pembayaran untuk diverifikasi petugas berwenang. Tim finance juga menelusuri transaksi provider yang terlambat atau belum cocok sehingga pembayaran sah tidak kehilangan akses.

#### 6.7. Pengajuan dan pemrosesan refund — F2

Ajukan dan tinjau refund berdasarkan ketentuan produk. Refund yang berhasil dicatat bersama penyesuaian akses dari sumber transaksi terkait, sementara histori belajar tetap disimpan.

#### 6.8. Akses learning path dan subscription — F2

Beli akses learning path sesuai penawaran atau berlangganan untuk mengakses katalog terpilih selama periode aktif. Pengelola menentukan kelas/path yang termasuk setiap plan; masa akses, renewal dan pembatalannya mengikuti kebijakan yang disepakati. Paket komersial beberapa kelas tanpa struktur learning path merupakan perluasan tersendiri.

[Kembali ke daftar isi](#0-daftar-isi)

## 7. Ekosistem dan keterlibatan peserta

Fitur lanjutan membantu peserta melanjutkan pembelajaran dan kembali secara teratur. Kemampuan opsional memerlukan keputusan bisnis sebelum menjadi komitmen pengembangan.

#### 7.1. Learning path berjenjang — F2

Ikuti rangkaian kelas dengan urutan dan syarat yang jelas, misalnya pencatatan UMKM sampai laporan arus kas. Penyelesaian jalur dihitung dari kelas wajib dan dapat memiliki sertifikat tersendiri setelah kebijakannya ditetapkan.

#### 7.2. Perpustakaan e-book — F4

Temukan dan baca e-book sesuai hak akses gratis atau pembelian. Reader menyimpan posisi/progress; pengunduhan mengikuti ketentuan setiap e-book.

#### 7.3. Webinar dan kelas live — F4

Lihat jadwal, daftar, lalu bergabung pada sesi yang diizinkan. Pengelola mengatur mulai/akhir sesi dan mencatat attendance; link meeting tidak dibuka bebas dari katalog publik.

#### 7.4. Bookmark dan daftar minat — F4

Simpan kelas yang menarik untuk ditemukan kembali. Bookmark membantu menyusun rencana belajar dan tidak otomatis memberikan akses ke materi.

#### 7.5. Pusat notifikasi dan pengingat — F1/F4

Terima pesan penting seperti verifikasi, tugas dinilai, dan kelas selesai melalui kanal yang disiapkan pada F1. Inbox peserta, preferensi dan pengingat berkala dilengkapi pada F4; pesan transaksi dibedakan dari promosi.

#### 7.6. Quiz harian, XP, badge, dan streak — F5

Ikuti latihan rutin dan lihat pencapaian belajar. Reward didasarkan pada aktivitas yang valid sehingga pengiriman ulang aktivitas yang sama tidak menambah poin berkali-kali; leaderboard mengikuti scope dan kebijakan privasi.

#### 7.7. Coin dan wallet pembelajaran — F5, opsional

Gunakan coin sebagai kredit internal untuk konten yang mendukungnya, dengan riwayat perolehan, top-up, pembelian dan reversal. Transfer antaruser, penarikan uang, serta konversi bebas tidak termasuk rencana awal.

#### 7.8. Program sponsor dan donasi pendidikan — F5, opsional

Sponsor dapat membiayai akses peserta berdasarkan kriteria program. Jika donasi diaktifkan, donor menerima receipt dan pengelola menerbitkan laporan transparansi tanpa otomatis membuka identitas pribadi donor.

[Kembali ke daftar isi](#0-daftar-isi)

## 8. Administrasi dan operasional platform

Pengelola mengoperasikan platform dengan izin yang berbeda untuk konten, pengguna, keuangan, dan dukungan. Infrastruktur ini melengkapi fitur pengguna serta menjadi bagian kesiapan release.

#### 8.1. Pengguna, role, dan pembatasan akses — F1

Kelola akun, status, role dan izin tiap fungsi. Akses tetap dibatasi oleh kepemilikan data, penugasan kelas dan institusi, meskipun suatu menu terlihat oleh pengguna.

#### 8.2. CMS, menu, dan branding — F1

Kelola halaman, artikel, kategori, menu, banner, metadata SEO dan identitas website. Konten yang belum disetujui atau dipublikasikan tidak muncul sebagai materi publik.

#### 8.3. File manager dan pengelolaan aset — F1

Unggah, cari, pilih, preview dan kelola aset sesuai izin folder serta resource. Materi berbayar dan submission peserta tetap menggunakan pemeriksaan akses pembelajaran yang sesuai.

#### 8.4. Dashboard dan laporan platform — F1/F2/F3

Pantau enrollment dan penyelesaian sejak F1; tambahkan penjualan/pembayaran pada F2 dan capaian institusi pada F3. Filter dan export mengikuti scope petugas serta definisi KPI yang disepakati.

#### 8.5. Contact inbox dan laporan masalah — F1 bertahap

Petugas menerima pertanyaan atau laporan kendala dan memperbarui status penanganannya. Pelapor dapat memberikan rincian dan lampiran yang diperlukan dengan akses terbatas pada pihak terkait.

#### 8.6. Riwayat aktivitas dan audit perubahan — F1

Telusuri siapa yang mengubah materi, nilai, akses, atau konfigurasi; aktivitas finance ditambahkan bersama F2. Riwayat mencatat waktu dan konteks perubahan tanpa menyimpan password atau token rahasia.

#### 8.7. Bahasa, format, dan konfigurasi layanan — F1/F4

Atur identitas layanan, timezone tampilan dan format angka yang konsisten pada F1. Pengelolaan konten multibahasa serta proses penerjemahan dilengkapi pada F4 bila masuk kebutuhan pasar.

#### 8.8. Operasi layanan dan integrasi — F0 dan setiap release

Siapkan pemrosesan email/PDF/export, penjadwalan, pemantauan kegagalan, backup/restore dan maintenance. API integrasi diberikan sesuai kebutuhan serta permission; pemulihan transaksi dan retry tidak boleh menggandakan akses atau hasil bisnis.

[Kembali ke daftar isi](#0-daftar-isi)

## 9. Batas katalog dan keputusan sebelum pengembangan

- Sekolah Keuangan berfokus pada edukasi dan pengelolaan pelatihan. Pembukuan bisnis operasional, payroll, pinjaman, investasi, dan custody dana tidak masuk scope hanya karena dicontohkan dalam katalog FulusApps atau menjadi topik materi kelas.
- Google/SSO, provider payment, masa akses, passing score, refund, tenancy, membership, coin dan donasi perlu keputusan owner sesuai daftar keputusan proyek.
- Pendaftaran contributor mandiri, learning path certificate dan multibahasa adalah target perluasan; detail acceptance criteria ditetapkan pada PRD fase terkait.
- Struktur ini adalah katalog produk. Pembagian package, tabel dan endpoint mengikuti dokumen teknis, bukan satu repo untuk setiap fitur katalog.
- Fase 0 belum dijalankan melalui pembuatan katalog ini. Estimasi waktu, biaya, penanggung jawab personal dan tanggal peluncuran belum ditetapkan.

## 10. Rujukan dan pemetaan kebutuhan

| Bagian katalog | Kebutuhan blueprint |
|---|---|
| Website | FR-02, FR-17 |
| Akun dan ruang belajar | FR-01, FR-04, FR-05 |
| Evaluasi dan hasil | FR-06, FR-07 |
| Instructor dan kurikulum | FR-03, FR-06, FR-13 |
| Institusi | FR-09 |
| Commerce | FR-08, FR-10, FR-15 |
| Ekosistem | FR-10–16 |
| Administrasi | FR-01–03, FR-17 dan kebutuhan nonfungsional |

- [Konsep bisnis](01-konsep-bisnis.md)
- [Kebutuhan, role, dan aturan bisnis](02-kebutuhan-dan-aturan-bisnis.md)
- [DFD dan flowchart](03-dfd-dan-flowchart.md)
- [ERD dan kamus data](04-erd-dan-kamus-data.md)
- [Arsitektur dan integrasi](05-arsitektur-dan-integrasi.md)
- [Roadmap dan delivery](06-roadmap-dan-delivery.md)
- [Keputusan proyek](README.md#keputusan-yang-harus-ditutup)

Referensi gaya penyajian: `katalog-fitur-fulusapps.md` yang diberikan pengguna. Referensi tersebut digunakan untuk pola katalog bernomor dan uraian kebutuhan pengguna; isi produk Sekolah Keuangan mengikuti blueprint Finance School.
