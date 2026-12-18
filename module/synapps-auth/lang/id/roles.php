<?php

declare(strict_types=1);

return [
    'title' => 'Manajemen Peran',
    'create_title' => 'Buat Peran',
    'edit_title' => 'Edit Peran',
    'permissions_title' => 'Izin Peran',

    'list' => [
        'title' => 'Peran',
        'create_button' => 'Buat Peran',
        'search_placeholder' => 'Cari peran...',
        'no_results' => 'Tidak ada peran yang cocok dengan ":search".',
        'no_roles' => 'Tidak ada peran ditemukan. Buat peran pertama Anda untuk memulai.',
    ],

    'table' => [
        'role_name' => 'Nama Peran',
        'slug' => 'Slug',
        'level' => 'Level',
        'users' => 'Pengguna',
        'description' => 'Deskripsi',
        'actions' => 'Aksi',
    ],

    'actions' => [
        'permissions' => 'Izin',
        'edit' => 'Edit',
        'delete' => 'Hapus',
    ],

    'form' => [
        'role_information' => 'Informasi Peran',
        'name' => 'Nama Peran',
        'name_placeholder' => 'Masukkan nama peran (misalnya, Administrator)',
        'slug' => 'Slug',
        'slug_placeholder' => 'slug-peran',
        'slug_help' => 'Hanya huruf kecil, angka, dan tanda hubung. Digunakan dalam kode dan URL.',
        'slug_auto' => 'Otomatis',
        'level' => 'Level',
        'level_help' => 'Level lebih rendah memiliki akses lebih banyak. Level 0 dicadangkan untuk peran dev/superuser. Direkomendasikan: 1-10 untuk peran admin, 11-50 untuk peran pengguna.',
        'based_on' => 'Berdasarkan (Warisi Izin)',
        'based_on_none' => 'Tidak ada (Mulai dari awal)',
        'based_on_help' => 'Opsional: Salin semua izin dari peran yang ada sebagai titik awal.',
        'description' => 'Deskripsi',
        'description_placeholder' => 'Masukkan deskripsi peran (opsional)',
        'access_control' => 'Kontrol Akses',
        'can_access_frontend' => 'Akses Frontend',
        'can_access_frontend_help' => 'Izinkan pengguna dengan peran ini mengakses frontend gamifikasi.',
        'can_access_backend' => 'Akses Backend',
        'can_access_backend_help' => 'Izinkan pengguna dengan peran ini mengakses backend admin (/admin/).',
    ],

    'info' => [
        'hierarchy_title' => 'Hierarki & Izin Peran',
        'hierarchy_1' => 'Setelah membuat peran, Anda dapat menetapkan izin spesifik di halaman izin',
        'hierarchy_2' => 'Jika Anda memilih peran induk, semua izinnya akan disalin ke peran baru ini',
        'hierarchy_3' => 'Nomor level yang lebih rendah memiliki prioritas lebih tinggi dalam hierarki',
        'hierarchy_4' => 'Level 0 dicadangkan untuk peran dev/superuser dengan akses penuh',
        'dev_role_warning_title' => 'Peran Dev/Superuser',
        'dev_role_warning_message' => 'Ini adalah peran dev yang dilindungi. Hanya deskripsi yang dapat diubah. Nama, slug, dan level dikunci demi keamanan.',
        'active_role_title' => 'Peran Aktif',
        'active_role_message' => 'Peran ini saat ini ditetapkan untuk :count pengguna. Perubahan izin akan mempengaruhi semua pengguna dengan peran ini.',
        'role_info' => 'Ditetapkan untuk :count pengguna.',
        'role_info_none' => 'Belum ditetapkan ke pengguna manapun.',
        'dev_access_locked' => 'Peran dev selalu memiliki akses penuh. Tanda ini diberlakukan oleh kode.',
    ],

    'buttons' => [
        'create' => 'Buat Peran',
        'creating' => 'Membuat...',
        'save' => 'Simpan Perubahan',
        'saving' => 'Menyimpan...',
        'save_permissions' => 'Simpan Izin',
        'cancel' => 'Batal',
        'manage_permissions' => 'Kelola Izin',
    ],

    'delete' => [
        'title' => 'Hapus Peran',
        'message' => 'Apakah Anda yakin ingin menghapus peran ":name"?',
        'message_with_users' => 'Apakah Anda yakin ingin menghapus peran ":name"? Peran ini ditetapkan untuk :count pengguna.',
        'confirm' => 'Ya, Hapus',
        'cancel' => 'Batal',
    ],

    'permissions' => [
        'title' => 'Izin Peran: :name',
        'assigned_to' => 'Ditetapkan untuk <strong>:count</strong> pengguna.',
        'not_assigned' => 'Belum ditetapkan ke pengguna manapun.',
        'module_title' => 'Modul :module',
        'feature' => 'Fitur',
        'select_all' => 'Pilih Semua',
        'deselect_all' => 'Batalkan Semua',
        'create' => 'Buat',
        'read' => 'Lihat',
        'update' => 'Ubah',
        'delete' => 'Hapus',
        'no_modules' => 'Tidak ada modul dengan definisi ACL ditemukan. Tambahkan definisi ACL ke modul Anda.',
    ],

    'messages' => [
        'created' => 'Peran ":name" berhasil dibuat.',
        'updated' => 'Peran ":name" berhasil diperbarui.',
        'deleted' => 'Peran ":name" berhasil dihapus.',
        'permissions_updated' => 'Izin untuk peran ":name" berhasil diperbarui.',
        'error' => 'Terjadi kesalahan. Silakan coba lagi.',
        'permission_denied' => 'Anda tidak memiliki izin untuk :action.',
        'no_permission_manage' => 'Anda tidak memiliki izin untuk mengelola peran.',
        'no_permission_create' => 'Anda tidak memiliki izin untuk membuat peran.',
        'no_permission_edit' => 'Anda tidak memiliki izin untuk mengedit peran ini.',
        'no_permission_delete' => 'Anda tidak memiliki izin untuk menghapus peran ini.',
        'no_permission_permissions' => 'Anda tidak memiliki izin untuk mengelola izin peran ini.',
        'invalid_delete_token' => 'Token hapus tidak valid. Silakan muat ulang halaman.',
    ],

    'validation' => [
        'slug_regex' => 'Slug hanya boleh mengandung huruf kecil, angka, dan tanda hubung.',
        'slug_unique' => 'Slug ini sudah digunakan.',
        'level_min' => 'Level minimal 1 (level 0 dicadangkan untuk peran dev).',
        'level_dev' => 'Tidak dapat mengubah level peran dev/superuser.',
        'based_on_self' => 'Peran tidak dapat didasarkan pada dirinya sendiri.',
    ],

    'errors' => [
        'cannot_delete_dev' => 'Peran dev/superuser tidak dapat dihapus.',
        'cannot_delete_has_users' => 'Tidak dapat menghapus peran dengan :count pengguna yang ditetapkan. Tetapkan ulang pengguna terlebih dahulu.',
        'cannot_delete_has_dependents' => 'Tidak dapat menghapus peran yang menjadi dasar :count peran lain.',
        'role_not_found' => 'Peran tidak ditemukan.',
        'user_not_found' => 'Pengguna tidak ditemukan.',
    ],
];
