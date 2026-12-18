# PRD peluncuran Sekolah Keuangan

Status: draft implementasi fase 0. Scope produk dan model satu academy telah dikonfirmasi pengguna; kebijakan harga, durasi, provider, penilaian dan refund belum final. Dokumen ini tidak membuktikan fitur telah dibuat atau fase 0 selesai.

## 1. Keputusan scope

- Satu website Sekolah Keuangan untuk seluruh peserta umum.
- Katalog kelas/program, silabus, preview dan materi publik/gratis.
- Tiga pilihan penawaran saat paid launch: kelas/program satuan, learning path, subscription.
- Peserta belajar, mengerjakan tugas/evaluasi sesuai program, dan mendapat sertifikat setelah memenuhi persyaratan.
- Pengelolaan institusi, seat, domain khusus dan tenant isolation menyusul; bukan syarat launch.

## 2. Definisi produk dan akses

| Konsep | Definisi | Contoh ilustratif |
|---|---|---|
| Kelas/program | Unit pembelajaran dengan silabus, materi dan syarat selesai | Program Pengantar Arus Kas |
| Learning path | Rangkaian kelas dengan urutan dan target kompetensi | Pencatatan → Arus Kas → Laporan Keuangan |
| Subscription | Hak akses katalog yang ditentukan plan selama periode aktif | Plan berisi kelas/path terpilih |

Learning path bukan sekadar diskon beberapa kelas. Subscription dapat mencakup course/path sesuai konfigurasi, tetapi tidak otomatis mencakup semua produk. Contoh bukan kurikulum atau harga yang sudah disepakati.

## 3. Scope minimum peluncuran

| Area | Termasuk | Tidak menjadi syarat launch |
|---|---|---|
| Public | Home, katalog kelas/path, detail, silabus, preview, daftar plan, FAQ/kontak | Kampanye kompleks dan rekomendasi personal |
| Akun | Register, verifikasi, login/logout, reset password, profil, keamanan admin | Google/SSO sebelum ada keputusan integrasi |
| Authoring | Course/module/lesson, asset, assessment, assignment, reviewer/publish, versi | Pendaftaran contributor mandiri |
| Student | My learning, player/reader, progress, quiz/tugas, hasil dan riwayat | Wallet, XP, streak, daily reward |
| Learning path | Susunan course, urutan, progress agregat, aturan mandatory | Sertifikat path tersendiri sebelum policy final |
| Commerce | Harga server, order, provider payment terpilih, aktivasi akses, receipt/refund/reconciliation | Banyak provider sekaligus dan bundle mandiri |
| Subscription | Plan/katalog, periode aktif, expiry, pembelian periode berikut sesuai policy | Auto-debit/auto-renewal sebelum keputusan eksplisit |
| Certificate | Sertifikat program, download, nomor unik, verify/revoke | Klaim akreditasi tanpa dasar |
| Backoffice | User/role, catalog/CMS/FM, transaksi, laporan inti, audit/support | Seat, laporan institusi dan multi-tenant |

## 4. Role launch

Visitor melihat konten publik. Student mengakses akun, pembelian dan aktivitas sendiri. Instructor mengelola course yang ditugaskan. Reviewer menyetujui publikasi sesuai izin. Finance operator menangani transaksi/refund sesuai scope. Admin mengoperasikan katalog, user dan layanan; super admin mengelola konfigurasi tertinggi dengan audit.

Role dapat digabung pada satu petugas, tetapi izin tetap terpisah. Tidak ada bypass ownership hanya karena aplikasi memakai satu website.

## 5. Journey dan acceptance criteria

| ID | Journey | Acceptance minimum |
|---|---|---|
| LA-01 | Guest menemukan kelas/path | Hanya published; silabus dan preview terbuka sesuai flag; materi private tetap tertutup |
| LA-02 | Peserta membuat akun | Verifikasi/reset berfungsi; request tidak dapat menaikkan role sendiri |
| LA-03 | Enroll program gratis | Validasi kuota/deadline; retry tidak membuat enrollment aktif ganda |
| LA-04 | Beli satu program | Total dihitung server, paid terverifikasi, entitlement dan enrollment konsisten |
| LA-05 | Beli learning path | Penawaran menjelaskan kelas yang termasuk; grant komponen konsisten; order tidak menggandakan enrollment yang sudah ada |
| LA-06 | Belajar dalam path | Tampilkan urutan dan course wajib; penyelesaian path sesuai completion kelas, bukan klik client |
| LA-07 | Beli subscription | Plan menjelaskan katalog/periode; payment sah membuka akses hanya resource yang termasuk |
| LA-08 | Subscription berakhir | Tutup akses yang hanya bersumber dari subscription expired; pertahankan grant pembelian lain dan histori belajar |
| LA-09 | Melanjutkan subscription | Perhitungan awal/akhir periode mengikuti policy yang disepakati; tidak menganggap auto-debit aktif |
| LA-10 | Belajar dan dinilai | Urutan, mandatory, timer/attempt server, submission revision dan nilai terlacak |
| LA-11 | Lulus dan mendapat sertifikat | Completion gate terpenuhi; issue idempotent; verify publik tidak membuka data akun sensitif |
| LA-12 | Payment retry/refund | Callback ganda tidak menambah akses; paid tetapi fulfill gagal dapat dipulihkan; refund hanya mengubah grant terkait |
| LA-13 | Instructor/admin bekerja | Scope course dan permission diperiksa setiap action; audit mutasi penting tercatat |

## 6. Fondasi data launch

Gunakan user/role dari auth, content/file metadata dari CMS/FM, kemudian course/version/module/lesson, question/assessment/attempt, assignment, enrollment/progress, product/offer/order/payment/refund, entitlement, learning path/path enrollment, subscription dan certificate. Tentukan versi path dan snapshot komponen penawaran sebelum penerimaan transaksi agar perubahan path tidak diam-diam mengubah pembelian lama.

Entitlement memisahkan resource tujuan dari sumber akses. Course yang sama dapat diakses melalui pembelian satuan, pembelian path, atau subscription. Evaluasi akses mencari grant valid, sedangkan enrollment menyimpan histori dan versi materi. Package tenancy dan schema seat/institution tidak menjadi dependency launch.

## 7. Kebijakan yang masih perlu ditetapkan

| Kebijakan | Dampak | Waktu keputusan |
|---|---|---|
| Harga dan masa akses program/path | Checkout dan expiry | Sebelum commerce final |
| Durasi plan, isi katalog, perubahan isi plan | Subscription entitlement dan snapshot | Sebelum implementasi subscription |
| Renewal, grace period dan akses saat expiry | Learning UX dan tagihan | Sebelum subscription final |
| Provider dan metode payment | Adapter dan operasional | Sebelum integrasi |
| Passing score, retake, tugas wajib, sertifikat path | Assessment dan certificate gate | Sebelum academic acceptance |
| Refund dan pencabutan akses | Finance dan access service | Sebelum paid release |
| Kurikulum pilot, instructor, reviewer | Ketersediaan produk | Sebelum pilot peserta |
| Migrasi atau mulai data baru | Import, account linking dan launch | Sebelum cutover |

Kebijakan terbuka tidak boleh diisi sebagai janji kepada calon peserta. Gunakan konfigurasi dan rancangan yang dapat direview sambil menyelesaikan fondasi teknis independen.

## 8. Urutan delivery

Fase 0 menyiapkan host/dependency, role dan data contract serta wireframe. Fase 1 membuktikan journey gratis sampai sertifikat. Fase 2 membuktikan kelas satuan, learning path dan subscription, termasuk expiry/overlap/refund, sebelum paid launch. Institusi dan ekosistem tambahan mengikuti roadmap setelahnya.

### Rujukan

- [Keputusan dan baseline](README.md)
- [Katalog fitur](katalog-fitur-sekolah-keuangan.md)
- [Audit fase 0](07-fase-0-kesiapan-dan-keputusan.md)
- [ERD logis](04-erd-dan-kamus-data.md)
- [Roadmap dan release gate](06-roadmap-dan-delivery.md)
