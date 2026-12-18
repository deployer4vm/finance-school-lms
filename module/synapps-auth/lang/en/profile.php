<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Profile Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used in the profile management pages.
    |
    */

    // Page Titles
    'title' => 'My Profile',
    'edit_profile' => 'Edit Profile',
    'security' => 'Security',
    'activity_log' => 'Activity Log',
    'dashboard' => 'Dashboard',

    // Navigation
    'nav' => [
        'profile' => 'Profile',
        'security' => 'Security',
        'activity' => 'Activity Log',
    ],

    // Edit Profile Page
    'profile' => [
        'heading' => 'Profile Information',
        'description' => 'Update your account\'s profile information including your name, email address, and avatar.',
        'name' => 'Name',
        'name_placeholder' => 'Enter your full name',
        'email' => 'Email Address',
        'email_placeholder' => 'Enter your email address',
        'username' => 'Username',
        'username_placeholder' => 'Enter your username',
        'username_help' => ':min-:max characters, letters, numbers, underscores, and dashes only.',
        'avatar' => 'Profile Avatar',
        'avatar_help' => 'Maximum size: 1500x1500px. Images will be automatically resized to 512x512px and cropped from center if not square. Accepted formats: JPG, PNG, WebP',
        'avatar_warning' => 'Note: Uploaded images will be automatically resized to 512x512px. Non-square images will be cropped from the center.',
        'current_avatar' => 'Current Avatar',
        'remove_avatar' => 'Remove Avatar',
        'save' => 'Save Changes',
        'saving' => 'Saving...',

        // Success/Error Messages
        'updated' => 'Profile updated successfully!',
        'update_failed' => 'Failed to update profile. Please try again.',
        'avatar_updated' => 'Avatar updated successfully!',
        'avatar_removed' => 'Avatar removed successfully!',
        'avatar_invalid' => 'Invalid avatar file. Please use JPG, PNG, or WebP format.',
        'avatar_too_large' => 'Avatar file is too large. Maximum size is 5MB.',
        'avatar_dimensions' => 'Avatar dimensions exceed maximum of 512x512px.',

        // Validation Errors
        'name_required' => 'Name is required',
        'name_min' => 'Name must be at least 2 characters',
        'name_max' => 'Name must not exceed 255 characters',
        'email_required' => 'Email is required',
        'email_invalid' => 'Please provide a valid email address',
        'email_taken' => 'This email address is already in use',
        'username_required' => 'Username is required',
        'username_taken' => 'This username is already taken',
        'avatar_file' => 'Avatar must be a file',
        'avatar_image' => 'Avatar must be an image',
        'avatar_mimes' => 'Avatar must be a JPG, PNG, or WebP image',
        'avatar_max' => 'Avatar must not exceed 5MB',
    ],

    // Email Change
    'email_change' => [
        'confirm_title' => 'Confirm Email Change',
        'confirm_message' => 'You are about to change your email address from <strong>:old_email</strong> to <strong>:new_email</strong>.<br><br>A verification email will be sent to the new address. You will be logged out after confirming this change.',
        'confirm_button' => 'Yes, Change Email',
        'cancel_button' => 'Cancel',
        'pending_notice' => 'Email change pending. Please check <strong>:email</strong> to verify your new email address.',
        'cancel_pending' => 'Cancel Email Change',
        'verification_sent' => 'Verification email sent to :email. Please check your inbox.',
        'verification_failed' => 'Email change verification failed or expired.',
        'verified' => 'Email address changed successfully! Please log in with your new email.',
        'cancelled' => 'Email change request cancelled.',
        'invalid_token' => 'Invalid or expired verification token.',
        'expired' => 'Email change verification link has expired.',

        // Email notification
        'verify_subject' => 'Verify Your New Email Address',
        'verify_greeting' => 'Hello :name',
        'verify_line1' => 'You recently requested to change your email address to :email.',
        'verify_line2' => 'Click the button below to verify and activate your new email address:',
        'verify_action' => 'Verify Email Address',
        'verify_line3' => 'This verification link will expire in :hours hours.',
        'verify_line4' => 'If you did not request this change, please ignore this email and your original email address will remain active.',
    ],

    // Security Page
    'security_page' => [
        'heading' => 'Security Settings',
        'description' => 'Manage your password and two-factor authentication settings.',
    ],

    // Password Change
    'password' => [
        'heading' => 'Change Password',
        'description' => 'Update your password to keep your account secure. An OTP will be sent to your email for verification.',
        'new_password' => 'New Password',
        'new_password_placeholder' => 'Enter new password',
        'confirm_password' => 'Confirm New Password',
        'confirm_password_placeholder' => 'Re-enter new password',
        'otp' => 'One-Time Password (OTP)',
        'otp_placeholder' => 'Enter 6-digit OTP',
        'otp_help' => 'Check your email for the 6-digit verification code',
        'send_otp' => 'Send OTP to Email',
        'sending_otp' => 'Sending...',
        'otp_sent' => 'OTP sent to your email. Please check your inbox.',
        'otp_failed' => 'Failed to send OTP. Please try again.',
        'update' => 'Update Password',
        'updating' => 'Updating...',
        'updated' => 'Password updated successfully!',
        'update_failed' => 'Failed to update password. Please check your OTP and try again.',
        'invalid_otp' => 'Invalid or expired OTP code.',

        // Validation Errors
        'new_password_required' => 'New password is required',
        'new_password_min' => 'Password must be at least 8 characters',
        'new_password_confirmed' => 'Password confirmation does not match',
        'new_password_strength' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character',
        'otp_required' => 'OTP is required',
        'otp_digits' => 'OTP must be 6 digits',
    ],

    // Two-Factor Authentication
    '2fa' => [
        'heading' => 'Two-Factor Authentication (2FA)',
        'description' => 'Add an extra layer of security to your account by enabling two-factor authentication via email.',
        'status' => 'Status',
        'enabled' => 'Enabled',
        'disabled' => 'Disabled',
        'required' => 'Required (Dev User)',
        'enable' => 'Enable 2FA',
        'disable' => 'Disable 2FA',
        'enabling' => 'Enabling...',
        'disabling' => 'Disabling...',

        // Enable 2FA
        'enable_title' => 'Enable Two-Factor Authentication',
        'enable_description' => 'To enable 2FA, we need to verify your identity. An OTP will be sent to your email.',
        'enable_success' => 'Two-factor authentication enabled successfully!',
        'enable_failed' => 'Failed to enable 2FA. Please check your OTP and try again.',

        // Disable 2FA
        'disable_title' => 'Disable Two-Factor Authentication',
        'disable_description' => 'To disable 2FA, we need to verify your identity. An OTP will be sent to your email.',
        'disable_warning' => 'Disabling 2FA will make your account less secure.',
        'disable_dev_warning' => 'Dev users cannot disable two-factor authentication as it is mandatory for security.',
        'disable_success' => 'Two-factor authentication disabled successfully.',
        'disable_failed' => 'Failed to disable 2FA. Please check your OTP and try again.',

        // OTP Fields
        'otp' => 'Verification Code (OTP)',
        'otp_placeholder' => 'Enter 6-digit OTP',
        'otp_help' => 'Check your email for the 6-digit verification code',
        'send_otp' => 'Send OTP',
        'verify' => 'Verify and Enable',
        'verify_disable' => 'Verify and Disable',
        'cancel' => 'Cancel',
    ],

    // TOTP Authenticator
    'totp' => [
        'heading' => 'Authenticator App (TOTP)',
        'description' => 'Use an authenticator app like Google Authenticator, Authy, or Microsoft Authenticator for stronger two-factor authentication.',
        'status' => 'Status',
        'enabled' => 'Enabled',
        'disabled' => 'Disabled',
        'required' => 'Required',
        'backup_codes_available' => ':count backup code available|:count backup codes available',

        // Setup Flow
        'setup' => 'Set Up Authenticator',
        'setup_title' => 'Set Up Authenticator App',
        'setup_description' => 'Scan the QR code below with your authenticator app, or enter the secret key manually.',
        'manual_entry' => 'Manual Entry Secret Key:',
        'next' => 'Next',
        'cancel' => 'Cancel',

        // Verification Step
        'verify_title' => 'Verify Authenticator Code',
        'verify_description' => 'Enter the 6-digit code from your authenticator app to complete setup.',
        'code' => 'Verification Code',
        'code_placeholder' => '000000',
        'verify' => 'Verify and Activate',
        'verifying' => 'Verifying...',
        'invalid_code' => 'Invalid verification code. Please try again.',
        'activation_failed' => 'Failed to activate TOTP. Please try again.',

        // Backup Codes
        'backup_codes_title' => 'Your Backup Codes',
        'backup_codes_description' => 'Save these backup codes in a safe place. Each code can only be used once.',
        'backup_codes_warning' => 'Important: These codes will only be shown once. Save them now!',
        'done' => 'Done',

        // Manage TOTP
        'disable' => 'Disable Authenticator',
        'disable_title' => 'Disable Authenticator App',
        'disable_description' => 'Disabling authenticator will remove TOTP protection from your account.',
        'disable_warning' => 'Warning: This will make your account less secure.',
        'disable_confirm' => 'Disable TOTP',
        'disabling' => 'Disabling...',
        'disable_success' => 'Authenticator app disabled successfully.',
        'disable_failed' => 'Failed to disable TOTP. Please try again.',

        // Backup Codes Management
        'regenerate_codes' => 'Regenerate Backup Codes',
        'regenerate_codes_title' => 'Regenerate Backup Codes',
        'regenerate_codes_description' => 'Generate new backup codes. This will invalidate all previous backup codes.',
        'new_backup_codes_title' => 'Your New Backup Codes',
        'new_backup_codes_description' => 'Your new backup codes are ready. Save them in a safe place.',
        'regenerate' => 'Generate New Codes',
        'regenerating' => 'Generating...',
        'backup_codes_regenerated' => 'Backup codes regenerated successfully.',
        'regenerate_failed' => 'Failed to regenerate backup codes. Please try again.',

        // Verification Fields
        'verification_code' => 'Verification Code',
        'verification_code_placeholder' => 'Enter code or backup code',
        'verification_code_help' => 'Enter the 6-digit code from your app, or use a backup code (format: XXXX-XXXX)',

        // Success Messages
        'setup_success' => 'Authenticator app set up successfully!',
        'setup_failed' => 'Failed to set up authenticator app.',
    ],

    // Activity Log Page
    'activity' => [
        'heading' => 'My Activity Log',
        'description' => 'View your recent account activity and security events.',
        'empty' => 'No activity found.',
        'date' => 'Date & Time',
        'action' => 'Action',
        'details' => 'Description',
        'ip_address' => 'IP Address',
        'per_page' => 'Show :count per page',
        'showing' => 'Showing :from to :to of :total entries',
        'previous' => 'Previous',
        'next' => 'Next',

        // Filters
        'filters' => 'Filters',
        'filter_action' => 'Action Type',
        'filter_date_from' => 'From Date',
        'filter_date_to' => 'To Date',
        'search' => 'Search activities...',
        'search_placeholder' => 'Search by description...',
        'clear_filters' => 'Clear Filters',
        'apply_filters' => 'Apply Filters',

        'details_column' => 'Details',

        // Time formatting
        'just_now' => 'Just now',
        'minutes_ago' => ':count minute ago|:count minutes ago',
        'hours_ago' => ':count hour ago|:count hours ago',
        'days_ago' => ':count day ago|:count days ago',
    ],

    // Common
    'cancel' => 'Cancel',
    'save' => 'Save',
    'delete' => 'Delete',
    'edit' => 'Edit',
    'view' => 'View',
    'back' => 'Back',
    'confirm' => 'Confirm',
    'yes' => 'Yes',
    'no' => 'No',
    'loading' => 'Loading...',
    'no_results' => 'No results found.',
];
