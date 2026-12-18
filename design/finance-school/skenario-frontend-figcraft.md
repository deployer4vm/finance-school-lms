# Skenario frontend Finance School untuk Figcraft

Buka [Finance School LMS - Student Prototype.figcraft](<Finance School LMS - Student Prototype.figcraft>). Pilih **Frontend Desktop** atau **Frontend Mobile**, lalu klik **Present**. Gunakan pemilih flow di kiri atas untuk berpindah skenario.

## Skenario utama — dari mencoba materi sampai mengikuti kelas

Rani, pemilik usaha kecil, ingin belajar mengelola arus kas. Ia membuka **Dasar Arus Kas Pribadi** untuk mengetahui apakah kelasnya cocok sebelum membuat akun. Mulai dari **Discover and learn** di Desktop atau **Mobile learning journey** di Mobile.

| Langkah | Frame | Aksi peserta dan respons yang diharapkan |
| --- | --- | --- |
| 1 | Home → Courses | Klik **Explore Courses**, lalu pilih kartu kelas. Katalog membuka **Course Detail**. |
| 2 | Course Detail → Lesson Preview | Baca ringkasan dan silabus, lalu klik **Preview Lesson**. Pengunjung dapat membaca materi yang ditandai sebagai preview. **Back to Course** kembali ke detail. |
| 3 | Course Detail → Sign Up / Sign In | Klik **Start Learning** saat belum masuk. Peserta masuk atau membuat akun dan memverifikasi email jika diperlukan. Setelah itu, ia kembali ke konteks kelas yang dipilih. |
| 4 | Course Detail → Learning Player | Untuk kelas gratis yang terbuka, klik **Enroll for Free**, lalu buka materi pertama. Jika kuota penuh atau pendaftaran ditutup, tampilkan alasannya di detail kelas. |
| 5 | Learning Player → My Learning → Learning Player | Baca atau putar materi, lalu tandai selesai. Saat kembali lewat **My Learning**, pilih **Continue Learning** dan lanjutkan dari materi terakhir dengan progres sebelumnya. |
| 6 | Learning Player → Assessment → Results | Setelah materi wajib selesai, pilih **Start Assessment** jika evaluasi diwajibkan. Tampilkan nilai dan hasil. Jika belum lulus, tampilkan **Try Again** saat percobaan berikutnya tersedia. |
| 7 | Results → Certificates → Certificate Detail | Pilih **Go to Certificates**, lalu **View Certificate** untuk membuka sertifikat demo. Gunakan flow **Certificate Review** untuk melihat varian **Pending Review**. |

Gunakan **Resume Learning** untuk mencoba peserta yang telah menyelesaikan dua materi. **Enrollment Full** dan **Enrollment Closed** membuka contoh kelas saat pendaftaran tidak tersedia.

## Skenario pembelian dan status akses

| Skenario | Rangkaian frame dan hasil yang diuji |
| --- | --- |
| Pembelian kelas satuan | **Course Detail → Checkout → Order Status → My Learning**. Peserta memeriksa ringkasan dan total. Saat status **Pending**, tampilkan instruksi dan cara memeriksa status. Aktifkan **Start Learning** setelah pembayaran terverifikasi dan akses tersedia. Jika **Failed** atau **Expired**, tampilkan **Try Again** bila pembelian masih tersedia. |
| Pembelian learning path | **Learning Paths → Learning Path Detail → Checkout → Order Status → My Learning**. Pada detail, tampilkan kelas yang termasuk, urutan, dan kelas wajib. Setelah akses aktif, tampilkan progres per kelas dan progres path. Kelas yang sudah ditempuh tetap membawa progresnya. |
| Pembelian dan berakhirnya subscription | **Plans → Plan Detail → Checkout → Order Status → My Learning**. Sebelum membeli, peserta dapat melihat isi katalog dan periode akses. Saat periode berakhir, tampilkan **Expired**. Materi yang hanya tercakup dalam plan kehilangan akses, riwayat tetap terlihat, dan kelas dengan hak akses pembelian yang masih berlaku tetap dapat dibuka. |

Gunakan flow **Single Course Purchase**, **Learning Path Purchase**, dan **Subscription Purchase** untuk memulai dengan akun demo yang sudah masuk. Pada **Pending**, gunakan **Simulate Payment Result** untuk mencoba **Paid**, **Failed**, atau **Expired**. Flow **Subscription Expired** membuka contoh peserta dengan subscription yang berakhir dan pembelian kelas satuan yang masih aktif.

Setiap flow memakai kondisi demo tersendiri. Harga, periode akses, hasil evaluasi, dan sertifikat adalah data contoh. Tombol memindahkan frame untuk menyimulasikan autentikasi, pembayaran, progres, dan akses belajar.

## Brief siap disalin

```text
Lanjutkan prototipe Finance School LMS di page Frontend Desktop dan Frontend Mobile. Pertahankan gaya visual dan komponen yang sudah ada. Gunakan lebar 1440 px dan 390 px sesuai desain saat ini.

Buat alur peserta Finance School dari Home → Courses → Course Detail → Lesson Preview → Sign Up atau Sign In → akses kelas → Learning Player → Assessment → Results → Certificates. Setelah masuk, kembalikan peserta ke kelas yang ia pilih. Sediakan My Learning dengan tombol Continue Learning untuk membuka materi terakhir.

Tambahkan cabang Enroll for Free, pembelian kelas satuan, pembelian learning path, dan subscription. Tampilkan isi learning path secara berurutan dan rincian katalog plan sebelum checkout. Buat status pembayaran Pending, Paid, Failed, dan Expired. Saat pembayaran terverifikasi dan akses tersedia, hubungkan ke My Learning. Saat subscription berakhir, tunjukkan bahwa histori masih terlihat dan kelas yang dibeli terpisah tetap bisa dibuka selama akses pembelian masih berlaku.

Hubungkan tombol utama antarframe. Pakai bahasa Inggris untuk navigasi, aksi, dan status antarmuka. Isi judul dan deskripsi kelas dengan contoh berbahasa Indonesia. Gunakan harga, periode, dan nilai hanya sebagai data demo yang diberi label.
```

- [PRD peluncuran dan acceptance criteria](../../docs/08-prd-peluncuran.md)
- [Flowchart peserta dan aturan akses](../../docs/03-dfd-dan-flowchart.md)
