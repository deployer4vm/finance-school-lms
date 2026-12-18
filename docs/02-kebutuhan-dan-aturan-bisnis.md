# Kebutuhan produk dan aturan bisnis

## Role dan scope

| Role | Wewenang | Batas data |
|---|---|---|
| Visitor | Katalog, artikel, preview | Konten publik/published |
| Student | Enroll, belajar, pembayaran, review | Milik sendiri dan entitlement aktif |
| Instructor | Authoring, Q&A, grading | Course yang ditugaskan |
| Reviewer | Review dan approval publikasi | Program/area editorial yang ditugaskan |
| Institution admin | Peserta, seat, assignment, laporan | Institusinya |
| Finance operator | Payment, verifikasi manual, refund | Scope dan permission transaksi |
| Platform admin | Katalog, CMS, user, operasi | Permission administratif eksplisit |
| Super admin | Konfigurasi dan akses tertinggi | Seluruh platform; aktivitas tercatat |
| Integration client | API sesuai izin | Token, IP/signature dan scope yang ditentukan |

Role dapat digabung sesuai organisasi. Hierarki role tidak menggantikan ownership, contribution, institution scope, atau entitlement. Default akses adalah deny; policy diperiksa pada server, bukan hanya menu.

## Kebutuhan fungsional dan acceptance criteria

| ID | Kemampuan | Prioritas | Acceptance minimum |
|---|---|---|---|
| FR-01 | Identity/auth | MVP | Register, verify, login, reset, logout; role escalation ditolak |
| FR-02 | Katalog/CMS | MVP | Guest hanya melihat published; preview tidak membocorkan materi premium |
| FR-03 | Authoring course/module/lesson | MVP | Draft, urutan, attachment, contributor, submit/review/publish |
| FR-04 | Enrollment dan entitlement | MVP | Gratis/pembelian/grant; duplikasi aktif ditolak; expiry diperiksa |
| FR-05 | Progress belajar | MVP | Mandatory lesson dan sequencing diperiksa server |
| FR-06 | Quiz/assignment | MVP | Timer/attempt server; submission, revision, nilai dan history |
| FR-07 | Sertifikat | MVP | Hanya peserta eligible; nomor unik; verify dan revoke |
| FR-08 | Order/payment | Paid launch | Harga server, webhook idempotent, inquiry dan rekonsiliasi |
| FR-09 | Institusi/seat | Pilot B2B | Alokasi atomik, scope institusi, laporan peserta |
| FR-10 | Learning path | Paid launch | Urutan, entitlement komponen, completion lintas course; bundle mandiri diputuskan terpisah |
| FR-11 | Library/e-book | Ekosistem | Akses reader/download dan progress sesuai hak |
| FR-12 | Live training | Ekosistem | Registrasi, jadwal, join authorization, attendance |
| FR-13 | Engagement | Bertahap | Q&A scoped, bookmark, inbox, preference, reminder |
| FR-14 | Gamification | Pertumbuhan | XP/badge/streak tidak berulang akibat retry/event duplikat |
| FR-15 | Subscription dan wallet | Subscription: paid launch; wallet: opsional | Subscription: isi katalog, periode akses, expiry dan refund; wallet opsional: ledger konsisten |
| FR-16 | Donasi | Opsional | Receipt, histori dan transparansi dengan privasi donor |
| FR-17 | Support/reporting | MVP bertahap | Contact/bug report, status penanganan, export berizin |

## Aturan domain

### Konten dan pembelajaran

- Course terdiri dari module dan lesson. Lesson bertipe reading/document, video/audio, quiz, assignment atau live sesuai dukungan fase.
- Course published harus memiliki identitas, instructor, materi valid, completion rules dan kebijakan sertifikat.
- Course version yang sudah dipakai peserta dipertahankan; perubahan wajib tidak boleh diam-diam menghapus kelulusan atau mereset progress lama.
- Enrollment mengikat versi course. Kebijakan pindah versi harus eksplisit dan diaudit.
- Completion menghitung semua lesson mandatory, assessment wajib dan assignment approved; client tidak dapat langsung menetapkan completed.
- Passing score, timer, retake, cooldown dan penggunaan skor terbaik/terakhir ditentukan pada versi assessment.
- Jawaban benar tidak dikirim sebelum waktunya; attempt menyimpan snapshot soal agar hasil tidak berubah saat bank soal diedit.
- Assignment menyimpan file private dan riwayat submission; revision membutuhkan catatan reviewer.
- Completion dapat meminta review, tetapi nilai review tidak boleh menjadi syarat kelulusan.

### Akses dan transaksi

- Entitlement menyatakan hak akses; enrollment menyatakan hubungan belajar. Keduanya memiliki lifecycle berbeda.
- Sumber entitlement: pembelian, subscription, institution seat, gratis, grant, atau token akses jika dipertahankan.
- Banyak sumber grant dapat berlaku pada course yang sama; expiry satu grant tidak mencabut grant lain yang masih valid.
- Harga, currency, discount dan total dihitung server. Gunakan integer minor unit dengan currency exponent yang benar; jangan gunakan float untuk uang.
- Order item menyimpan snapshot produk/harga. Payment attempt terpisah dari order; retry tidak membuat akses ganda.
- Provider callback diverifikasi sesuai kontrak provider; cocokkan order, nominal, currency dan status; enforce idempotency.
- Redirect frontend bukan bukti pembayaran. Payment/event ambigu diselesaikan melalui inquiry dan rekonsiliasi.
- Refund memiliki lifecycle sendiri. Cabut hanya entitlement sumber transaksi terkait berdasarkan policy; histori belajar tetap disimpan.
- Seat dialokasikan secara atomik; kapasitas tidak boleh terlampaui oleh request bersamaan.
- Wallet opsional menggunakan ledger append-only; koreksi melalui reversal, bukan edit saldo/hapus transaksi.

### Identitas, file dan sertifikat

- Account linking migrasi/SSO tidak otomatis berdasarkan email yang belum diverifikasi.
- Private file dicek terhadap resource owner dan entitlement. Folder ACL FM saja tidak cukup untuk akses peserta premium.
- Sertifikat unik per enrollment/versi kebijakan; penerbitan idempotent. Revoke menyimpan alasan dan actor.
- Verifikasi publik hanya menampilkan data sertifikat minimum yang disetujui; tidak mengungkap email, telepon atau data transaksi.
- Record berelasi dengan pembayaran/riwayat tidak dihapus secara cascade tanpa kebijakan retensi yang disetujui.
- Pesan transaksi dikirim setelah commit; retry delivery tidak mengulang transaksi bisnis.

## Kebutuhan nonfungsional

| Area | Acuan implementasi/verifikasi |
|---|---|
| Security | Authorization server, rate limit, upload validation, sanitizer, audit mutasi sensitif |
| Integritas | Transaction, unique constraint, locking pada seat/payment, idempotent jobs |
| Performa | Pagination, indeks sesuai query, queue pekerjaan berat, media streaming |
| Accessibility | Keyboard, label form, error yang terbaca, responsive pada journey utama |
| Observability | Correlation ID, log teredaksi, payment reconciliation, failed-job monitoring |
| Recovery | Backup database + private assets; restore drill sebelum release |
| Privasi | Data minimum, masking export/log, retensi dan penghapusan yang disepakati |
| Waktu | Simpan timestamp UTC; tampilkan sesuai timezone; expiry memakai server |

SLA, batas upload, target response time, load concurrency, RPO dan RTO harus ditetapkan pada fase 0 berdasarkan kebutuhan dan kapasitas, lalu diuji; belum menjadi janji operasional.
