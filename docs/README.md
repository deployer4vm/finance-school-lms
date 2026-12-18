# Acuan proyek Finance School

Tanggal baseline: 26 November 2026 (Asia/Jakarta). Status: **DRAFT — untuk validasi bisnis dan teknis**.

## Cara menggunakan dokumen

- **Fakta baseline** adalah hasil pemeriksaan source lokal pada tanggal baseline.
- **Rancangan** adalah target implementasi yang diusulkan, belum merupakan fitur tersedia.
- **Keputusan terbuka** membutuhkan persetujuan owner sebelum implementasi yang bergantung padanya.
- Diagram menggunakan Mermaid. Baca melalui viewer Markdown yang mendukung Mermaid; source diagram tetap dapat dibaca sebagai teks.

| Dokumen | Penggunaan |
|---|---|
| [Katalog fitur Sekolah Keuangan](katalog-fitur-sekolah-keuangan.md) | Katalog 64 fitur rencana pengembangan menurut pengguna dan fase |
| [01 — Bisnis](01-konsep-bisnis.md) | Menetapkan pengguna, nilai, produk, pendapatan, dan KPI |
| [02 — Kebutuhan](02-kebutuhan-dan-aturan-bisnis.md) | Backlog produk, akses, aturan, dan acceptance criteria |
| [03 — DFD/flowchart](03-dfd-dan-flowchart.md) | Aliran data, alur aktivitas, state, dan failure path |
| [04 — ERD/data](04-erd-dan-kamus-data.md) | Model konseptual/logis sebelum migration fisik |
| [05 — Arsitektur](05-arsitektur-dan-integrasi.md) | Batas modul, package, API, dan integrasi |
| [06 — Delivery](06-roadmap-dan-delivery.md) | Fase, gate, migrasi, QA, operasi, dan risiko |
| [07 — Fase 0](07-fase-0-kesiapan-dan-keputusan.md) | Audit kesiapan, keputusan terbuka, dan checklist fondasi |
| [08 — PRD peluncuran](08-prd-peluncuran.md) | Scope satu academy, tiga pilihan produk, journey dan acceptance criteria |

## Keputusan yang harus ditutup

| ID | Keputusan | Usulan awal | Owner / gate |
|---|---|---|---|
| DEC-01 | Segmen peluncuran | Dikonfirmasi: satu academy untuk peserta umum; pengelolaan institusi menyusul | Dikonfirmasi pengguna |
| DEC-02 | Model akses | Dikonfirmasi: kelas/program satuan, learning path, subscription pada peluncuran; harga, masa akses, isi plan dan renewal belum ditetapkan | Business owner / sebelum commerce |
| DEC-03 | Pembayaran awal | Satu provider dahulu; pilihan belum ditetapkan | Finance + engineering / sebelum integrasi |
| DEC-04 | Multi-tenant | Dikonfirmasi: satu website bersama; dashboard institusi, domain khusus dan tenant isolation di luar launch | Dikonfirmasi pengguna |
| DEC-05 | Retake dan kelulusan | Konfigurasi per assessment; nilai dan batas belum ditetapkan | Academic owner / sebelum assessment |
| DEC-06 | Refund dan pencabutan akses | Policy tertulis per jenis penawaran | Finance + product / sebelum paid launch |
| DEC-07 | Migrasi sistem lama | Inventaris dan mapping dahulu; tidak otomatis seluruh data | Data owner / sebelum import |
| DEC-08 | Instructor dan hak konten | Approval editorial; kontrak hak publikasi ditetapkan owner | Business owner / sebelum onboarding instructor |
| DEC-09 | Host dan versi package | Host berbasis sample, engine 4; compatibility test wajib | Engineering / fase 0 |
| DEC-10 | Coin/donasi dan perluasan membership | Coin/donasi opsional; subscription inti sudah masuk peluncuran melalui DEC-02 | Business owner / sebelum fase terkait |
| DEC-11 | Lama simpan data dan penghapusan | Jadwal retensi per jenis data ditetapkan sebelum produksi | Data owner / release gate |

Owner di atas adalah peran, bukan penugasan kepada orang tertentu. Tanggal, budget, target KPI, SLA, RPO/RTO dan personel belum disepakati.

## Sumber baseline lokal

- Smart Academy: `../../sav2/docs/00-current-implementation-status.md`, domain module dan route di `../../sav2/apps-base/app/MainApp/Modules/`.
- StartMuslim: `/Users/nisaagustina/Downloads/startmuslim-backend/routes/api/`, model dan service pada project yang sama.
- Frontend StartMuslim: `/Users/nisaagustina/Downloads/beta.startmuslim.com/` merupakan build output; source frontend authoring belum menjadi bagian baseline ini.
- Engine/module Finance School: manifest Composer, module metadata, dan README package lokal. Snapshot commit tercantum dalam dokumen 05.

Status deployment historis pada dokumentasi sumber tidak membuktikan kesiapan environment Finance School. Saat implementasi, verifikasi ulang package, schema sumber, dan perilaku runtime.
