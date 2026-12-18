# Arsitektur dan integrasi

## Baseline package lokal

Pemeriksaan 26 November 2026; commit lokal, bukan konfirmasi latest remote atau runtime lulus.

| Lokasi | Commit | Peran |
|---|---|---|
| base | 583f41c | Engine Synapse, branch alias 4.1.x-dev |
| module/synapps-auth | 3d69973 | Identity, hierarchy, ACL, API, audit |
| module/synapps-fallback | a6d39ae | Registry slug dinamis |
| module/synmod-cms | 4c5ad2a | Page, article, gallery, menu, page builder |
| module/synmod-fm | 99314a6 | File browser, picker, upload, preview, streaming |
| module/synmod-example | a2db643 | Pattern catalog dan referensi implementasi |
| module/v3-sample | 4625b59 | Host Laravel sample, belum aplikasi Finance School |

Engine meminta PHP ^8.5, Laravel ^13.0, Livewire ^4.0. Auth menerima engine ^3.10 atau ^4.0; CMS meminta ^3.11; FM/Fallback/Example meminta ^3.10. Constraint modul tersebut harus diselaraskan dan diuji sebelum memilih engine 4. Mengubah constraint saja tidak membuktikan kompatibilitas.

Host sample meminta PHP ^8.5/Laravel ^13.17/Livewire ^4.1 dan beberapa dependency tambahan accounting, CRM, region, queue. Path packages dan kebutuhan sebenarnya perlu diaudit sebelum install. Dependency root menentukan repository Composer; konfigurasi repository package dependency tidak otomatis menjadi konfigurasi host.

Auth memiliki adapter opsional untuk `vm-engine/synapps-tenancy`; adapter bukan implementasi tenant isolation. Package tenancy belum termasuk daftar package lokal di atas.

## Target aplikasi

Gunakan modular monolith: satu host Laravel, satu deployment, modul domain jelas, queue untuk proses berat dan integrasi. Database dapat dibagi menurut tenancy kelak jika keputusan kebutuhan mengharuskannya.

Keputusan scope peluncuran: satu academy publik pada satu website. Package tenancy, domain per institusi, seat dan dashboard institution tidak diperlukan untuk launch. Modul organization dalam struktur target adalah perluasan, bukan dependency wajib awal. Schema institusi/tenant pada ERD konseptual tetap menjadi referensi masa depan; jangan otomatis membuat seluruh tabel tersebut pada fase fondasi. Ownership peserta, contribution instructor, dan ACL administratif tetap wajib pada satu academy.

```text
finance-school/
├── base/                         # Engine reusable
├── module/                       # Package reusable
│   ├── synapps-auth/
│   ├── synapps-fallback/
│   ├── synmod-cms/
│   ├── synmod-fm/
│   ├── synmod-example/            # Acuan development
│   └── v3-sample/                 # Sample sumber, dipertahankan sebagai referensi
├── app/                          # USULAN host Finance School
│   ├── composer.json
│   ├── artisan
│   ├── resources/
│   └── synapps/
│       ├── config/
│       ├── themes/
│       └── modules/
│           ├── academy/
│           ├── assessment/
│           ├── commerce/
│           ├── organization/
│           ├── certificate/
│           ├── library/
│           └── engagement/
└── docs/
```

Nama dan pemisahan modul adalah rancangan. Learning path dapat menjadi bagian academy dahulu; gamification/live/donation/wallet diekstrak setelah scope disetujui. Tidak wajib satu repo per domain pada MVP. Gunakan komponen engine dan pattern example sebelum membangun komponen setara.

Untuk development host `app/`, Composer path repository mengarah `../base` dan `../module/<package>` sesuai lokasi. Production menggunakan package/commit terkunci dan build artifact; jangan mengandalkan symlink ke checkout workstation atau floating `@dev` tanpa lock/review.

## Boundary modul

| Modul | Memiliki data | Mengonsumsi kontrak |
|---|---|---|
| Auth package | User/role/permission | Provider email, tenant adapter bila ada |
| CMS/FM packages | Konten publik/file metadata | Auth permission, storage |
| Organization | Institution/member/seat | Auth user, commerce fulfillment |
| Academy | Course/version/lesson/enrollment/progress | Access service, assessment outcomes |
| Assessment | Soal/version/attempt/submission/grade | Enrollment policy dan completion callback |
| Commerce | Product/offer/order/payment/refund/subscription | Provider adapter, access grant/revoke |
| Access service | Entitlement dan evaluasi akses | Commerce/org/free grants; dapat berada di academy pada MVP |
| Certificate | Template version, issuance, revocation | Completion result, identity snapshot |
| Engagement | Notification preferences, Q&A, reminder | Domain events dan scoped recipient |

Antarmodul menggunakan service/contract/event. Jangan menulis langsung tabel payment dari modul assessment atau menetapkan completion dari CMS. Reporting boleh membaca read model scoped tanpa menjadi pemilik state bisnis.

## Runtime

```mermaid
flowchart TB
    U[Browser: Public / Student / Staff] --> W[Web server / Laravel host]
    W --> E[Synapse + Auth + CMS + FM]
    W --> D[Finance School domain services]
    D --> DB[(Database)]
    D --> FS[(Private / public object storage)]
    D --> Q[Queue and scheduler]
    Q --> X[Email / payment inquiry / export]
    P[Payment provider] -->|Verified webhook| W
    W -->|Provider API| P
    W --> O[Logs / metrics / error tracking]
    Q --> O
```

Livewire untuk UI host; API versioned untuk kebutuhan eksternal/mobile yang nyata. Hindari memindahkan bundle frontend StartMuslim sebagai source authoring. Alur dan aturan domain lama dipetakan, bukan menyalin framework lama ke engine baru.

## Kontrak API awal yang diusulkan

| Scope | Resource/action | Kontrol |
|---|---|---|
| Public | GET catalog, course preview, certificate verify | Published visibility, response minimum, limiter |
| Student | POST enrollments; GET/PATCH own progress | Actor binding, entitlement, sequencing |
| Assessment | POST attempts; PUT answers; POST submit | Server timer, attempt state, idempotency |
| Commerce | POST orders/payment attempts; GET own order | Server pricing, ownership, idempotency key |
| Instructor | Course draft, submit review, grading | Contribution scope, permission |
| Institution | Member/seat assignment; report | Institution boundary dan capacity lock |
| Provider | POST webhooks | Provider verification, replay/dedup control |

Prefix dan format final mengikuti konvensi host yang dipilih. Tetapkan envelope JSON konsisten, pagination, validation errors, 401/403/404/409/422/429, serta correlation ID. Request tidak boleh menetapkan actor, amount, score, paid atau completed secara bebas.

## Integrasi dan event

Provider payment dibungkus adapter `createPayment`, `inquiry`, `verifyWebhook`, `refund` sesuai kemampuan provider. Detail signature dan status harus diperiksa pada dokumentasi provider saat implementasi. Retry memakai reference/idempotency key stabil; simpan event dan lakukan rekonsiliasi scheduled.

Event utama: `OrderPaid`, `OrderFulfilled`, `EntitlementGranted`, `EnrollmentStarted`, `LessonCompleted`, `AssessmentPassed`, `AssignmentReviewed`, `EnrollmentCompleted`, `CertificateIssued`, `RefundSucceeded`. Gunakan transactional outbox atau mekanisme dispatch setelah commit dengan recovery yang terbukti; consumer harus idempotent. Job berat: email, PDF, import/export, media processing, report, reconciliation.

Storage membedakan public cover dan private material/submission. URL download singkat atau proxy terautentikasi tetap memerlukan scope; URL yang bisa disalin tidak boleh berlaku selamanya. Notification transaction wajib dipisahkan dari marketing preference sesuai kebijakan komunikasi.

## UI sitemap

- Public: home, katalog, course detail/preview, learning path, artikel, FAQ/kontak, verifikasi sertifikat, auth.
- Student: dashboard, my learning, player/reader, quiz/assignment, order/payment, certificate, profile/notification.
- Instructor: workspace, draft/review course, participants, assignment grading, Q&A.
- Institution: dashboard, members, seat/assignment, training progress, export.
- Admin: katalog/CMS/FM, user/role, editorial review, finance/refund, report, support/settings.

Wireframe detail, design system dan copy per screen merupakan deliverable fase 0–1; sitemap ini belum menentukan layout final.
