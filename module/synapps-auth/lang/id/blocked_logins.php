<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Blocked Logins Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used for the blocked logins management
    | feature in the Synapse Authentication module.
    |
    */

    'title' => 'Manajemen Login Terblokir',
    'subtitle' => 'Kelola pengguna yang diblokir sementara dan percobaan login yang gagal',

    // Info Banner
    'info' => [
        'title' => 'Tentang Login Terblokir',
        'description' => 'Pengguna diblokir secara otomatis setelah melebihi jumlah maksimum percobaan login yang gagal. Anda dapat membuka blokir pengguna secara manual atau mereset penghitung percobaan gagal mereka.',
    ],

    // Search and Filters
    'search_placeholder' => 'Cari berdasarkan nama atau email...',
    'advanced_filter' => 'Filter Lanjutan',
    'filter_status' => 'Filter berdasarkan Status',
    'clear_filters' => 'Hapus Semua Filter',

    // Filter Options
    'filters' => [
        'all' => 'Semua Pengguna Bermasalah',
        'currently_blocked' => 'Sedang Diblokir',
        'failed_attempts' => 'Ada Percobaan Gagal',
    ],

    // Table Headers
    'table' => [
        'name' => 'Nama',
        'email' => 'Email',
        'status' => 'Status',
        'failed_attempts' => 'Percobaan Gagal',
        'blocked_until' => 'Diblokir Hingga',
        'last_failed_login' => 'Login Gagal Terakhir',
        'actions' => 'Aksi',
    ],

    // Status Badges
    'status' => [
        'blocked' => 'Diblokir',
        'failed_attempts' => 'Percobaan Gagal',
        'normal' => 'Normal',
    ],

    // Actions
    'actions' => [
        'unblock' => 'Buka Blokir',
        'reset_attempts' => 'Reset Percobaan',
    ],

    // Empty State
    'no_blocked_users' => 'Tidak Ada Pengguna Terblokir atau Login Gagal',
    'no_blocked_users_description' => 'Semua pengguna dalam kondisi baik. Tidak ada akun yang diblokir atau percobaan login yang gagal.',

    // Blocked IP Addresses
    'ips' => [
        'title' => 'Alamat IP Diblokir',
        'subtitle' => 'Alamat IP yang diblokir sementara setelah terlalu banyak login gagal dari akun mana pun',
        'ip_address' => 'Alamat IP',
    ],
    'no_blocked_ips' => 'Tidak ada alamat IP yang sedang diblokir.',

    // Messages
    'messages' => [
        'dev_only' => 'Akses ditolak. Fitur ini hanya tersedia untuk pengembang.',
        'user_not_found' => 'Pengguna tidak ditemukan.',
        'not_blocked' => 'Pengguna ini sedang tidak diblokir.',
        'no_failed_attempts' => 'Pengguna ini tidak memiliki percobaan login yang gagal.',
        'user_unblocked' => 'Pengguna :name telah berhasil dibuka blokirnya.',
        'attempts_reset' => 'Percobaan login gagal untuk :name telah berhasil direset.',
        'ip_unblocked' => 'IP :ip berhasil dibuka blokirnya.',
        'ip_not_blocked' => 'Alamat IP ini tidak sedang diblokir.',
    ],
];
