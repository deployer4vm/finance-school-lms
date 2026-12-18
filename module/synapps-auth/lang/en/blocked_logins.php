<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Blocked Logins Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used for the blocked logins management
    | feature in the Synapse Authentication module.
    |
    */

    'title' => 'Blocked Logins Management',
    'subtitle' => 'Manage temporarily blocked users and failed login attempts',

    // Info Banner
    'info' => [
        'title' => 'About Blocked Logins',
        'description' => 'Users are automatically blocked after exceeding the maximum number of failed login attempts. You can manually unblock users or reset their failed attempt counter.',
    ],

    // Search and Filters
    'search_placeholder' => 'Search by name or email...',
    'advanced_filter' => 'Advanced Filters',
    'filter_status' => 'Filter by Status',
    'clear_filters' => 'Clear All Filters',

    // Filter Options
    'filters' => [
        'all' => 'All Users with Issues',
        'currently_blocked' => 'Currently Blocked',
        'failed_attempts' => 'Has Failed Attempts',
    ],

    // Table Headers
    'table' => [
        'name' => 'Name',
        'email' => 'Email',
        'status' => 'Status',
        'failed_attempts' => 'Failed Attempts',
        'blocked_until' => 'Blocked Until',
        'last_failed_login' => 'Last Failed Login',
        'actions' => 'Actions',
    ],

    // Status Badges
    'status' => [
        'blocked' => 'Blocked',
        'failed_attempts' => 'Failed Attempts',
        'normal' => 'Normal',
    ],

    // Actions
    'actions' => [
        'unblock' => 'Unblock',
        'reset_attempts' => 'Reset Attempts',
    ],

    // Empty State
    'no_blocked_users' => 'No Blocked or Failed Login Users',
    'no_blocked_users_description' => 'All users are in good standing. No blocked accounts or failed login attempts.',

    // Blocked IP Addresses
    'ips' => [
        'title' => 'Blocked IP Addresses',
        'subtitle' => 'IP addresses temporarily blocked after too many failed logins across any accounts',
        'ip_address' => 'IP Address',
    ],
    'no_blocked_ips' => 'No IP addresses are currently blocked.',

    // Messages
    'messages' => [
        'dev_only' => 'Access denied. This feature is available to developers only.',
        'user_not_found' => 'User not found.',
        'not_blocked' => 'This user is not currently blocked.',
        'no_failed_attempts' => 'This user has no failed login attempts.',
        'user_unblocked' => 'User :name has been unblocked successfully.',
        'attempts_reset' => 'Failed login attempts for :name have been reset successfully.',
        'ip_unblocked' => 'IP :ip has been unblocked successfully.',
        'ip_not_blocked' => 'This IP address is not currently blocked.',
    ],
];
