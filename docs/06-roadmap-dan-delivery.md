# Roadmap dan delivery

Roadmap berbasis hasil dan dependency, bukan janji tanggal. Estimasi waktu/biaya dibuat setelah scope MVP, jumlah engineer, kapasitas konten, dan integrasi provider disepakati. Fase dapat overlap untuk pekerjaan independen setelah kontraknya jelas.

## Fase dan gate

| Fase | Deliverable | Ketergantungan | Gate selesai |
|---|---|---|---|
| 0 — Discovery/fondasi | Keputusan DEC-01–09 relevan, host, versi package, schema, CI, UX utama, kurikulum pilot | Owner dan engineering | Fresh install/build/test dari lock; dependency conflict tertutup; role/scope disepakati |
| 1 — LMS pilot gratis | Auth, katalog/CMS, course/version, lesson, enrollment, progress, quiz, assignment, certificate | Fase 0 | Journey guest sampai certificate lulus; akses lintas user ditolak; konten pilot direview |
| 2 — Paid launch | Kelas/program satuan, learning path, subscription, product/offer, order/payment, grant, receipt, refund, reconciliation | Fase 1 + provider/policy | Ketiga pilihan akses lulus end-to-end; subscription expiry tidak mencabut pembelian lain; duplicate callback aman; restore/recovery diuji |
| 3 — Institusi | Membership, seat, assignment, dashboard/export | Scope organisasi + fase 1 | Isolation, seat concurrency dan laporan sesuai data |
| 4 — Ekosistem | Bundle mandiri bila disetujui, library, live, Q&A, reminder | Core stabil + konten tersedia | Akses konten tambahan dan download/live terverifikasi |
| 5 — Pertumbuhan | Gamification, wallet/coin opsional, sponsor/donation opsional, perluasan subscription | Business case dan operasi disetujui | Reward/ledger/refund idempotent; policy produk dan support siap |

Keputusan peluncuran: satu academy untuk peserta umum. Fase 3 institusi merupakan pengembangan lanjutan dan bukan gate paid launch. Bila kontrak B2B kemudian memerlukan tenancy, lakukan review schema dan isolation sebelum mengaktifkannya.

## Backlog implementasi berurutan

1. Audit host/sample dan manifest engine/module; pilih versi kompatibel dan environment PHP.
2. Siapkan host Finance School dan CI; root repository/path dependency untuk lokal; lock dependency.
3. Finalisasi schema core, role/permission, institutional boundary, dan contract access service.
4. Susun design system dari komponen engine; wireframe public, student dan instructor.
5. Implementasikan course version → module → lesson → asset; publish workflow.
6. Enrollment/access → progress/sequencing → assessment/assignment → completion/certificate.
7. Implementasikan commerce serta provider adapter, webhook, outbox/retry dan reconciliation.
8. Siapkan report, support, monitoring, migrasi rehearsal dan operasi produksi.

Task setiap epic harus mengacu FR/BR terkait, migration/API yang berubah, acceptance criteria, dan bukti pengujian. Fitur opsional tidak dimasukkan diam-diam ke scope MVP.

## Traceability prioritas

| Kebutuhan | Domain/proses | Data utama | Verifikasi utama |
|---|---|---|---|
| FR-01 | Identity / P1 | Users/roles | Verify/reset/login/2FA dan role escalation |
| FR-02/03 | Content / P2 | Courses/versions/lessons | Guest preview vs premium; draft/review/publish |
| FR-04/09 | Access / P4 | Entitlement/enrollment/seat | Cross-user/institution denial; seat race |
| FR-05/06 | Learning / P5 | Progress/attempt/submission | Anti-skip, timer, retake, revision, completion |
| FR-07 | Certificate / P6 | Issuance/template versions | Ineligible denied; duplicate issue/revoke |
| FR-08 | Commerce / P3 | Order/payment/refund | Signature, amount/currency, retry, replay, refund |
| FR-10, FR-15 subscription | Academy/access/commerce | Path, path enrollment, subscription, entitlement | Paid launch: akses path, periode subscription, expiry dan overlap pembelian |
| FR-11–14, FR-15 wallet, FR-16 | Ekosistem | Entitas perluasan | Didefinisikan pada PRD fase terkait |
| FR-17 | Report/support / P6–7 | Audit/delivery/support | Scoped export, redaction, penanganan laporan |

## Rencana migrasi

### Persiapan

- Inventaris source database dan file dari Smart Academy/StartMuslim dengan izin data owner; dokumentasi tidak mengasumsikan akses produksi tersedia.
- Hitung record dan volume aset per entitas, status, checksum, timezone, orphan dan duplikasi.
- Putuskan user merge/account linking, password reset atau kompatibilitas hash; jangan menganggap semua akun ber-email sama adalah orang yang sama.
- Buat mapping status, course/material type, price/currency, certificate dan entitlement; catat source ID melalui legacy map.

### Rehearsal dan cutover

1. Backup source dan target; buktikan restore sebelum import material.
2. Import ke staging terisolasi: identity/institution → content/assets → transactions/grants → enrollment/progress → certificate/history.
3. Nonaktifkan side effect import: email, provider charge, reward, auto certificate.
4. Rekonsiliasi count, total nominal per currency, checksum file, owner, grant dan completion.
5. Uji sampel lintas status: gratis/premium/completed/expired/refund/assignment revision.
6. Sepakati freeze atau delta migration, window cutover dan owner keputusan go/no-go.
7. Jalankan final import/delta yang idempotent, smoke bisnis, lalu aktifkan traffic.
8. Rollback mengikuti write boundary: sesudah menerima transaksi baru, jangan restore DB lama tanpa rekonsiliasi dan rencana mencegah kehilangan transaksi.

Tidak menghapus database/file sumber sebagai bagian migrasi awal. Retensi dan penghapusan memerlukan keputusan terpisah.

## Test strategy

| Lapisan | Pengujian |
|---|---|
| Domain | Harga, scoring, completion, entitlement union, expiry, refund allocation |
| Database/concurrency | Duplicate enrollment, seat allocation, wallet spend, payment fulfill race |
| Feature/API | Negative cross-user/course/institution, role mutation, upload/download, idempotency |
| Integration | Provider sandbox/webhook/inquiry/refund, email queue, private storage, PDF |
| End-to-end | Free/paid learning, review publish, assignment revision, certificate verify, B2B seat |
| Operational | Failed-job retry, webhook retry, restart, backup restore, artifact rollback |
| UX/accessibility | Mobile learning/player, keyboard/form errors, pending/error/empty states |
| Performance | Target load dan response time yang disepakati; report/export melalui queue |

Jalankan suite sesuai domain yang berubah; gate release menuntut lint/static analysis/test/build sesuai host dan evidence staging. Jumlah test lama bukan bukti kelulusan aplikasi baru.

## Release checklist

- PRD MVP, policy payment/refund/completion dan role matrix disetujui owner.
- Dependency terkunci dan kompatibel; build dapat diulang; tidak ada credential dalam source/artifact.
- Migration rehearsal, backup dan restore drill lulus; migration destructive memiliki rencana khusus.
- Public/admin/student berasal dari artifact yang sama; private storage tidak terekspos generic public alias.
- Scheduler/worker, email, webhook endpoint dan reconciliation berjalan pada environment target.
- Uji payment/email nyata terkontrol dan journey utama mempunyai evidence.
- Dashboard monitoring, failed-job handling, support owner dan rollback decision tersedia.
- Target SLA, RPO/RTO, retensi, kapasitas, serta alert threshold sudah diisi dan diuji sesuai kebutuhan.

## Risiko dan mitigasi

| Risiko | Mitigasi / gate |
|---|---|
| Constraint package 3.x vs engine 4.x | Selesaikan pada fase 0, jangan bypass tanpa compatibility test |
| Sample membawa dependency/domain tambahan | Pilih dependency berdasarkan kebutuhan; verifikasi path dan lock |
| Scope membesar akibat gabungan dua produk | MVP berbasis journey dan FR prioritas; opsional ditahapkan |
| Data legacy tidak konsisten | Mapping, orphan audit, dry-run dan rekonsiliasi |
| Materi premium bocor | Entitlement policy + private storage/download checks |
| Paid tetapi akses gagal | Fulfillment retry idempotent, outbox/recovery, reconciliation alert |
| Konten belum siap | Academic owner, review, kurikulum pilot sebelum launch |
| Institution dianggap sama dengan tenancy | Tetapkan isolation model sebelum schema dan query |

## Definition of Done

Perubahan selesai bila acceptance criteria terpenuhi, akses negatif diperiksa, histori/audit penting tersedia, migration/config/integrasi terdokumentasi, pengujian relevan lulus, dan operasional retry/error dapat ditangani. Completion fitur pada source dibedakan dari staging verified dan production active.

## Implementasi lokal dan resource lanjutan

Baseline 9 Desember 2026. Cakupan alur inti lokal mencapai 16 dari 17 area (94%). Pengukuran menggunakan 17 area kebutuhan pada [FR-01 sampai FR-17](02-kebutuhan-dan-aturan-bisnis.md#kebutuhan-fungsional-dan-acceptance-criteria). Sebuah area dihitung jika ada alur inti yang dapat dijalankan dari aplikasi lokal. Simulasi pembayaran dan pilot institusi termasuk dalam cakupan pengujian lokal. Acceptance criteria dengan ketergantungan eksternal masih memerlukan verifikasi tersendiri.

### Cakupan alur lokal

- **FR-01 Identity and Access** — registrasi, verifikasi email, reset password, role dan izin aplikasi.
- **FR-02 Catalog and CMS** — home dan CMS, pencarian/penyaringan Course dan Learning Path, silabus dan preview publik.
- **FR-03 Course Authoring** — draft, silabus, materi multimedia, alur review, publikasi dan versi kurikulum.
- **FR-04 Enrollment and Entitlements** — pendaftaran gratis dengan kuota dan tenggat opsional, grant manual, purchase, subscription, seat dan expiry.
- **FR-05 Learning Progress** — player, simpan posisi, materi wajib, completion dan urutan opsional dalam Learning Path.
- **FR-06 Assessments and Assignments** — final assessment, timer, attempt dan skor; Practical Assignment dengan PDF privat, riwayat revisi dan approval.
- **FR-07 Certificates** — penerbitan sesuai kebijakan kursus, cetak/simpan PDF, verifikasi publik dan revoke.
- **FR-08 Orders and Payments** — checkout sandbox, price snapshot, konfirmasi/refund berizin, receipt, event deduplication dan grant terkait order.
- **FR-09 Institutions and Seats** — pilot roster, template dan validasi CSV, undangan dengan email opsional, cohort, package kelas, kapasitas, assignment deadline dan laporan yang dibatasi ke institusi.
- **FR-10 Learning Paths** — urutan dan kelas wajib, progress, grant per komponen, pembelian versi jalur dan histori peserta.
- **FR-11 Library** — katalog Guide/FAQ/E-book, draft/published, download PDF dengan pembatasan berdasarkan Course Access.
- **FR-12 Live Training** — jadwal, registrasi, pemeriksaan entitlement, dan opsi host membuka serta menutup ruang. Roster mencatat permintaan join pertama dan menyediakan penandaan attendance oleh pengelola serta ekspor CSV.
- **FR-13 Engagement** — Saved Courses, Support Inbox, Lesson Q&A pada versi materi yang diikuti peserta, Course Q&A untuk Instructor yang mengampu, serta Notifications untuk jawaban, review tugas, penyelesaian kelas, dan pengingat sesi live. Instructor dapat membagikan pertanyaan terjawab kepada peserta kelas.
- **FR-14 Gamification** — Daily Quiz terjadwal, satu percobaan per peserta per hari WIB, skor server, XP dari aktivitas yang tercatat, badge dan streak privat.
- **FR-15 Subscription** — katalog plan, periode, renewal manual, expiry dan refund; hak lain tetap berlaku.
- **FR-17 Support and Reporting** — request, status, reply privat, riwayat pengelola serta laporan admin dan CSV.

### Resource dan keputusan yang perlu disiapkan

Buka **Academy Operations → Delivery Setup** untuk mengisi status, owner, resource reference, dan catatan implementasi. Menu **Resources** menampung draft untuk konten seperti e-book dan live training. **Offers and Plans** menampung harga, masa akses, kuota, tenggat, serta katalog subscription.

- **Payment Provider and Commercial Policies** — pilih provider, metode, sandbox merchant, format webhook, inquiry, rekonsiliasi dan kebijakan refund/voucher. Gunakan referensi secret manager. Sambungkan event provider yang sudah diverifikasi ke OrderCheckout. Konfirmasi manual yang ada adalah simulator lokal.
- **Academic and Catalog Content** — kurikulum, author/reviewer final, pretest, bank soal, quiz per modul, pembahasan hasil, template sertifikat, branding, dan materi publik. Practical Assignment saat ini mendukung satu tugas per versi kelas.
- **Institutions and Live Training** — lanjutkan pengelolaan oleh Institution Manager, ekspor laporan, portal, dan isolasi tenancy. Lengkapi host, jadwal resmi, serta sumber attendance dari provider live.
- **Engagement and Growth** — isi kalender soal di Daily Quizzes. Baseline XP lokal menggunakan 10 per materi selesai, 50 per Course selesai dan 15 per jawaban benar harian. Pengingat live di dalam aplikasi diproses oleh scheduler setiap 15 menit. Siapkan pengingat melalui kanal tambahan, onboarding contributor, prosedur moderasi lanjutan, dan kriteria leaderboard jika diperlukan.
- **Wallet, Sponsorship and Donations** — pilot Sponsorship menangani kapasitas, masa akses, alokasi dan pencabutan grant per program, serta laporan publik agregat tanpa identitas peserta atau referensi sponsor. FR-16 donasi uang menunggu keputusan metode penerimaan, receipt, ledger, rekonsiliasi dan privasi donor. Wallet menunggu kebijakan coin dan reversal.
- **Production Operations** — siapkan host produksi, pemrosesan email dan queue, observability, kebijakan retensi, backup/restore, staging, dan keputusan cutover.

### Uji lokal

1. Buka Course **Menyusun Anggaran Bulanan** pada katalog demo. Akun Student baru dapat memilih **Get free access**, mengikuti materi dan membuka **My Learning**.
2. Coba Course **Menyiapkan Dana Darurat**, Learning Path **Fondasi Keuangan Pribadi**, atau **Demo Akses Belajar 30 Hari** pada Plans. Akun Student membuat sandbox order. Akun Admin atau Finance Operator membuka **Orders** untuk mengonfirmasi atau mencatat refund uji.
3. Gunakan **My Orders** untuk memeriksa receipt dan periode. Uji Learning Path di **My Learning Paths**, dan lihat sertifikat yang terbit dari kebijakan kelas di **My Certificates**.
4. Di **Academy Operations**, buka **Resources**, **Institutions**, **Support Inbox**, dan **Reports**. Gunakan **Delivery Setup** untuk meneruskan pekerjaan yang menunggu resource.
5. Di **My Learning**, pilih **Achievements** untuk menjawab Daily Quiz. Admin dapat menambah jadwal soal di **Academy Operations → Daily Quizzes**.
6. Di **Academy Operations → Sponsorship**, buka program demo dan alokasikan Course ke email Student yang sudah terverifikasi. Peserta dapat melihat grant di **Sponsored Access**. **Sponsorship Report** menampilkan angka agregat dari program yang mengizinkan publikasi.

## Kandidat rilis produksi

### Pemeriksaan per peran

- **Developer (WebDev)** — verifikasi pengelolaan role dan pemisahan izin, jalankan build dengan Node 22 serta PHP 8.5, cek migration, dan uji ulang backup/restore pada skema sintetis. Pada 9 Desember 2026 hasil restore sintetis sama dengan sumber untuk 80 migration, 7 role, dan tanpa akun.
- **Owner (Super Admin)** — pilih profil Free atau Paid, review katalog, kebijakan akses/refund, dan kesiapan Support serta Reports. Profil Free menjaga penerimaan uang tetap nonaktif. Profil Paid membutuhkan Payment Hub, VA channel, webhook publik HTTPS, rekonsiliasi, serta uji sandbox dan canary.
- **Student** — uji daftar akun, verifikasi, mulai Course gratis, simpan progres, lulus evaluasi, dan verifikasi sertifikat. Untuk jalur Paid, uji pembuatan VA, status pending, aktivasi setelah pembayaran terverifikasi, receipt, dan akses lintas akun ditolak.
- **Teacher (Instructor)** — uji draft dan revisi pada Course yang ditugaskan, upload privat, Practical Assignment dan feedback. Publikasi tetap melewati review independen dan pembatasan akses Course.

### Membuat ulang paket

Atur `APP_URL` ke URL setiap environment sebelum menjalankan `php artisan synapps:config` dan me-restart queue worker. Dari app di workspace Windows, jalankan npm ci dan npm run build dengan Node 22, lalu bin/package-release.ps1 dengan parameter -Output menuju file .tar.gz baru di storage privat. Script menyertakan lockfile, aset produksi, dan sumber package lokal yang diperlukan Composer, lalu memverifikasi manifest file dan mencetak SHA-256. Simpan hash bersama artifact agar file yang diuji di staging dapat dipakai kembali untuk production.

Editor CMS TinyMCE menggunakan edisi Community yang di-host sendiri dengan `license_key: 'gpl'`. Build menyalin editor beserta plugin, skin, dan file lisensinya ke aset lokal. Pilih **TinyMCE** di **CMS Settings → Rich-text editor** pada environment yang akan menggunakannya. [Dokumentasi lisensi TinyMCE](https://www.tiny.cloud/docs/tinymce/latest/license-key/)

### Rilis di environment target

1. Ekstrak arsip dengan struktur app, base, dan module sebagai folder sejajar. Arahkan document root ke app/public. Masukkan environment dari secret store. Buat APP_KEY hanya untuk database baru dan pertahankan key yang sudah aktif untuk data terenkripsi.
2. Dari `app` dengan PHP 8.5, jalankan `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader` dan `php artisan synapps:config`. Gunakan aset yang sudah dibangun pada Node 22. Arahkan storage privat dan database ke volume persisten yang termasuk dalam backup. Jalankan worker dan scheduler dari path release yang sama dengan aplikasi.
3. Setelah backup terverifikasi, jalankan `php artisan migrate --force` dan `php artisan db:seed --class=AcademyRolesSeeder --force`. Buat akun individual dengan `php artisan academy:user --role=webdev` dan `php artisan academy:user --role=super-admin`, lalu verifikasi email dan aktifkan 2FA. Gunakan kurikulum dan offer yang disetujui editor. Akun dan fixture bertanda demo hanya untuk lingkungan lokal.
4. Jalankan php artisan academy:release:check --profile=free atau --profile=paid untuk memeriksa konfigurasi, HTTPS, cookie, storage, mail/queue, migration, role dan offer. Pemeriksaan katalog menerima Course, Learning Path yang seluruh kelasnya tersedia, atau Subscription yang sesuai profil. Untuk Course gratis, tenggat dan kuota juga diperiksa. Uji email, worker, scheduler, monitoring, dan restore di target sebelum go-live. Dokumentasi deployment Laravel menjelaskan kebutuhan web server dan proses setelah rilis. [Laravel Deployment](https://laravel.com/docs/13.x/deployment)
5. Jalankan smoke test empat peran melalui domain target dan catat hasilnya. Uji pemulihan dengan mengarahkan web/worker ke artifact sebelumnya setelah memastikan schema dan data tetap kompatibel; gunakan prosedur restore terpisah untuk kehilangan data.

### Aktivasi Payment Hub

- Pilih satu VA channel yang telah diaktifkan untuk client Finance School. Simpan origin HTTPS, token API, webhook signing secret, dan channel di secret store; nama environment tersedia di app/.env.example. Daftarkan endpoint POST /api/commerce/payment-hub/events pada client sandbox dan production yang berbeda.
- Simpan ACADEMY_PAYMENT_HUB_ENABLED=false sampai semua pemeriksaan target lulus. Pengaturan ini menghentikan checkout baru jika dimatikan, sambil mempertahankan webhook dan rekonsiliasi order lama selama koneksi Hub masih sah.
- Checkout menyimpan payload tetap sebelum panggilan keluar. Gunakan order yang sama saat provider timeout. Pembayaran terverifikasi dengan akses yang membutuhkan penanganan muncul sebagai Payment review. Perintah academy:payments:reconcile mengambil status yang tertunda; pantau log kegagalan dan order yang perlu ditinjau.
- Sepakati refund melalui prosedur merchant dan bukti rekonsiliasi sebelum paid launch. Lakukan uji sandbox melalui Winpay/Hub, cocokkan settlement, dan buktikan satu canary yang disetujui operator sebelum menerima traffic normal.
