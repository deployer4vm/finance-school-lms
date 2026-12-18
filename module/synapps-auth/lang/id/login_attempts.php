<?php

declare(strict_types=1);

return [
    'title' => 'Percobaan Login Gagal',

    'filters' => [
        'title' => 'Filter',
        'search' => 'Cari',
        'search_placeholder' => 'Cari berdasarkan email, alamat IP...',
        'user' => 'Pengguna',
        'all_users' => 'Semua Pengguna',
        'search_user' => 'Cari Pengguna',
        'reason' => 'Alasan',
        'all_reasons' => 'Semua Alasan',
        'date_from' => 'Tanggal Dari',
        'date_to' => 'Tanggal Sampai',
        'select_date' => 'Pilih tanggal...',
        'clear' => 'Hapus Filter',
    ],

    'table' => [
        'user' => 'Pengguna',
        'email' => 'Email',
        'ip_address' => 'Alamat IP',
        'user_agent' => 'User Agent',
        'reason' => 'Alasan',
        'attempted_at' => 'Waktu Percobaan',
    ],

    'reasons' => [
        'user_not_found' => 'Tidak ada akun dengan email/username ini',
        'invalid_password' => 'Kata sandi salah',
        'account_banned' => 'Akun diblokir permanen',
        'account_blocked' => 'Akun diblokir sementara',
        'account_inactive' => 'Akun tidak aktif',
        'invalid_2fa_code' => 'Kode dua faktor tidak valid',
        'account_blocked_after_max_attempts' => 'Diblokir setelah terlalu banyak percobaan gagal',
        'password_change_required' => 'Wajib ganti kata sandi',
        'ip_blocked' => 'Alamat IP diblokir sementara',
        'invalid_passkey' => 'Masuk dengan passkey gagal',
    ],

    'no_results' => 'Tidak ada percobaan login gagal yang cocok dengan filter Anda.',
    'no_attempts' => 'Tidak ada percobaan login gagal ditemukan.',
    'showing_results' => 'Menampilkan :count hasil',
    'per_page' => 'Per Halaman',

    'messages' => [
        'no_permission' => 'Anda tidak memiliki izin untuk melihat percobaan login gagal.',
    ],
];
