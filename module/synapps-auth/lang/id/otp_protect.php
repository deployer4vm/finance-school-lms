<?php

declare(strict_types=1);

return [
    // Page
    'page_title' => 'Verifikasi Diperlukan',
    'heading' => 'Verifikasi Identitas Diperlukan',
    'description' => 'Halaman ini memerlukan verifikasi tambahan untuk diakses.',
    'description_action' => 'Tindakan ini memerlukan verifikasi tambahan.',

    // Verification required (for AJAX/Livewire responses)
    'verification_required' => 'Verifikasi OTP diperlukan untuk mengakses sumber daya ini.',

    // Method labels
    'method_totp' => 'Aplikasi Autentikator',
    'method_email' => 'Kode Verifikasi Email',

    // TOTP
    'totp_instruction' => 'Masukkan kode 6 digit dari aplikasi autentikator Anda.',

    // Email OTP
    'email_instruction' => 'Klik "Kirim Kode" untuk menerima kode verifikasi di alamat email Anda.',
    'send_otp' => 'Kirim Kode',
    'sending_otp' => 'Mengirim...',
    'otp_sent' => 'Kode verifikasi telah dikirim ke email Anda.',
    'otp_help' => 'Masukkan kode 6 digit yang dikirim ke email Anda.',
    'resend_otp' => 'Kirim Ulang Kode',

    // Form
    'code_label' => 'Kode Verifikasi',
    'code_placeholder' => 'Masukkan kode 6 digit',
    'verify' => 'Verifikasi',
    'verifying' => 'Memverifikasi...',
    'cancel' => 'Batal',
    'go_back' => 'Kembali',

    // Messages
    'invalid_code' => 'Kode verifikasi tidak valid. Silakan coba lagi.',
    'expired_code' => 'Kode verifikasi telah kedaluwarsa. Silakan minta yang baru.',
    'send_failed' => 'Gagal mengirim kode verifikasi. Silakan coba lagi.',
    'token_invalid' => 'Token verifikasi tidak valid atau sudah kedaluwarsa.',
    'verified' => 'Verifikasi berhasil.',

    // Backup codes
    'use_backup_code' => 'Gunakan kode cadangan',
    'use_app_code' => 'Gunakan aplikasi autentikator',
    'backup_code_placeholder' => 'Masukkan kode cadangan (XXXX-XXXX)',
];
