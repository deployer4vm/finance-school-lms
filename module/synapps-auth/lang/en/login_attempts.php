<?php

declare(strict_types=1);

return [
    'title' => 'Failed Login Attempts',

    'filters' => [
        'title' => 'Filters',
        'search' => 'Search',
        'search_placeholder' => 'Search by email, IP address...',
        'user' => 'User',
        'all_users' => 'All Users',
        'search_user' => 'Search User',
        'reason' => 'Reason',
        'all_reasons' => 'All Reasons',
        'date_from' => 'Date From',
        'date_to' => 'Date To',
        'select_date' => 'Select date...',
        'clear' => 'Clear Filters',
    ],

    'table' => [
        'user' => 'User',
        'email' => 'Email',
        'ip_address' => 'IP Address',
        'user_agent' => 'User Agent',
        'reason' => 'Reason',
        'attempted_at' => 'Attempted At',
    ],

    'reasons' => [
        'user_not_found' => 'No account with this email/username',
        'invalid_password' => 'Incorrect password',
        'account_banned' => 'Account banned',
        'account_blocked' => 'Account temporarily blocked',
        'account_inactive' => 'Account inactive',
        'invalid_2fa_code' => 'Invalid two-factor code',
        'account_blocked_after_max_attempts' => 'Blocked after too many failed attempts',
        'password_change_required' => 'Password change required',
        'ip_blocked' => 'IP address temporarily blocked',
        'invalid_passkey' => 'Passkey sign-in failed',
    ],

    'no_results' => 'No failed login attempts found matching your filters.',
    'no_attempts' => 'No failed login attempts found.',
    'showing_results' => 'Showing :count result(s)',
    'per_page' => 'Per Page',

    'messages' => [
        'no_permission' => 'You do not have permission to view failed login attempts.',
    ],
];
