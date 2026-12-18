<?php

declare(strict_types=1);

return [
    'title' => 'Konfigurasi reCAPTCHA',

    'tabs' => [
        'security' => 'Keamanan',
        'general' => 'Umum',
    ],

    'fields' => [
        'enabled' => 'Aktifkan reCAPTCHA',
        'enabled_help' => 'Lindungi formulir Anda dengan Google reCAPTCHA.',

        'version' => 'Versi reCAPTCHA',
        'version_help' => 'v2 menampilkan kotak centang, v3 tidak terlihat dan menggunakan deteksi berbasis skor.',

        'site_key' => 'Kunci Situs',
        'site_key_help' => 'Kunci publik untuk frontend (dapatkan dari konsol admin Google reCAPTCHA).',

        'secret_key' => 'Kunci Rahasia',
        'secret_key_placeholder' => 'Biarkan kosong untuk mempertahankan kunci saat ini',
        'secret_key_help' => 'Kunci privat untuk verifikasi server (disimpan terenkripsi).',

        'v3_threshold' => 'Ambang Batas Skor (v3)',
        'v3_threshold_help' => 'Skor minimum yang diperlukan (0.0 = bot, 1.0 = manusia). Direkomendasikan: 0.5',

        'pages' => 'Aktifkan di Halaman',
        'pages_help' => 'Pilih halaman mana yang harus menggunakan reCAPTCHA.',
    ],

    'pages' => [
        'login' => 'Halaman Login',
        'register' => 'Halaman Pendaftaran',
    ],

    'actions' => [
        'save' => 'Simpan Pengaturan',
        'saving' => 'Menyimpan...',
    ],

    'messages' => [
        'saved_title' => 'Berhasil',
        'saved' => 'Pengaturan reCAPTCHA berhasil disimpan.',
        'error_title' => 'Kesalahan',
        'save_failed' => 'Gagal menyimpan pengaturan. Silakan coba lagi.',
        'no_permission' => 'Anda tidak memiliki izin untuk mengelola pengaturan reCAPTCHA.',
    ],
];
