<?php

declare(strict_types=1);

return [
    // Page
    'page_title' => 'Verification Required',
    'heading' => 'Identity Verification Required',
    'description' => 'This page requires additional verification to access.',
    'description_action' => 'This action requires additional verification.',

    // Verification required (for AJAX/Livewire responses)
    'verification_required' => 'OTP verification is required to access this resource.',

    // Method labels
    'method_totp' => 'Authenticator App',
    'method_email' => 'Email Verification Code',

    // TOTP
    'totp_instruction' => 'Enter the 6-digit code from your authenticator app.',

    // Email OTP
    'email_instruction' => 'Click "Send Code" to receive a verification code at your email address.',
    'send_otp' => 'Send Code',
    'sending_otp' => 'Sending...',
    'otp_sent' => 'A verification code has been sent to your email.',
    'otp_help' => 'Enter the 6-digit code sent to your email.',
    'resend_otp' => 'Resend Code',

    // Form
    'code_label' => 'Verification Code',
    'code_placeholder' => 'Enter 6-digit code',
    'verify' => 'Verify',
    'verifying' => 'Verifying...',
    'cancel' => 'Cancel',
    'go_back' => 'Go Back',

    // Messages
    'invalid_code' => 'Invalid verification code. Please try again.',
    'expired_code' => 'Verification code has expired. Please request a new one.',
    'send_failed' => 'Failed to send verification code. Please try again.',
    'token_invalid' => 'Verification token is invalid or has expired.',
    'verified' => 'Verification successful.',

    // Backup codes
    'use_backup_code' => 'Use a backup code',
    'use_app_code' => 'Use authenticator app',
    'backup_code_placeholder' => 'Enter backup code (XXXX-XXXX)',
];
