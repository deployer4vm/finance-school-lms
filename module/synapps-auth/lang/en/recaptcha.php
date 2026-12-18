<?php

declare(strict_types=1);

return [
    'title' => 'reCAPTCHA Configuration',

    'tabs' => [
        'security' => 'Security',
        'general' => 'General',
    ],

    'fields' => [
        'enabled' => 'Enable reCAPTCHA',
        'enabled_help' => 'Protect your forms with Google reCAPTCHA.',

        'version' => 'reCAPTCHA Version',
        'version_help' => 'v2 shows a checkbox, v3 is invisible and uses score-based detection.',

        'site_key' => 'Site Key',
        'site_key_help' => 'Public key for frontend (get from Google reCAPTCHA admin console).',

        'secret_key' => 'Secret Key',
        'secret_key_placeholder' => 'Leave blank to keep current key',
        'secret_key_help' => 'Private key for server verification (stored encrypted).',

        'v3_threshold' => 'Score Threshold (v3)',
        'v3_threshold_help' => 'Minimum score required (0.0 = bot, 1.0 = human). Recommended: 0.5',

        'pages' => 'Enable on Pages',
        'pages_help' => 'Select which pages should use reCAPTCHA.',
    ],

    'pages' => [
        'login' => 'Login Page',
        'register' => 'Registration Page',
    ],

    'actions' => [
        'save' => 'Save Settings',
        'saving' => 'Saving...',
    ],

    'messages' => [
        'saved_title' => 'Success',
        'saved' => 'reCAPTCHA settings saved successfully.',
        'error_title' => 'Error',
        'save_failed' => 'Failed to save settings. Please try again.',
        'no_permission' => 'You do not have permission to manage reCAPTCHA settings.',
    ],
];
