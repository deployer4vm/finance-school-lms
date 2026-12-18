<?php

declare(strict_types=1);

return [
    'default_name' => 'Passkey :number',
    'added_on' => 'Ditambahkan :date',
    'last_used' => 'terakhir dipakai :date',
    'never_used' => 'belum pernah dipakai',
    'invalid_delete_token' => 'Token hapus tidak valid.',
    'error_title' => 'Gagal',
    'success_title' => 'Selesai',

    'login' => [
        'divider' => 'atau',
        'button' => 'Masuk dengan passkey',
        'failed' => 'Masuk dengan passkey gagal. Coba lagi atau gunakan kata sandi.',
        'throttled' => 'Terlalu banyak percobaan passkey. Tunggu satu menit, lalu coba lagi.',
    ],

    'profile' => [
        'heading' => 'Passkey',
        'description' => 'Masuk dengan sidik jari, wajah, atau PIN perangkat, bukan kata sandi.',
        'unsupported' => 'Browser ini tidak mendukung passkey.',
        'empty_title' => 'Belum ada passkey',
        'empty_text' => 'Tambahkan satu agar bisa masuk tanpa mengetik kata sandi.',
        'add' => 'Tambah passkey',
        'added' => 'Passkey ditambahkan.',
        'add_failed' => 'Passkey tidak dapat ditambahkan. Coba lagi.',
        'duplicate_device' => 'Perangkat ini sudah punya passkey untuk akun Anda.',
        'rename' => 'Ganti nama',
        'rename_title' => 'Ganti nama passkey',
        'name' => 'Nama',
        'save' => 'Simpan nama',
        'renamed' => 'Nama passkey diganti.',
        'remove' => 'Hapus',
        'remove_title' => 'Hapus passkey',
        'remove_message' => 'Anda tidak bisa lagi masuk dengan ":name".',
        'removed' => 'Passkey dihapus.',
    ],

    'admin' => [
        'heading' => 'Passkey',
        'description' => 'Hapus passkey jika perangkat pengguna hilang atau dicuri. Pengguna tetap bisa masuk dengan kata sandi.',
        'empty' => 'Pengguna ini belum punya passkey.',
        'remove' => 'Hapus',
        'remove_title' => 'Hapus passkey',
        'remove_message' => '":name" tidak lagi bisa dipakai pengguna ini untuk masuk.',
        'remove_all' => 'Hapus semua passkey',
        'remove_all_title' => 'Hapus semua passkey',
        'remove_all_message' => 'Tidak ada passkey pengguna ini yang bisa dipakai untuk masuk lagi.',
        'removed' => 'Passkey dihapus.',
        'all_removed' => 'Semua passkey dihapus.',
    ],

    'mail' => [
        'greeting' => 'Halo :name,',
        'details' => 'Waktu: :time · Alamat IP: :ip · Browser: :browser',
        'action' => 'Tinjau passkey Anda',
        'added' => [
            'subject' => 'Passkey ditambahkan ke akun :app Anda',
            'intro' => 'Passkey ":name" ditambahkan ke akun Anda.',
            'warning' => 'Jika ini bukan Anda, hapus passkey tersebut dan ganti kata sandi Anda.',
        ],
        'removed' => [
            'subject' => 'Passkey dihapus dari akun :app Anda',
            'intro_by_you' => 'Anda menghapus: :names.',
            'intro_by_admin' => 'Administrator menghapus: :names.',
            'outro' => 'Anda tetap bisa masuk dengan kata sandi.',
        ],
    ],
];
