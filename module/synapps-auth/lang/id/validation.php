<?php

declare(strict_types=1);

return [
    'recaptcha_failed' => 'Verifikasi reCAPTCHA gagal. Silakan coba lagi.',

    'username' => [
        'invalid' => ':attribute harus berupa string yang valid.',
        'min_length' => ':attribute harus minimal :min karakter.',
        'max_length' => ':attribute tidak boleh melebihi :max karakter.',
        'pattern' => ':attribute hanya boleh mengandung huruf, angka, garis bawah, dan tanda hubung.',
    ],

    'password' => [
        'contains_field' => ':attribute tidak boleh mengandung nama, email, atau username Anda.',
        'contains_common_word' => ':attribute terlalu umum. Silakan pilih kata sandi yang lebih kuat.',
    ],
];
