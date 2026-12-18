<?php

declare(strict_types=1);

return [
    'title' => 'Pengguna API',
    'create_api_user' => 'Buat Pengguna API',
    'edit_api_user' => 'Edit Pengguna API',

    // Halaman daftar
    'search_placeholder' => 'Cari pengguna API berdasarkan nama atau email...',
    'no_api_users' => 'Belum ada pengguna API.',
    'no_api_users_found' => 'Tidak ada pengguna API yang cocok dengan kriteria Anda.',

    // Kolom tabel
    'name' => 'Nama',
    'email' => 'Email',
    'roles' => 'Peran',
    'status_column' => 'Status',
    'tokens' => 'Token',
    'created_at' => 'Dibuat Pada',
    'actions' => 'Aksi',

    // Opsi filter
    'filters' => [
        'all' => 'Semua',
        'active' => 'Aktif',
        'inactive' => 'Tidak Aktif',
    ],

    // Status
    'status' => [
        'active' => 'Aktif',
        'inactive' => 'Tidak Aktif',
    ],

    // Formulir
    'form' => [
        'user_information' => 'Informasi Pengguna API',
        'name' => 'Nama',
        'name_placeholder' => 'Masukkan nama pengguna API (misalnya, Payment Gateway)',
        'email' => 'Email',
        'email_placeholder' => 'Masukkan email kontak untuk pengguna API ini',
        'username' => 'Nama Pengguna',
        'username_placeholder' => 'Masukkan nama pengguna (opsional)',
        'status' => 'Status',
        'status_help' => 'Pengguna API yang tidak aktif tidak dapat melakukan autentikasi melalui token mereka.',
        'roles' => 'Peran',
        'roles_help' => 'Tetapkan peran untuk mengontrol akses pengguna API ini.',
        'roles_and_settings' => 'Peran & Pengaturan',
        'token_name' => 'Nama Token',
        'token_name_placeholder' => 'Masukkan nama deskriptif untuk token (misalnya, production-v1)',
        'token_name_help' => 'Nama deskriptif untuk mengidentifikasi token ini.',
        'allowed_ips' => 'IP yang Diizinkan',
        'allowed_ips_placeholder' => 'Masukkan alamat IP (satu per baris)...',
        'allowed_ips_help' => 'Batasi token ke IP tertentu. Biarkan kosong untuk mengizinkan semua. Mendukung CIDR (misalnya, 10.0.0.0/24).',
    ],

    // Manajemen token
    'token' => [
        'section_title' => 'Token API',
        'generate_new' => 'Buat Token Baru',
        'name' => 'Nama Token',
        'created_at' => 'Dibuat',
        'last_used' => 'Terakhir Digunakan',
        'never_used' => 'Belum Pernah',
        'revoke' => 'Cabut',
        'no_tokens' => 'Belum ada token yang dibuat.',
        'revoke_title' => 'Cabut Token',
        'revoke_message' => 'Apakah Anda yakin ingin mencabut token ":name"? Aplikasi yang menggunakan token ini tidak akan dapat melakukan autentikasi lagi.',
        'revoke_confirm' => 'Cabut Token',
        'revoked' => 'Token berhasil dicabut.',
        'generated' => 'Token baru berhasil dibuat.',
        'allowed_ips' => 'IP yang Diizinkan',
        'all_ips' => 'Semua IP',
        'ips_updated' => 'Daftar putih IP token diperbarui.',
    ],

    // Manajemen signing secret
    'signing_secret' => [
        'column_label' => 'Signing Secret',
        'generate' => 'Buat',
        'rotate' => 'Ganti',
        'clear' => 'Hapus',
        'configured' => 'Sudah diatur',
        'not_configured' => 'Belum diatur',
        'generated_title' => 'Signing Secret Dibuat',
        'generated_warning' => 'Signing secret hanya ditampilkan kali ini. Salin sekarang dan simpan dengan aman — secret tidak dapat dipulihkan nanti.',
        'copy' => 'Salin Secret',
        'dismiss' => 'Saya sudah menyalin secret',
        'confirm_rotate_title' => 'Ganti Signing Secret',
        'confirm_rotate_message' => 'Mengganti akan langsung membatalkan signing secret saat ini. Klien yang masih memakai secret lama akan gagal verifikasi tanda tangan sampai beralih ke secret baru. Lanjutkan?',
        'confirm_clear_title' => 'Hapus Signing Secret',
        'confirm_clear_message' => 'Menghapus akan melepas signing secret dari token ini. Setiap request bertanda tangan yang memakai token ini akan ditolak dengan galat "signing_not_configured" sampai secret baru dibuat. Lanjutkan?',
        'secret_generated' => 'Signing secret berhasil dibuat.',
        'secret_rotated' => 'Signing secret berhasil diganti.',
        'secret_cleared' => 'Signing secret berhasil dihapus.',
    ],

    // Manajemen client token
    'client_token' => [
        'section_title' => 'Client Token (Kredensial Login)',
        'section_help' => 'Client token wajib disertakan sebagai header X-App-Token pada setiap permintaan POST /api/v1/login. Token ini mewarisi pembatasan IP dari token API milik Pengguna API ini. Simpan dengan aman — token hanya ditampilkan sekali.',
        'name' => 'Nama Token',
        'name_placeholder' => 'Masukkan nama untuk kredensial login ini (misalnya, hrms-prod)',
        'generate_new' => 'Buat Kredensial Login',
        'created_at' => 'Dibuat',
        'last_used' => 'Terakhir Digunakan',
        'no_tokens' => 'Belum ada client token yang dibuat.',
        'revoke' => 'Cabut',
        'revoke_title' => 'Cabut Client Token',
        'revoke_message' => 'Apakah Anda yakin ingin mencabut client token ":name"? Aplikasi yang menggunakannya tidak akan dapat memulai proses login lagi.',
        'revoke_confirm' => 'Cabut',
        'revoked' => 'Client token berhasil dicabut.',
        'generated' => 'Client token baru berhasil dibuat.',
    ],

    // Modal tampilan token
    'token_modal' => [
        'title' => 'Token API Dibuat',
        'subtitle' => 'Pastikan untuk menyalin token Anda sekarang. Anda tidak akan dapat melihatnya lagi!',
        'copy' => 'Salin Token',
        'copied' => 'Disalin!',
        'warning' => 'Token ini tidak akan kedaluwarsa. Simpan dengan aman dan jangan pernah bagikan di repositori publik.',
        'close' => 'Saya sudah menyalin tokennya',
    ],

    // Tombol
    'buttons' => [
        'save' => 'Simpan',
        'saving' => 'Menyimpan...',
        'cancel' => 'Batal',
        'create' => 'Buat Pengguna API',
    ],

    // Pesan
    'messages' => [
        'no_permission' => 'Anda tidak memiliki izin untuk mengelola pengguna API.',
        'no_permission_create' => 'Anda tidak memiliki izin untuk membuat pengguna API.',
        'no_permission_update' => 'Anda tidak memiliki izin untuk memperbarui pengguna API.',
        'api_user_created' => 'Pengguna API ":name" berhasil dibuat.',
        'api_user_updated' => 'Pengguna API ":name" berhasil diperbarui.',
        'api_user_deleted' => 'Pengguna API berhasil dihapus.',
        'delete_failed' => 'Gagal menghapus pengguna API.',
        'save_failed' => 'Gagal menyimpan pengguna API',
        'ip_not_allowed' => 'IP permintaan tidak ada dalam daftar putih token.',
        'client_token_required' => 'Header X-App-Token yang valid diperlukan untuk melakukan autentikasi.',
        'invalid_client_token' => 'Client token yang diberikan tidak valid.',
        'user_not_found' => 'Pengguna API tidak ditemukan.',
        'cannot_modify_user' => 'Anda tidak memiliki izin untuk mengubah pengguna API ini.',
        'status_toggled' => 'Status pengguna API berhasil diperbarui.',
        'toggle_failed' => 'Gagal mengubah status pengguna API.',
    ],

    // Konfirmasi hapus
    'delete_title' => 'Hapus Pengguna API',
    'delete_message' => 'Apakah Anda yakin ingin menghapus ":name"? Semua token yang terkait akan dicabut.',
    'confirm_delete' => 'Hapus',
    'cancel' => 'Batal',
    'edit' => 'Edit',
    'delete' => 'Hapus',
    'no_roles' => 'Tidak ada peran',

    // Validasi
    'validation' => [
        'name_required' => 'Nama pengguna API wajib diisi.',
        'email_required' => 'Alamat email wajib diisi.',
        'email_invalid' => 'Silakan masukkan alamat email yang valid.',
        'email_unique' => 'Alamat email ini sudah digunakan.',
        'roles_required' => 'Minimal satu peran harus ditetapkan.',
        'roles_min' => 'Minimal satu peran harus ditetapkan.',
        'roles_invalid_level' => 'Anda tidak dapat menetapkan peran dengan hak lebih tinggi dari milik Anda.',
        'token_name_required' => 'Nama token wajib diisi.',
        'invalid_ip' => '":ip" bukan alamat IP atau rentang CIDR yang valid.',
    ],

    // Info
    'info' => [
        'api_user_description' => 'Pengguna API adalah akun layanan untuk autentikasi host-ke-host. Mereka menggunakan token bearer permanen yang tidak pernah kedaluwarsa.',
    ],
];
