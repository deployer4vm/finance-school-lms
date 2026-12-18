<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Profile Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used in the profile management pages.
    |
    */

    // Judul Halaman
    'title' => 'Profil Saya',
    'edit_profile' => 'Edit Profil',
    'security' => 'Keamanan',
    'activity_log' => 'Log Aktivitas',
    'dashboard' => 'Dashboard',

    // Navigasi
    'nav' => [
        'profile' => 'Profil',
        'security' => 'Keamanan',
        'activity' => 'Log Aktivitas',
    ],

    // Halaman Edit Profil
    'profile' => [
        'heading' => 'Informasi Profil',
        'description' => 'Perbarui informasi profil akun Anda termasuk nama, alamat email, dan avatar.',
        'name' => 'Nama',
        'name_placeholder' => 'Masukkan nama lengkap Anda',
        'email' => 'Alamat Email',
        'email_placeholder' => 'Masukkan alamat email Anda',
        'username' => 'Nama Pengguna',
        'username_placeholder' => 'Masukkan nama pengguna Anda',
        'username_help' => ':min-:max karakter, hanya huruf, angka, garis bawah, dan tanda hubung.',
        'avatar' => 'Avatar Profil',
        'avatar_help' => 'Ukuran maksimum: 1500x1500px. Gambar akan otomatis diubah ukurannya menjadi 512x512px dan dipotong dari tengah jika tidak persegi. Format yang diterima: JPG, PNG, WebP',
        'avatar_warning' => 'Catatan: Gambar yang diunggah akan otomatis diubah ukurannya menjadi 512x512px. Gambar yang tidak persegi akan dipotong dari tengah.',
        'current_avatar' => 'Avatar Saat Ini',
        'remove_avatar' => 'Hapus Avatar',
        'save' => 'Simpan Perubahan',
        'saving' => 'Menyimpan...',

        // Pesan Sukses/Kesalahan
        'updated' => 'Profil berhasil diperbarui!',
        'update_failed' => 'Gagal memperbarui profil. Silakan coba lagi.',
        'avatar_updated' => 'Avatar berhasil diperbarui!',
        'avatar_removed' => 'Avatar berhasil dihapus!',
        'avatar_invalid' => 'File avatar tidak valid. Gunakan format JPG, PNG, atau WebP.',
        'avatar_too_large' => 'File avatar terlalu besar. Ukuran maksimum adalah 5MB.',
        'avatar_dimensions' => 'Dimensi avatar melebihi maksimum 512x512px.',

        // Kesalahan Validasi
        'name_required' => 'Nama wajib diisi',
        'name_min' => 'Nama minimal 2 karakter',
        'name_max' => 'Nama tidak boleh melebihi 255 karakter',
        'email_required' => 'Email wajib diisi',
        'email_invalid' => 'Silakan masukkan alamat email yang valid',
        'email_taken' => 'Alamat email ini sudah digunakan',
        'username_required' => 'Nama pengguna wajib diisi',
        'username_taken' => 'Nama pengguna ini sudah diambil',
        'avatar_file' => 'Avatar harus berupa file',
        'avatar_image' => 'Avatar harus berupa gambar',
        'avatar_mimes' => 'Avatar harus berupa gambar JPG, PNG, atau WebP',
        'avatar_max' => 'Avatar tidak boleh melebihi 5MB',
    ],

    // Perubahan Email
    'email_change' => [
        'confirm_title' => 'Konfirmasi Perubahan Email',
        'confirm_message' => 'Anda akan mengubah alamat email dari <strong>:old_email</strong> menjadi <strong>:new_email</strong>.<br><br>Email verifikasi akan dikirim ke alamat baru. Anda akan keluar setelah mengonfirmasi perubahan ini.',
        'confirm_button' => 'Ya, Ubah Email',
        'cancel_button' => 'Batal',
        'pending_notice' => 'Perubahan email tertunda. Silakan periksa <strong>:email</strong> untuk memverifikasi alamat email baru Anda.',
        'cancel_pending' => 'Batalkan Perubahan Email',
        'verification_sent' => 'Email verifikasi dikirim ke :email. Silakan periksa kotak masuk Anda.',
        'verification_failed' => 'Verifikasi perubahan email gagal atau sudah kedaluwarsa.',
        'verified' => 'Alamat email berhasil diubah! Silakan masuk dengan email baru Anda.',
        'cancelled' => 'Permintaan perubahan email dibatalkan.',
        'invalid_token' => 'Token verifikasi tidak valid atau sudah kedaluwarsa.',
        'expired' => 'Tautan verifikasi perubahan email sudah kedaluwarsa.',

        // Notifikasi email
        'verify_subject' => 'Verifikasi Alamat Email Baru Anda',
        'verify_greeting' => 'Halo :name',
        'verify_line1' => 'Anda baru-baru ini meminta untuk mengubah alamat email Anda menjadi :email.',
        'verify_line2' => 'Klik tombol di bawah untuk memverifikasi dan mengaktifkan alamat email baru Anda:',
        'verify_action' => 'Verifikasi Alamat Email',
        'verify_line3' => 'Tautan verifikasi ini akan kedaluwarsa dalam :hours jam.',
        'verify_line4' => 'Jika Anda tidak meminta perubahan ini, abaikan email ini dan alamat email asli Anda akan tetap aktif.',
    ],

    // Halaman Keamanan
    'security_page' => [
        'heading' => 'Pengaturan Keamanan',
        'description' => 'Kelola kata sandi dan pengaturan autentikasi dua faktor Anda.',
    ],

    // Perubahan Kata Sandi
    'password' => [
        'heading' => 'Ubah Kata Sandi',
        'description' => 'Perbarui kata sandi Anda untuk menjaga akun tetap aman. OTP akan dikirim ke email Anda untuk verifikasi.',
        'new_password' => 'Kata Sandi Baru',
        'new_password_placeholder' => 'Masukkan kata sandi baru',
        'confirm_password' => 'Konfirmasi Kata Sandi Baru',
        'confirm_password_placeholder' => 'Masukkan ulang kata sandi baru',
        'otp' => 'Kata Sandi Sekali Pakai (OTP)',
        'otp_placeholder' => 'Masukkan OTP 6 digit',
        'otp_help' => 'Periksa email Anda untuk kode verifikasi 6 digit',
        'send_otp' => 'Kirim OTP ke Email',
        'sending_otp' => 'Mengirim...',
        'otp_sent' => 'OTP dikirim ke email Anda. Silakan periksa kotak masuk Anda.',
        'otp_failed' => 'Gagal mengirim OTP. Silakan coba lagi.',
        'update' => 'Perbarui Kata Sandi',
        'updating' => 'Memperbarui...',
        'updated' => 'Kata sandi berhasil diperbarui!',
        'update_failed' => 'Gagal memperbarui kata sandi. Periksa OTP Anda dan coba lagi.',
        'invalid_otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',

        // Kesalahan Validasi
        'new_password_required' => 'Kata sandi baru wajib diisi',
        'new_password_min' => 'Kata sandi minimal 8 karakter',
        'new_password_confirmed' => 'Konfirmasi kata sandi tidak cocok',
        'new_password_strength' => 'Kata sandi harus mengandung minimal satu huruf kapital, satu huruf kecil, satu angka, dan satu karakter khusus',
        'otp_required' => 'OTP wajib diisi',
        'otp_digits' => 'OTP harus 6 digit',
    ],

    // Autentikasi Dua Faktor
    '2fa' => [
        'heading' => 'Autentikasi Dua Faktor (2FA)',
        'description' => 'Tambahkan lapisan keamanan ekstra ke akun Anda dengan mengaktifkan autentikasi dua faktor melalui email.',
        'status' => 'Status',
        'enabled' => 'Aktif',
        'disabled' => 'Nonaktif',
        'required' => 'Wajib (Pengguna Dev)',
        'enable' => 'Aktifkan 2FA',
        'disable' => 'Nonaktifkan 2FA',
        'enabling' => 'Mengaktifkan...',
        'disabling' => 'Menonaktifkan...',

        // Aktifkan 2FA
        'enable_title' => 'Aktifkan Autentikasi Dua Faktor',
        'enable_description' => 'Untuk mengaktifkan 2FA, kami perlu memverifikasi identitas Anda. OTP akan dikirim ke email Anda.',
        'enable_success' => 'Autentikasi dua faktor berhasil diaktifkan!',
        'enable_failed' => 'Gagal mengaktifkan 2FA. Periksa OTP Anda dan coba lagi.',

        // Nonaktifkan 2FA
        'disable_title' => 'Nonaktifkan Autentikasi Dua Faktor',
        'disable_description' => 'Untuk menonaktifkan 2FA, kami perlu memverifikasi identitas Anda. OTP akan dikirim ke email Anda.',
        'disable_warning' => 'Menonaktifkan 2FA akan membuat akun Anda kurang aman.',
        'disable_dev_warning' => 'Pengguna dev tidak dapat menonaktifkan autentikasi dua faktor karena wajib untuk keamanan.',
        'disable_success' => 'Autentikasi dua faktor berhasil dinonaktifkan.',
        'disable_failed' => 'Gagal menonaktifkan 2FA. Periksa OTP Anda dan coba lagi.',

        // Kolom OTP
        'otp' => 'Kode Verifikasi (OTP)',
        'otp_placeholder' => 'Masukkan OTP 6 digit',
        'otp_help' => 'Periksa email Anda untuk kode verifikasi 6 digit',
        'send_otp' => 'Kirim OTP',
        'verify' => 'Verifikasi dan Aktifkan',
        'verify_disable' => 'Verifikasi dan Nonaktifkan',
        'cancel' => 'Batal',
    ],

    // Autentikator TOTP
    'totp' => [
        'heading' => 'Aplikasi Autentikator (TOTP)',
        'description' => 'Gunakan aplikasi autentikator seperti Google Authenticator, Authy, atau Microsoft Authenticator untuk autentikasi dua faktor yang lebih kuat.',
        'status' => 'Status',
        'enabled' => 'Aktif',
        'disabled' => 'Nonaktif',
        'required' => 'Wajib',
        'backup_codes_available' => ':count kode cadangan tersedia|:count kode cadangan tersedia',

        // Alur Pengaturan
        'setup' => 'Atur Autentikator',
        'setup_title' => 'Atur Aplikasi Autentikator',
        'setup_description' => 'Pindai kode QR di bawah dengan aplikasi autentikator Anda, atau masukkan kunci rahasia secara manual.',
        'manual_entry' => 'Kunci Rahasia untuk Entri Manual:',
        'next' => 'Selanjutnya',
        'cancel' => 'Batal',

        // Langkah Verifikasi
        'verify_title' => 'Verifikasi Kode Autentikator',
        'verify_description' => 'Masukkan kode 6 digit dari aplikasi autentikator Anda untuk menyelesaikan pengaturan.',
        'code' => 'Kode Verifikasi',
        'code_placeholder' => '000000',
        'verify' => 'Verifikasi dan Aktifkan',
        'verifying' => 'Memverifikasi...',
        'invalid_code' => 'Kode verifikasi tidak valid. Silakan coba lagi.',
        'activation_failed' => 'Gagal mengaktifkan TOTP. Silakan coba lagi.',

        // Kode Cadangan
        'backup_codes_title' => 'Kode Cadangan Anda',
        'backup_codes_description' => 'Simpan kode cadangan ini di tempat yang aman. Setiap kode hanya dapat digunakan sekali.',
        'backup_codes_warning' => 'Penting: Kode ini hanya akan ditampilkan sekali. Simpan sekarang!',
        'done' => 'Selesai',

        // Kelola TOTP
        'disable' => 'Nonaktifkan Autentikator',
        'disable_title' => 'Nonaktifkan Aplikasi Autentikator',
        'disable_description' => 'Menonaktifkan autentikator akan menghapus perlindungan TOTP dari akun Anda.',
        'disable_warning' => 'Peringatan: Ini akan membuat akun Anda kurang aman.',
        'disable_confirm' => 'Nonaktifkan TOTP',
        'disabling' => 'Menonaktifkan...',
        'disable_success' => 'Aplikasi autentikator berhasil dinonaktifkan.',
        'disable_failed' => 'Gagal menonaktifkan TOTP. Silakan coba lagi.',

        // Manajemen Kode Cadangan
        'regenerate_codes' => 'Regenerasi Kode Cadangan',
        'regenerate_codes_title' => 'Regenerasi Kode Cadangan',
        'regenerate_codes_description' => 'Buat kode cadangan baru. Ini akan membatalkan semua kode cadangan sebelumnya.',
        'new_backup_codes_title' => 'Kode Cadangan Baru Anda',
        'new_backup_codes_description' => 'Kode cadangan baru Anda siap. Simpan di tempat yang aman.',
        'regenerate' => 'Buat Kode Baru',
        'regenerating' => 'Membuat...',
        'backup_codes_regenerated' => 'Kode cadangan berhasil diregenerasi.',
        'regenerate_failed' => 'Gagal meregenerasi kode cadangan. Silakan coba lagi.',

        // Kolom Verifikasi
        'verification_code' => 'Kode Verifikasi',
        'verification_code_placeholder' => 'Masukkan kode atau kode cadangan',
        'verification_code_help' => 'Masukkan kode 6 digit dari aplikasi Anda, atau gunakan kode cadangan (format: XXXX-XXXX)',

        // Pesan Sukses
        'setup_success' => 'Aplikasi autentikator berhasil diatur!',
        'setup_failed' => 'Gagal mengatur aplikasi autentikator.',
    ],

    // Halaman Log Aktivitas
    'activity' => [
        'heading' => 'Log Aktivitas Saya',
        'description' => 'Lihat aktivitas akun terbaru dan peristiwa keamanan.',
        'empty' => 'Tidak ada aktivitas ditemukan.',
        'date' => 'Tanggal & Waktu',
        'action' => 'Aksi',
        'details' => 'Deskripsi',
        'ip_address' => 'Alamat IP',
        'per_page' => 'Tampilkan :count per halaman',
        'showing' => 'Menampilkan :from hingga :to dari :total entri',
        'previous' => 'Sebelumnya',
        'next' => 'Selanjutnya',

        // Filter
        'filters' => 'Filter',
        'filter_action' => 'Tipe Aksi',
        'filter_date_from' => 'Dari Tanggal',
        'filter_date_to' => 'Sampai Tanggal',
        'search' => 'Cari aktivitas...',
        'search_placeholder' => 'Cari berdasarkan deskripsi...',
        'clear_filters' => 'Hapus Filter',
        'apply_filters' => 'Terapkan Filter',

        // Tipe Aksi
        'details_column' => 'Detail',

        // Format waktu
        'just_now' => 'Baru saja',
        'minutes_ago' => ':count menit yang lalu|:count menit yang lalu',
        'hours_ago' => ':count jam yang lalu|:count jam yang lalu',
        'days_ago' => ':count hari yang lalu|:count hari yang lalu',
    ],

    // Umum
    'cancel' => 'Batal',
    'save' => 'Simpan',
    'delete' => 'Hapus',
    'edit' => 'Edit',
    'view' => 'Lihat',
    'back' => 'Kembali',
    'confirm' => 'Konfirmasi',
    'yes' => 'Ya',
    'no' => 'Tidak',
    'loading' => 'Memuat...',
    'no_results' => 'Tidak ada hasil ditemukan.',
];
