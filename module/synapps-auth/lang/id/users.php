<?php

declare(strict_types=1);

return [
    'title' => 'Manajemen Pengguna',
    'create_user' => 'Buat Pengguna',
    'edit_user' => 'Edit Pengguna',

    // Halaman daftar
    'search_placeholder' => 'Cari pengguna berdasarkan nama, email, atau nama pengguna...',
    'advanced_filter' => 'Filter Lanjutan',
    'filter_role' => 'Filter berdasarkan Peran',
    'filter_status' => 'Filter berdasarkan Status',
    'filter_email_verified' => 'Filter berdasarkan Verifikasi Email',
    'filter_blocked' => 'Filter berdasarkan Status Blokir',
    'filter_2fa' => 'Filter berdasarkan Autentikasi Dua Faktor',
    'clear_filters' => 'Hapus Semua Filter',

    // Kolom tabel
    'name' => 'Nama',
    'email' => 'Email',
    'username' => 'Nama Pengguna',
    'roles' => 'Peran',
    'status_column' => 'Status',
    'email_verified' => 'Email Diverifikasi',
    'two_factor' => '2FA',
    'blocked_until' => 'Diblokir Hingga',
    'created_at' => 'Dibuat Pada',
    'actions' => 'Aksi',

    // Opsi filter
    'filters' => [
        'all' => 'Semua',
        'active' => 'Aktif',
        'inactive' => 'Tidak Aktif',
        'banned' => 'Dibanned',
        'verified' => 'Diverifikasi',
        'unverified' => 'Belum Diverifikasi',
        'blocked' => 'Sedang Diblokir',
        'not_blocked' => 'Tidak Diblokir',
        '2fa_enabled' => '2FA Aktif',
        '2fa_disabled' => '2FA Nonaktif',
    ],

    // Label status
    'status' => [
        'active' => 'Aktif',
        'inactive' => 'Tidak Aktif',
        'banned' => 'Dibanned',
    ],

    // Data tabel
    'no_roles' => 'Tidak ada peran',
    'verified_at' => 'Diverifikasi pada :date',
    'blocked_until_tooltip' => 'Pengguna diblokir sementara karena percobaan login yang gagal',
    'no_users_found' => 'Tidak ada pengguna yang cocok dengan filter saat ini.',
    'no_users' => 'Tidak ada pengguna ditemukan. Buat pengguna pertama Anda untuk memulai.',
    'no_trashed_users' => 'Tempat sampah kosong. Pengguna yang dihapus akan muncul di sini.',

    // Aksi
    'edit' => 'Edit',
    'ban' => 'Ban Pengguna',
    'unban' => 'Hapus Ban Pengguna',
    'delete' => 'Hapus',
    'restore' => 'Pulihkan',
    'permanent_delete' => 'Hapus Permanen',
    'show_trashed' => 'Tampilkan yang Dihapus',
    'toggle_status' => 'Ubah Aktif/Tidak Aktif',

    // Formulir
    'form' => [
        'user_information' => 'Informasi Pengguna',
        'roles_and_settings' => 'Peran & Pengaturan',
        'name' => 'Nama Lengkap',
        'name_placeholder' => 'Masukkan nama lengkap pengguna',
        'email' => 'Alamat Email',
        'email_placeholder' => 'pengguna@contoh.com',
        'username' => 'Nama Pengguna',
        'username_placeholder' => 'Masukkan nama pengguna',
        'username_help' => ':min-:max karakter, hanya huruf, angka, garis bawah, dan tanda hubung.',
        'password' => 'Kata Sandi',
        'password_optional' => '(biarkan kosong untuk mempertahankan kata sandi saat ini)',
        'password_placeholder' => 'Masukkan kata sandi yang kuat',
        'password_help' => 'Minimal 8 karakter dengan huruf kapital, huruf kecil, angka, dan simbol.',
        'password_confirmation' => 'Konfirmasi Kata Sandi',
        'password_confirmation_placeholder' => 'Masukkan ulang kata sandi',
        'roles' => 'Peran',
        'roles_placeholder' => 'Pilih satu atau lebih peran',
        'roles_help' => 'Tetapkan satu atau lebih peran untuk menentukan izin pengguna.',
        'status' => 'Status Akun',
        'status_help' => 'Pengguna aktif dapat masuk, pengguna tidak aktif tidak bisa. Pengguna yang dibanned diblokir secara permanen.',
        'email_verified' => 'Email Diverifikasi',
        'email_verified_help' => 'Centang untuk menandai email sebagai terverifikasi tanpa memerlukan pengguna untuk memverifikasi.',
        'two_factor_enabled' => 'Aktifkan Autentikasi Dua Faktor',
        'two_factor_help' => 'Wajibkan kode OTP yang dikirim melalui email untuk keamanan tambahan.',
        'password_change_required' => 'Wajib ganti kata sandi saat login berikutnya',
        'password_change_required_help' => 'Pengguna harus membuat kata sandi baru setelah login berikutnya sebelum dapat melanjutkan. Login API ditolak sampai kata sandi diganti.',
        'password_expiry_enabled' => 'Aktifkan kedaluwarsa kata sandi untuk pengguna ini',
        'password_expiry_enabled_help' => 'Pengguna harus membuat kata sandi baru secara berkala, meskipun kedaluwarsa kata sandi dinonaktifkan secara global. Kosongkan jumlah hari untuk memakai pengaturan global (:days hari).',
        'password_expiry_days' => 'Kedaluwarsa setelah (hari)',
    ],

    // Kotak info
    'info' => [
        'dev_user_warning_title' => 'Akun Dev/Superuser',
        'dev_user_warning_message' => 'Ini adalah akun dev yang dilindungi dengan hak superuser. Beberapa kolom dibatasi dari pengeditan demi keamanan.',
        'password_requirements_title' => 'Persyaratan Kata Sandi',
        'password_req_min_length' => 'Minimal 8 karakter',
        'password_req_uppercase' => 'Minimal 1 huruf kapital',
        'password_req_lowercase' => 'Minimal 1 huruf kecil',
        'password_req_number' => 'Minimal 1 angka',
        'password_req_symbol' => 'Minimal 1 simbol (!@#$%^&*)',
    ],

    // Tombol
    'buttons' => [
        'save' => 'Simpan Pengguna',
        'saving' => 'Menyimpan...',
        'cancel' => 'Batal',
    ],

    // Modal ban
    'ban_user_title' => 'Ban Pengguna',
    'ban_user_subtitle' => 'Ini akan memban akun pengguna secara permanen.',
    'ban_reason' => 'Alasan Ban',
    'ban_reason_placeholder' => 'Masukkan alasan memban pengguna ini (opsional)',
    'ban_reason_help' => 'Opsional: Alasan ini akan ditampilkan kepada pengguna saat mereka mencoba masuk.',
    'confirm_ban' => 'Ban Pengguna',
    'cancel' => 'Batal',

    // Konfirmasi hapus
    'delete_user_title' => 'Hapus Pengguna',
    'delete_user_message' => 'Apakah Anda yakin ingin menghapus :name? Pengguna akan dipindahkan ke tempat sampah dan dapat dipulihkan nanti.',
    'confirm_delete' => 'Ya, Hapus Pengguna',

    // Pesan
    'messages' => [
        'user_created' => 'Pengguna :name berhasil dibuat.',
        'user_updated' => 'Pengguna :name berhasil diperbarui.',
        'user_deleted' => 'Pengguna berhasil dihapus.',
        'user_banned' => 'Pengguna berhasil dibanned.',
        'user_unbanned' => 'Ban pengguna berhasil dihapus.',
        'status_toggled' => 'Status pengguna berhasil diperbarui.',
        'save_failed' => 'Gagal menyimpan pengguna',
        'toggle_failed' => 'Gagal mengubah status pengguna.',
        'ban_failed' => 'Gagal memban pengguna.',
        'unban_failed' => 'Gagal menghapus ban pengguna.',
        'delete_failed' => 'Gagal menghapus pengguna.',
        'user_not_found' => 'Pengguna tidak ditemukan.',
        'no_permission' => 'Anda tidak memiliki izin untuk melihat pengguna.',
        'no_permission_create' => 'Anda tidak memiliki izin untuk membuat pengguna.',
        'no_permission_update' => 'Anda tidak memiliki izin untuk memperbarui pengguna.',
        'cannot_modify_user' => 'Anda tidak memiliki izin untuk mengubah pengguna ini.',
        'cannot_modify_dev' => 'Akun dev/superuser tidak dapat diubah dengan cara ini.',
        'cannot_ban_dev' => 'Akun dev/superuser tidak dapat dibanned.',
        'cannot_delete_dev' => 'Akun dev/superuser tidak dapat dihapus.',
        'cannot_delete_self' => 'Anda tidak dapat menghapus akun Anda sendiri.',
        'cannot_toggle_banned' => 'Tidak dapat mengubah status pengguna yang dibanned. Silakan hapus ban terlebih dahulu.',
        'permission_denied' => 'Izin ditolak.',
        'invalid_delete_token' => 'Token hapus tidak valid. Silakan muat ulang halaman.',
        'user_restored' => 'Pengguna berhasil dipulihkan.',
        'restore_failed' => 'Gagal memulihkan pengguna.',
        'user_permanently_deleted' => 'Pengguna berhasil dihapus permanen.',
        'permanent_delete_failed' => 'Gagal menghapus pengguna secara permanen.',
        'permanent_delete_blocked' => 'Pengguna ini tidak dapat dihapus permanen — data masih ada di: :tables.',
    ],

    // Validasi
    'validation' => [
        'name_required' => 'Nama wajib diisi.',
        'email_required' => 'Alamat email wajib diisi.',
        'email_invalid' => 'Silakan masukkan alamat email yang valid.',
        'email_unique' => 'Alamat email ini sudah digunakan.',
        'username_required' => 'Nama pengguna wajib diisi.',
        'username_unique' => 'Nama pengguna ini sudah diambil.',
        'password_required' => 'Kata sandi wajib diisi.',
        'password_confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        'roles_required' => 'Minimal satu peran harus ditetapkan.',
        'roles_min' => 'Minimal satu peran harus ditetapkan.',
        'roles_invalid_level' => 'Anda tidak dapat menetapkan peran dengan hak lebih tinggi dari milik Anda.',
    ],
];
