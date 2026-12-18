<?php

declare(strict_types=1);

return [
    'badge' => 'Diundang',
    'resend' => 'Kirim ulang undangan',
    'pending_title' => 'Undangan menunggu',
    'pending_sent' => 'Undangan dikirim lewat email :date.',
    'pending_expires' => 'Tautan berlaku sampai :date.',
    'pending_expired' => 'Tautan kedaluwarsa :date. Kirim ulang undangan agar pengguna mendapat tautan baru.',

    'form' => [
        'invite_by_email' => 'Kirim undangan lewat email agar pengguna memilih kata sandinya sendiri',
        'invite_by_email_help' => 'Tautan hanya bisa dipakai sekali dan kedaluwarsa setelah :hours jam. Hapus centang untuk mengetik kata sandi sekarang.',
    ],

    'messages' => [
        'created_and_sent' => 'Pengguna :name telah dibuat dan undangan dikirim ke :email.',
        'send_failed' => 'Pengguna :name telah dibuat, tetapi email undangan gagal dikirim. Buka pengguna tersebut lalu pilih Kirim ulang undangan.',
        'resent' => 'Undangan baru dikirim ke :email. Tautan lama tidak berlaku lagi.',
        'resend_failed' => 'Email undangan gagal dikirim. Periksa pengaturan email lalu coba lagi.',
    ],

    'notify' => [
        'sent_title' => 'Undangan terkirim',
        'failed_title' => 'Gagal terkirim',
    ],

    'accept' => [
        'title' => 'Atur kata sandi Anda',
        'subtitle' => 'Selamat datang, :name. Pilih kata sandi untuk menyelesaikan pembuatan akun Anda.',
        'email' => 'Email',
        'password' => 'Kata sandi',
        'password_confirmation' => 'Konfirmasi kata sandi',
        'submit' => 'Simpan kata sandi',
        'submitting' => 'Menyimpan...',
        'success' => 'Kata sandi Anda sudah diatur. Silakan masuk.',
        'expired_title' => 'Undangan ini sudah kedaluwarsa',
        'expired_text' => 'Minta administrator mengirim undangan baru.',
        'invalid_title' => 'Tautan undangan ini tidak valid',
        'invalid_text' => 'Tautan mungkin sudah dipakai atau diganti undangan yang lebih baru. Periksa email terbaru Anda, atau masuk jika kata sandi sudah diatur.',
        'back_to_login' => 'Kembali ke halaman masuk',
        'reset_password' => 'Atur ulang kata sandi',
    ],

    'mail' => [
        'subject' => 'Anda diundang ke :app',
        'greeting' => 'Halo :name,',
        'intro' => ':inviter mengundang Anda ke :app.',
        'intro_no_inviter' => 'Anda diundang ke :app.',
        'action' => 'Atur kata sandi',
        'expiry' => 'Tautan ini hanya bisa dipakai sekali dan kedaluwarsa dalam :hours jam.',
        'outro' => 'Jika Anda tidak mengharapkan undangan ini, abaikan email ini.',
    ],
];
