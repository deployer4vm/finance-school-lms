<?php

declare(strict_types=1);

return [
    // Umum
    'add' => 'Tambah',
    'edit' => 'Edit',
    'delete' => 'Hapus',
    'save' => 'Simpan',
    'cancel' => 'Batal',
    'search' => 'Cari',
    'filter' => 'Filter',
    'actions' => 'Aksi',
    'status' => 'Status',
    'active' => 'Aktif',
    'inactive' => 'Tidak Aktif',
    'all' => 'Semua',
    'no' => 'No.',
    'advanced_filter' => 'Filter Lanjutan',
    'success' => 'Berhasil',
    'error' => 'Kesalahan',

    // Daftar rute / formulir
    'fallback_routes' => 'Rute Fallback',
    'add_route' => 'Tambah Rute',
    'edit_route' => 'Edit Rute',

    // Kolom
    'slug' => 'Slug',
    'handler' => 'Handler',
    'handler_type' => 'Tipe Handler',
    'module' => 'Modul',
    'params' => 'Parameter Tambahan (JSON)',
    'is_active' => 'Aktif',
    'no_routes' => 'Tidak ada rute fallback yang terdaftar.',

    // Teks bantuan
    'slug_help' => 'Path URL tanpa garis miring di depan, misalnya "tentang-kami" atau "blog/postingan-saya". Gunakan hanya huruf kecil, angka, tanda hubung, garis bawah, dan garis miring.',
    'params_help' => 'Objek JSON opsional untuk parameter tambahan yang akan diinjeksikan sebagai parameter rute. Biarkan kosong jika tidak diperlukan.',
    'params_invalid_json' => 'Kolom params harus berupa objek JSON yang valid.',

    // Placeholder
    'search_placeholder' => 'Cari berdasarkan slug, handler, atau modul…',

    // Pesan
    'route_created' => 'Rute fallback berhasil dibuat.',
    'route_updated' => 'Rute fallback berhasil diperbarui.',
    'route_deleted' => 'Rute fallback berhasil dihapus.',
    'route_not_found' => 'Rute fallback tidak ditemukan.',
    'status_updated' => 'Status rute diperbarui.',
    'toggle_status' => 'Ubah status aktif',

    // Konfirmasi
    'delete_route_title' => 'Hapus Rute Fallback',
    'delete_route_message' => 'Apakah Anda yakin ingin menghapus rute fallback untuk ":slug"? Tindakan ini tidak dapat dibatalkan.',
    'yes_delete' => 'Ya, Hapus',
    'invalid_delete_token' => 'Token hapus tidak valid.',
];
