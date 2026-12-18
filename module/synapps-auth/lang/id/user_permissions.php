<?php

declare(strict_types=1);

return [
    'title' => 'Izin Langsung: :name',

    'permissions' => [
        'assigned_note' => 'Izin ini berlaku langsung untuk :name, selain dari peran yang ditetapkan.',
        'module_title' => 'Modul :module',
        'feature' => 'Fitur',
        'mode' => 'Mode',
        'expires' => 'Kedaluwarsa',
        'allow' => 'Izinkan',
        'deny' => 'Tolak',
        'create' => 'Buat',
        'read' => 'Lihat',
        'update' => 'Ubah',
        'delete' => 'Hapus',
        'no_modules' => 'Tidak ada modul dengan definisi ACL ditemukan. Silakan tambahkan definisi ACL ke modul Anda.',
    ],

    'buttons' => [
        'save' => 'Simpan Izin',
        'saving' => 'Menyimpan...',
        'cancel' => 'Batal',
        'manage_permissions' => 'Izin Langsung',
    ],

    'messages' => [
        'updated' => 'Izin langsung untuk ":name" berhasil diperbarui.',
        'no_permission' => 'Anda tidak memiliki izin untuk mengelola izin langsung pengguna ini.',
    ],
];
