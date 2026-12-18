# ERD dan kamus data

Status: rancangan logis. Nama tabel dan tipe fisik harus diselaraskan dengan schema package auth/CMS/FM saat implementasi. Diagram tidak merupakan migration siap jalan. ID menggunakan tipe konsisten dengan host; public ID terpisah boleh digunakan tanpa menggantikan authorization.

## Implementasi fondasi lokal

Sebagian model logis sudah diwujudkan pada `app/database/migrations/2026_11_26_081526_create_academy_foundation_tables.php`. Prefix fisik `academy_` dan `commerce_` menghindari benturan dengan schema package. Bagian ERD selebihnya tetap rancangan, bukan tabel terpasang.

| Domain | Tabel yang sudah dibuat |
|---|---|
| Kurikulum | academy_courses, academy_course_versions, academy_course_instructors, academy_course_modules, academy_lessons |
| Editorial | academy_course_reviewers, academy_course_workflow_events |
| Jalur belajar | academy_learning_paths, academy_learning_path_versions, academy_learning_path_courses |
| Pembelajaran | academy_enrollments, academy_lesson_progress |
| Media privat | academy_lesson_assets |
| Subscription | commerce_subscription_plans, commerce_plan_courses, commerce_subscriptions |
| Akses | academy_course_entitlements |
| Evaluasi | academy_assessments, academy_assessment_questions, academy_assessment_attempts |
| Sertifikat | academy_certificates, academy_certificate_events |

Enrollment mengikat course version melalui FK gabungan dan memiliki `active_slot=1` untuk record current; status cancelled memakai NULL agar histori dapat disimpan tanpa menghalangi enrollment baru. Satu course completed masih current sampai kebijakan re-enrollment ditetapkan. Penulisan harus melalui model/service; operasi SQL langsung dapat melewati normalisasi slot pada model.

Course entitlement menunjuk course dan sumber (`source_kind`, `source_key`), dengan FK subscription/user bila relevan. Baris grant adalah bukti akses yang kelak hanya dibuat fulfillment server, bukan request bebas dari peserta. Tidak ada order/payment nyata atau grant otomatis yang dibangun pada tahap schema ini. Subscription membekukan metadata plan pada `plan_snapshot`; snapshot katalog/path dan fulfillment lengkap masih perlu implementasi sebelum transaksi production.

## Implementasi editorial lokal — 27 November 2026

Migration `2026_11_27_030052_add_course_editorial_workflow.php` sudah diterapkan. `academy_course_versions` mendapat `workflow_status` (draft/in_review/approved/published), `submitted_by`, `reviewed_by`, `submitted_at`, `reviewed_at`, dan `review_note`. Kolom tanggal publikasi tetap menjadi batas visibilitas katalog. Versi yang pernah terbit tidak diubah melalui endpoint editor; revisi menyalin konten ke versi berikutnya.

`academy_course_reviewers` mengikat course dan user, unik per pasangan. Penugasan bersifat per kelas pada peluncuran ini; belum mendukung area editorial/institusi. `academy_course_workflow_events` mengikat course version dan actor user, dengan action, from_status, to_status, note, serta created_at. Endpoint tidak menyediakan pengeditan/penghapusan event; ini histori transisi, bukan audit lengkap setiap ketikan materi.

`completion_rules` saat ini menyimpan `{type: all_mandatory_lessons, certificate_policy: none|manual_review}` yang wajib dipilih sebelum submit. Konfigurasi ini belum menjalankan kelulusan/sertifikat. `academy_lessons.config.source_url` menyimpan referensi HTTPS untuk video/audio/document; tidak dikirim pada halaman katalog publik.

```mermaid
erDiagram
    USER ||--o{ COURSE_REVIEWER : assigned
    COURSE ||--o{ COURSE_REVIEWER : reviewed_by
    COURSE_VERSION ||--o{ COURSE_WORKFLOW_EVENT : records
    USER ||--o{ COURSE_WORKFLOW_EVENT : acts
```

## Implementasi upload dan progress lokal — 27 November 2026

| Tabel/kolom fisik | Field utama | Batas implementasi |
|---|---|---|
| academy_lesson_assets | path unik, original_name, mime_type, size_bytes, created_by, timestamps | Disk local privat; immutable melalui endpoint. File lama tidak langsung dihapus karena dapat dipakai versi terbit. |
| academy_lessons.asset_id | FK nullable ke academy_lesson_assets | Referensi dapat dibagikan oleh salinan versi; mengganti file membuat asset baru. |
| academy_lesson_progress | enrollment_id, lesson_id, last_position_seconds, furthest_position_seconds, started_at, last_seen_at, completed_at, timestamps | Unique enrollment+lesson. Endpoint memvalidasi lesson berada pada course version enrollment; FK tunggal saja tidak membuktikan ownership versi. Jangan menulis langsung via SQL. |
| academy_enrollments.last_lesson_id | FK nullable ke academy_lessons | Diset server dari progress yang sudah lolos scope, untuk resume materi terakhir. |

Migration aset/progress dan penunjuk materi terakhir terpisah, keduanya sudah diterapkan lokal. Update progress mengunci enrollment dalam transaksi untuk mencegah penghitungan completion yang saling menimpa. Implementasi saat ini diuji pada SQLite; perilaku concurrency database produksi belum dinyatakan terverifikasi.

```mermaid
erDiagram
    USER ||--o{ LESSON_ASSET : uploads
    LESSON_ASSET o|--o{ LESSON : used_by_versions
    ENROLLMENT ||--o{ LESSON_PROGRESS : records
    LESSON ||--o{ LESSON_PROGRESS : tracked
    LESSON o|--o{ ENROLLMENT : last_saved_lesson
```

Persentase dihitung dari materi wajib pada versi enrollment. Flag completed berasal dari konfirmasi peserta, sementara posisi media berasal dari browser; keduanya belum bukti penilaian akademik. Status enrollment completed belum berarti sertifikat diterbitkan. Grant pilot console memakai `source_kind=manual`, `source_key=console-pilot` per pasangan user/course, dan mencatat perubahan melalui activity log auth.

## Implementasi evaluasi dan sertifikat lokal — 27 November 2026

| Tabel fisik | Field/batas utama |
|---|---|
| academy_assessments | course_version_id unik, title, passing_percentage, max_attempts, cooldown_minutes, time_limit_minutes nullable, score_policy=best |
| academy_assessment_questions | assessment_id, prompt, choices JSON empat item, correct_index, position; kunci privat |
| academy_assessment_attempts | assessment_id, enrollment_id, attempt_number unik per pasangan, status, snapshot JSON privat, answers JSON privat, started_at, expires_at, finished_at, correct_count, score_basis_points, passed |
| academy_certificates | enrollment_id unik, public_id, number, verification_token unik, snapshot student_name/course_title/course_version/issuer_name, issued_at, issued_by, revoked_at, revocation_reason |
| academy_certificate_events | certificate_id, actor_id nullable untuk proses otomatis, action, note, created_at |

Attempt menyimpan snapshot kunci dan ambang; model menyembunyikan snapshot/answers dari serialisasi umum, dan controller peserta hanya mengirim DTO pertanyaan/pilihan. Hubungan attempt ke assessment/enrollment divalidasi terhadap course version pada service; FK terpisah tidak menggantikan scope versi. Nilai integer basis points (0–10000) dipakai untuk tampilan dua desimal; gate lulus memakai rasio tepat, bukan pembulatan tampilan.

Penerbitan dan grading mengunci enrollment dalam transaksi. Sertifikat unik dan event issue idempotent; revocation tidak menghapus record atau mengizinkan resurrection melalui issue ulang. Dokumen pemilik memakai snapshot penuh; route verifikasi publik hanya menerima field minimum melalui DTO tanpa identitas peserta.

```mermaid
erDiagram
    COURSE_VERSION ||--o| ASSESSMENT : final_evaluation
    ASSESSMENT ||--o{ ASSESSMENT_QUESTION : contains
    ASSESSMENT ||--o{ ASSESSMENT_ATTEMPT : snapshots
    ENROLLMENT ||--o{ ASSESSMENT_ATTEMPT : attempts
    ENROLLMENT ||--o| CERTIFICATE : earns
    CERTIFICATE ||--o{ CERTIFICATE_EVENT : audited
    USER o|--o{ CERTIFICATE_EVENT : reviews_or_revokes
```

Batas: satu final assessment pilihan ganda, belum bank soal/version terpisah, rubrik, assignment atau asset submission. Penomoran sertifikat berupa identitas internal unik; belum tanda tangan digital atau server PDF. Seluruh bagian ERD umum yang belum disebut implementasinya tetap rancangan.

## ERD inti — pembelajaran

```mermaid
erDiagram
    USER ||--o{ INSTITUTION_MEMBER : joins
    INSTITUTION ||--o{ INSTITUTION_MEMBER : contains
    USER ||--o{ COURSE_INSTRUCTOR : teaches
    COURSE ||--o{ COURSE_INSTRUCTOR : assigns
    COURSE ||--|{ COURSE_VERSION : versions
    COURSE_VERSION ||--o{ COURSE_MODULE : contains
    COURSE_MODULE ||--o{ LESSON : contains
    LESSON ||--o{ LESSON_ASSET : attaches
    ASSET ||--o{ LESSON_ASSET : referenced
    USER ||--o{ ENROLLMENT : studies
    COURSE ||--o{ ENROLLMENT : receives
    COURSE_VERSION ||--o{ ENROLLMENT : pins
    ENROLLMENT ||--o{ LESSON_PROGRESS : tracks
    LESSON ||--o{ LESSON_PROGRESS : measured
    ENROLLMENT ||--o{ ASSESSMENT_ATTEMPT : performs
    ASSESSMENT ||--o{ ASSESSMENT_ATTEMPT : receives
    ASSESSMENT ||--|{ ASSESSMENT_VERSION : versions
    ASSESSMENT_VERSION ||--o{ ASSESSMENT_QUESTION : contains
    QUESTION_VERSION ||--o{ ASSESSMENT_QUESTION : selected
    COURSE_VERSION ||--o{ COURSE_ASSESSMENT : requires
    ASSESSMENT_VERSION ||--o{ COURSE_ASSESSMENT : assigned
    ASSESSMENT_VERSION ||--o{ ASSESSMENT_ATTEMPT : pins
    ASSESSMENT_ATTEMPT ||--o{ ATTEMPT_ANSWER : contains
    ASSESSMENT_QUESTION ||--o{ ATTEMPT_ANSWER : answered
    ENROLLMENT ||--o{ ASSIGNMENT_SUBMISSION : submits
    LESSON ||--o{ ASSIGNMENT_SUBMISSION : receives
    USER ||--o{ ASSIGNMENT_SUBMISSION : reviews
    ENROLLMENT ||--o| CERTIFICATE : earns
    CERTIFICATE_TEMPLATE_VERSION ||--o{ CERTIFICATE : renders
```

`COURSE_ASSESSMENT` menyimpan scope pretest/final/module/lesson dan target yang konsisten dengan course version. FK lesson/module opsional harus divalidasi; bila DB mendukung, gunakan check constraint. Lesson assignment memiliki konfigurasi rubric dan submission requirements.

## ERD commerce dan akses

```mermaid
erDiagram
    USER ||--o{ PURCHASE_ORDER : places
    PURCHASE_ORDER ||--|{ ORDER_ITEM : contains
    PRODUCT ||--o{ OFFER : priced
    OFFER ||--o{ ORDER_ITEM : sold
    PRODUCT ||--o{ PRODUCT_RESOURCE : grants
    PURCHASE_ORDER ||--o{ PAYMENT : attempts
    PAYMENT ||--o{ PAYMENT_EVENT : records
    PAYMENT ||--o{ REFUND : refunds
    ORDER_ITEM ||--o{ REFUND_ITEM : reversed
    REFUND ||--|{ REFUND_ITEM : contains
    USER ||--o{ ENTITLEMENT : owns
    ORDER_ITEM o|--o{ ENTITLEMENT : purchase_source
    SUBSCRIPTION o|--o{ ENTITLEMENT : membership_source
    SEAT_ASSIGNMENT o|--o{ ENTITLEMENT : institution_source
    USER ||--o{ SUBSCRIPTION : subscribes
    OFFER ||--o{ SUBSCRIPTION : defines
    INSTITUTION ||--o{ SEAT_POOL : purchases
    SEAT_POOL ||--o{ SEAT_ASSIGNMENT : allocates
    USER ||--o{ SEAT_ASSIGNMENT : receives
    USER ||--o{ LEARNING_PATH_ENROLLMENT : joins
    LEARNING_PATH ||--o{ LEARNING_PATH_ENROLLMENT : enrolls
    LEARNING_PATH ||--o{ LEARNING_PATH_COURSE : includes
    COURSE ||--o{ LEARNING_PATH_COURSE : belongs
```

`PRODUCT_RESOURCE` map produk ke course, learning path, e-book atau live event. `ENTITLEMENT` menyimpan resource tujuan dan sumber grant. Relasi polymorphic tidak memiliki FK lintas semua tabel; enforce allowlist tipe, validasi resource, dan orphan audit. Alternatif tabel grant khusus per resource dapat dipilih saat schema fisik jika FK ketat lebih diprioritaskan.

## Kamus data inti

Kolom umum: `id`, `created_at`, `updated_at`; actor/status/audit sesuai kebutuhan. Soft delete bukan default semua tabel: ledger dan event historis dipertahankan sebagai immutable record.

| Entitas | Kolom penting | Integritas / penggunaan |
|---|---|---|
| users/roles/permissions | Mengikuti schema synapps-auth | Jangan membuat user table paralel |
| institutions | public_id, name, status | Boundary organisasi; bukan otomatis tenant |
| institution_members | institution_id, user_id, membership_role, status | Unique institution + user |
| courses | public_id, slug, institution_id nullable, status | Slug unik dalam namespace yang dipilih |
| course_versions | course_id, version, title, overview, completion_rules, published_at | Unique course + version; published content dipertahankan |
| course_instructors | course_id, user_id, assignment_role | Unique course + user + role |
| course_modules | course_version_id, title, position | Order deterministik; position diindeks |
| lessons | module_id, type, title, position, mandatory, preview, config | Semua resource harus berada pada versi course yang benar |
| assets | disk, path, mime, size, checksum, visibility, owner_id | Path internal, bukan URL permanen untuk file private |
| lesson_assets | lesson_id, asset_id, purpose | Referensi aset; deletion memeriksa penggunaan |
| enrollments | user_id, course_id, course_version_id, status, started_at, completed_at | Satu enrollment aktif per user/course; histori re-enroll mengikuti policy |
| lesson_progress | enrollment_id, lesson_id, status, reading_position, watched_seconds, completed_at | Unique enrollment + lesson; validasi lesson dalam versi enrollment |
| questions/question_versions | question_id, version, type, prompt, options, answer_key, explanation | Answer key private; published version immutable |
| assessments/assessment_versions | title, version, passing_score, duration, max_attempts, scoring_policy | Policy version disimpan pada attempt |
| assessment_questions | assessment_version_id, question_version_id, position, points | Snapshot selection/draw untuk random pool |
| course_assessments | course_version_id, assessment_version_id, scope, target_id, mandatory | Penempatan pretest/final/module/lesson |
| assessment_attempts | enrollment_id, assessment_version_id, attempt_no, started_at, expires_at, submitted_at, score, status | Attempt atomik, timer server, satu attempt aktif sesuai policy |
| attempt_answers | attempt_id, assessment_question_id, answer, points | Unique attempt + question; answer history bila diperlukan |
| assignment_submissions | enrollment_id, lesson_id, revision_no, asset_id, text_answer, status, reviewer_id, score, notes | Unique enrollment + lesson + revision; histori tetap |
| certificate_template_versions | template_id, version, layout, asset_refs | Snapshot layout tidak berubah setelah issue |
| certificates | enrollment_id, template_version_id, number, issued_at, revoked_at, reason, artifact_path | Unique enrollment dan number; regeneration bukan sertifikat baru |
| products/product_resources | kind, resource_type, resource_id | Penawaran tidak mengubah definisi course |
| offers | product_id, currency, amount_minor, validity_policy, status | Harga dapat berubah; order tetap memakai snapshot |
| purchase_orders | user_id, public_id, status, currency, total_minor, expires_at | Total konsisten dengan item/discount |
| order_items | order_id, offer_id, title_snapshot, unit_price_minor, quantity, discount_minor, access_policy_snapshot | Tidak dihitung ulang memakai harga terkini |
| payments | order_id, provider, provider_reference, idempotency_key, amount_minor, currency, status, paid_at | Unique provider + reference; retry attempt baru |
| payment_events | payment_id, provider_event_key, payload_hash, verification_result, received_at | Unique provider event jika tersedia; raw payload teredaksi/retensi terbatas |
| refunds/refund_items | payment_id, provider_reference, status, amount_minor, order_item_id, reason | Total refund berhasil tidak melebihi paid amount |
| entitlements | user_id, resource_type/id, source_type/id, starts_at, expires_at, revoked_at | Grant sumber unik; akses aktif bila ada grant valid |
| subscriptions | user_id, offer_id, status, starts_at, period_end, cancel_at_period_end | Renewal menghasilkan transaksi dan periode baru |
| seat_pools | institution_id, product_id, capacity, valid_from/to | Kapasitas kontrak; update melalui transaksi |
| seat_assignments | pool_id, user_id, assigned_at, released_at | Unique alokasi aktif; aturan reassignment disepakati |
| learning_paths/path_courses | slug, title, course_id, position, mandatory | Versioning path sebelum peserta production |
| audit_events | actor_id, action, resource_type/id, correlation_id, redacted_diff, occurred_at | Append-only; tidak menyimpan password/token |
| notification_deliveries | event_key, recipient_id, channel, status, attempts, sent_at | Dedup key, retry dan preferensi penerima |

## Entitas perluasan

- Library: `ebooks`, `ebook_versions`, `ebook_progress`; akses melalui entitlement, file melalui assets.
- Engagement: `bookmarks`, `module_questions`, `module_answers`, `notification_preferences`, `support_tickets`.
- Live: `live_sessions`, `live_registrations`, `attendance_events`; join URL private.
- Gamification: `xp_events`, `badges`, `user_badges`, `streak_summaries`; unique business event untuk reward.
- Wallet: `wallets`, `wallet_entries`, `coin_topups`; ledger entry immutable, idempotent business reference, lock saat spending.
- Donation: `donations`, payment reference, receipt dan `transparency_reports`; identitas donor tidak otomatis publik.
- CMS/FM: gunakan schema package; jangan menduplikasi article, page, gallery, menu dan file metadata tanpa kebutuhan domain.

## Indeks dan constraint minimum

Indeks query utama: enrollment `(user_id,status)`, progress `(enrollment_id,status)`, course `(status,published_at)` pada lokasi status yang dipilih, order `(user_id,created_at)`, payment `(status,created_at)`, entitlement `(user_id,resource_type,resource_id)`, membership `(institution_id,status)`.

Gunakan unique constraint untuk identifier, external reference, dedup key dan pivot. Active-only uniqueness disesuaikan DB yang dipilih; bila tidak mendukung partial index, gunakan active marker atau tabel current enrollment dengan transaction, bukan check aplikasi tanpa locking. FK transaksi/histori umumnya restrict; anonymization mengikuti kebijakan retensi.

## Mapping migrasi awal

| Sumber | Tujuan rancangan | Perhatian |
|---|---|---|
| Smart Academy TrainingProgram | courses + course_versions | Mapping institusi, harga, jadwal, certificate |
| TrainingModule / TrainingMaterial | course_modules / lessons / assets | Terjemahkan tipe, mandatory dan file private |
| StartMuslim Course / Module | courses + versions / lessons | Modul sumber dapat memuat content/resource sekaligus |
| Enrollment kedua sistem | enrollments + entitlement | Status numerik tidak disalin tanpa mapping |
| Quiz dan submission | assessment versions / attempts / answers | Pertahankan hasil historis dan scoring policy |
| Payment/token/purchase | order/payment/grant + legacy reference | Token unused/used/expired memerlukan mapping eksplisit |
| CMS artikel/galeri | Schema synmod-cms | Slug collision dan redirect |

Sediakan `legacy_id_map(source_system, entity_type, legacy_id, target_id, batch_id)` dengan unique source key. Import tidak boleh memicu email, charge, reward atau penerbitan sertifikat baru secara otomatis.
