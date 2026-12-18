# DFD dan flowchart

DFD menunjukkan perpindahan data, sedangkan flowchart menunjukkan urutan dan keputusan. DFD menggunakan notasi Mermaid pendekatan: persegi = entitas eksternal, lingkaran = proses, silinder = data store. Label dan nomor proses menjadi kontrak lintas dokumen.

## DFD level 0 — konteks

```mermaid
flowchart LR
    U[Visitor / Student] -->|Akun, enrollment, order, jawaban| S((Finance School))
    S -->|Katalog, akses, hasil, sertifikat| U
    T[Instructor / Reviewer] -->|Materi, soal, approval, nilai| S
    S -->|Submission, pertanyaan, laporan kelas| T
    O[Institution Admin] -->|Peserta, seat, assignment| S
    S -->|Progress dan laporan institusi| O
    A[Platform Admin / Finance] -->|Konfigurasi, verifikasi, refund| S
    S -->|Laporan dan audit| A
    S -->|Create payment, inquiry, refund request| G[Payment Provider]
    G -->|Status, webhook, refund result| S
    S -->|Permintaan pesan| N[Notification Provider]
    N -->|Hasil delivery| S
```

## DFD level 1

```mermaid
flowchart TB
    U[Visitor / Student]
    T[Instructor / Reviewer]
    O[Institution Admin]
    A[Platform Admin / Finance]
    G[Payment Provider]
    N[Notification Provider]
    P1((1. Identity / Organization))
    P2((2. Content / Catalog))
    P3((3. Commerce))
    P4((4. Enrollment / Access))
    P5((5. Learning / Assessment))
    P6((6. Certificate / Reporting))
    P7((7. Notification / Audit))
    D1[(D1 Identity / Organization)]
    D2[(D2 Content / Assessment definitions)]
    D3[(D3 Commerce ledger)]
    D4[(D4 Entitlement / Enrollment)]
    D5[(D5 Progress / Submissions)]
    D6[(D6 Certificates)]
    D7[(D7 Audit / Delivery logs)]
    U -->|Account data| P1
    O -->|Membership data| P1
    A -->|User configuration| P1
    P1 <--> D1
    P1 -->|Account result| U
    T -->|Materials, questions, approval| P2
    A -->|Publication configuration| P2
    P2 <--> D2
    P2 -->|Catalog / preview| U
    U -->|Checkout| P3
    A -->|Manual verification / refund| P3
    P3 <--> D3
    P3 -->|Payment / inquiry / refund| G
    G -->|Verified status| P3
    P3 -->|Order status| U
    P3 -->|Fulfillment / reversal facts| P4
    O -->|Seat assignment| P4
    U -->|Free enrollment| P4
    D1 -->|Institution membership| P4
    D2 -->|Enrollment rules| P4
    P4 <--> D4
    P4 -->|Access result| U
    U -->|Activity, answers, questions| P5
    T -->|Grading / answers| P5
    D2 -->|Learning definitions| P5
    D4 -->|Authorized access| P5
    P5 <--> D5
    P5 -->|Progress / result| U
    P5 -->|Submissions / Q&A| T
    D1 -->|Scoped identities| P6
    D3 -->|Transaction facts| P6
    D4 -->|Enrollment facts| P6
    D5 -->|Completion facts| P6
    P6 <--> D6
    P6 -->|Certificate| U
    P6 -->|Reports| O
    P6 -->|Reports / audit view| A
    P1 -->|Identity events| P7
    P2 -->|Content events| P7
    P3 -->|Commerce events| P7
    P4 -->|Access events| P7
    P5 -->|Learning events| P7
    P6 -->|Certificate events| P7
    P7 <--> D7
    P7 -->|Message request| N
    N -->|Delivery status| P7
```

D1–D7 adalah pengelompokan logis, bukan tujuh database terpisah. D2 mencakup metadata aset dan storage file yang dipakai konten; D5 mencakup private submission. Diagram inti tidak mengurai integrasi meeting opsional.

## DFD level 2 — commerce

```mermaid
flowchart LR
    U[Student] -->|Product and coupon selection| P31((3.1 Price / Checkout))
    C[(Product / Offer)] -->|Server price rules| P31
    P31 -->|Order snapshot| D3[(D3 Commerce)]
    P31 -->|Order reference| P32((3.2 Payment Attempt))
    P32 -->|Create request| G[Provider]
    G -->|Instructions| P32
    P32 -->|Payment instructions| U
    G -->|Webhook / inquiry result| P33((3.3 Verify and Deduplicate))
    D3 -->|Expected amount / prior events| P33
    P33 -->|Accepted payment event| D3
    P33 -->|Paid fact| P34((3.4 Fulfill))
    P34 -->|Fulfillment / entitlement fact| P4[Process 4 Access]
    P34 -->|Fulfillment record| D3
    P34 -->|Receipt event| P7[Process 7 Notification]
```

## Flowchart peserta

```mermaid
flowchart TD
    A[Katalog dan preview] --> B[Login / register dan verifikasi]
    B --> C{Sumber akses?}
    C -->|Gratis| D[Validasi enrollment]
    C -->|Pembelian| E[Checkout / payment]
    C -->|Institusi / subscription / grant| F[Validasi entitlement]
    E --> G{Status payment?}
    G -->|Pending| H[Tampilkan status dan tunggu update]
    H --> G
    G -->|Failed / expired| I[Checkout ulang atau batal]
    I --> E
    G -->|Paid verified| D
    F -->|Valid| D
    F -->|Tidak valid| J[Tampilkan opsi memperoleh akses]
    J --> C
    D --> K{Kuota, deadline, duplikasi valid?}
    K -->|Tidak| L[Tampilkan alasan]
    K -->|Ya| M[Enrollment aktif pada versi course]
    M --> N[Pretest jika wajib]
    N --> O[Belajar materi dan evaluasi]
    O --> P{Semua mandatory gate terpenuhi?}
    P -->|Belum| O
    P -->|Ya| Q[Final evaluation jika wajib]
    Q --> R{Lulus?}
    R -->|Belum| S[Remedial / retake jika diizinkan]
    S --> Q
    R -->|Ya| T[Completed]
    T --> U[Review jika diwajibkan]
    U --> V[Sertifikat jika tersedia]
```

## Flowchart authoring

```mermaid
flowchart TD
    A[Draft course/version] --> B[Module, lesson, asset, assessment]
    B --> C[Completion dan certificate rules]
    C --> D[Preview dan validasi]
    D --> E[Submit review]
    E --> F{Disetujui reviewer?}
    F -->|Revisi| G[Catatan revisi]
    G --> B
    F -->|Ya| H[Approved]
    H --> I[Offer/harga dan jadwal publikasi]
    I --> J[Published]
    J --> K[Monitor peserta dan feedback]
    K --> L[Perubahan substansial sebagai versi baru]
    L --> B
```

## Flowchart payment

```mermaid
flowchart TD
    A[Checkout: hitung harga server] --> B[Order dan item snapshot]
    B --> C[Payment attempt dan provider request]
    C --> D[Instruksi pembayaran]
    D --> E[Webhook atau inquiry]
    E --> F{Signature dan data sesuai?}
    F -->|Tidak| G[Reject / audit]
    F -->|Ya| H{Event telah diproses?}
    H -->|Ya| I[Return hasil sebelumnya]
    H -->|Belum| J[Lock dan transaksi database]
    J --> K{Status paid?}
    K -->|Belum| L[Simpan status yang sah]
    K -->|Ya| M[Payment paid dan grant entitlement sekali]
    M --> N[Order fulfilled]
    N --> O[Commit]
    O --> P[Receipt melalui queue]
```

Provider request yang timeout ditandai untuk inquiry, bukan langsung dianggap gagal. Webhook terlambat/paid setelah expiry masuk rekonsiliasi; jangan membuang pembayaran sah tanpa tindak lanjut. Fulfillment gagal setelah payment paid harus dapat di-retry tanpa charge ulang.

## Assignment dan refund

```mermaid
flowchart LR
    A[Student submit tugas] --> B[Submitted]
    B --> C[Instructor review]
    C -->|Revisi dan catatan| D[Revision]
    D -->|Resubmit versi berikut| B
    C -->|Nilai diterima| E[Approved]
    E --> F[Hitung completion kembali]
```

```mermaid
flowchart LR
    A[Refund requested] --> B{Policy dan permission valid?}
    B -->|Tidak| C[Rejected dengan alasan]
    B -->|Ya| D[Approved / processing]
    D --> E[Provider refund / manual settlement]
    E -->|Failed| F[Investigasi / retry aman]
    F --> D
    E -->|Succeeded| G[Catat refund ledger]
    G --> H[Terapkan policy entitlement sumber terkait]
    H --> I[Receipt / audit; histori belajar dipertahankan]
```

## State machine

| Objek | Transisi |
|---|---|
| Course version | Draft → In Review → Revision/Approved → Published → Archived |
| Order | Pending → Fulfilled / Cancelled / Expired; refund dicatat terpisah |
| Payment | Pending → Paid / Failed / Expired; perubahan terlambat direkonsiliasi |
| Refund | Requested → Rejected atau Approved → Processing → Succeeded / Failed |
| Enrollment | Active → In Progress → Completed; suspension/cancellation beralasan |
| Assignment | Submitted → Revision → Submitted; Submitted → Approved |
| Certificate | Issued → Revoked |
| Subscription | Pending → Active → Expired; cancellation mengatur renewal/end access menurut policy |

Setiap transisi sensitif menyimpan actor, waktu, alasan dan correlation ID. Perubahan state dilakukan melalui service domain, bukan patch status bebas dari client.


## Workflow editorial yang sudah diimplementasikan — 27 November 2026

```mermaid
flowchart TD
    D[Draft: identitas, modul, materi, aturan dan penugasan] --> V{Kelengkapan valid?}
    V -- Belum --> D
    V -- Ya: ajukan --> R[Menunggu review: konten terkunci]
    R -- Reviewer minta perbaikan dengan catatan --> D
    R -- Reviewer independen menyetujui --> A[Disetujui: konten tetap terkunci]
    R -- Penulis menarik dengan alasan --> D
    A -- Penulis menarik: approval dibatalkan --> D
    A --> P{Admin menerbitkan dan validasi ulang lulus?}
    P -- Ya --> T[Terbit di katalog]
    P -- Belum --> A
    T -- Buat revisi --> N[Draft versi baru: salinan kurikulum tanpa approval]
    N --> V
    T --> E[Enrollment peserta tetap pada versi sebelumnya]
```

Draft revisi tidak menggantikan versi publik sebelum diterbitkan. Materi non-preview tetap tidak dikirim ke publik. Diagram ini mencakup editorial; akses belajar, progress, penilaian, pembayaran dan sertifikat belum dijalankan oleh workflow ini.


## Alur belajar yang sudah diimplementasikan — 27 November 2026

```mermaid
flowchart TD
    C[Katalog kelas terbit] --> S[Peserta masuk dan memilih mulai belajar]
    S --> A{Akun dan entitlement aktif?}
    A -- Tidak --> X[Akses ditolak, progress lama dipertahankan]
    A -- Ya --> E[Gunakan enrollment current atau buat pada versi terbit]
    E --> P[Player sesuai versi enrollment]
    P --> M{Jenis materi}
    M -- Bacaan --> R[Tampilkan teks privat yang di-escape]
    M -- Video atau audio --> V[Stream file privat setelah pemeriksaan akses]
    M -- Dokumen --> D[Buka PDF privat setelah pemeriksaan akses]
    V --> H[Simpan posisi dan materi terakhir]
    R --> F[Peserta menandai selesai]
    V --> F
    D --> F
    H --> G[Validasi pemilik, versi, akses, dan simpan dalam transaksi]
    F --> G
    G --> T{Semua materi wajib selesai?}
    T -- Ya --> K[Enrollment completed, tanpa sertifikat otomatis]
    T -- Belum --> P
```

Upload terjadi pada draft sebelum review. File pengganti pada revisi mempunyai asset baru; versi/enrollment lama tetap memakai file sebelumnya. Akses file dan progress diperiksa pada setiap request. Pembelian dan subscription masih membutuhkan fulfillment otomatis pada fase berikutnya; command console tersedia untuk grant pilot eksplisit.


## Alur evaluasi dan sertifikat yang sudah diimplementasikan — 27 November 2026

```mermaid
flowchart TD
    M[Seluruh materi wajib selesai] --> A{Akses dan enrollment aktif?}
    A -- Ya --> B{Evaluasi dikonfigurasi pada versi?}
    B -- Ya --> C[Mulai atau lanjutkan attempt snapshot]
    C --> D[Server memeriksa timer, pemilik, soal dan jawaban]
    D --> E{Terlambat?}
    E -- Ya --> F[Expired, nilai 0, kesempatan terpakai]
    E -- Tidak --> G[Nilai dihitung server dari kunci snapshot]
    G --> H{Lulus ambang versi?}
    H -- Tidak --> I{Batas dan cooldown mengizinkan?}
    F --> I
    I -- Ya --> C
    H -- Ya --> J[Persyaratan akademik terpenuhi]
    B -- Tidak --> J
    J --> K{Kebijakan sertifikat}
    K -- none --> N[Completed tanpa sertifikat]
    K -- manual_review --> R[Reviewer independen menyetujui kelulusan]
    K -- after_assessment --> P[Pastikan ada evaluasi yang sudah lulus]
    R --> S[Issue sertifikat unik dan snapshot identitas]
    P --> S
    S --> O[Dokumen pemilik, cetak dan verifikasi publik]
    O --> X[Admin dapat mencabut dengan alasan dan audit]
```

Jalur tanpa evaluasi hanya berlaku jika kebijakan kelas mengizinkan manual review atau tanpa sertifikat; policy otomatis mewajibkan evaluasi sebelum publikasi. Verifikasi publik tidak membuka nama/email/nilai peserta. Retake berhenti setelah lulus, tidak mereset attempt otomatis, dan pengulangan request tidak menghasilkan sertifikat baru.
