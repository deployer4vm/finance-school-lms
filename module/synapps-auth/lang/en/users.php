<?php

declare(strict_types=1);

return [
    'title' => 'User Management',
    'create_user' => 'Create User',
    'edit_user' => 'Edit User',

    // List page
    'search_placeholder' => 'Search users by name, email, or username...',
    'advanced_filter' => 'Advanced Filters',
    'filter_role' => 'Filter by Role',
    'filter_status' => 'Filter by Status',
    'filter_email_verified' => 'Filter by Email Verification',
    'filter_blocked' => 'Filter by Blocked Status',
    'filter_2fa' => 'Filter by Two-Factor Authentication',
    'clear_filters' => 'Clear All Filters',

    // Table columns
    'name' => 'Name',
    'email' => 'Email',
    'username' => 'Username',
    'roles' => 'Roles',
    'status_column' => 'Status',
    'email_verified' => 'Email Verified',
    'two_factor' => '2FA',
    'blocked_until' => 'Blocked Until',
    'created_at' => 'Created At',
    'actions' => 'Actions',

    // Filter options
    'filters' => [
        'all' => 'All',
        'active' => 'Active',
        'inactive' => 'Inactive',
        'banned' => 'Banned',
        'verified' => 'Verified',
        'unverified' => 'Unverified',
        'blocked' => 'Currently Blocked',
        'not_blocked' => 'Not Blocked',
        '2fa_enabled' => '2FA Enabled',
        '2fa_disabled' => '2FA Disabled',
    ],

    // Status labels
    'status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'banned' => 'Banned',
    ],

    // Table data
    'no_roles' => 'No roles',
    'verified_at' => 'Verified at :date',
    'blocked_until_tooltip' => 'User is temporarily blocked due to failed login attempts',
    'no_users_found' => 'No users found matching the current filters.',
    'no_users' => 'No users found. Create your first user to get started.',
    'no_trashed_users' => 'Trash is empty. Deleted users will appear here.',

    // Actions
    'edit' => 'Edit',
    'ban' => 'Ban User',
    'unban' => 'Unban User',
    'delete' => 'Delete',
    'restore' => 'Restore',
    'permanent_delete' => 'Permanently Delete',
    'show_trashed' => 'Show Trashed',
    'toggle_status' => 'Toggle Active/Inactive',

    // Form
    'form' => [
        'user_information' => 'User Information',
        'roles_and_settings' => 'Roles & Settings',
        'name' => 'Full Name',
        'name_placeholder' => 'Enter user\'s full name',
        'email' => 'Email Address',
        'email_placeholder' => 'user@example.com',
        'username' => 'Username',
        'username_placeholder' => 'Enter username',
        'username_help' => ':min-:max characters, letters, numbers, underscores, and dashes only.',
        'password' => 'Password',
        'password_optional' => '(leave blank to keep current)',
        'password_placeholder' => 'Enter a strong password',
        'password_help' => 'Must be at least 8 characters with uppercase, lowercase, number, and symbol.',
        'password_confirmation' => 'Confirm Password',
        'password_confirmation_placeholder' => 'Re-enter the password',
        'roles' => 'Roles',
        'roles_placeholder' => 'Select one or more roles',
        'roles_help' => 'Assign one or more roles to define user permissions.',
        'status' => 'Account Status',
        'status_help' => 'Active users can log in, inactive users cannot. Banned users are permanently blocked.',
        'email_verified' => 'Email Verified',
        'email_verified_help' => 'Check this to mark the email as verified without requiring the user to verify.',
        'two_factor_enabled' => 'Enable Two-Factor Authentication',
        'two_factor_help' => 'Require OTP code sent via email for additional security.',
        'password_change_required' => 'Require password change on next login',
        'password_change_required_help' => 'The user must set a new password right after their next login before they can continue. API login is refused until then.',
        'password_expiry_enabled' => 'Enable password expiry for this user',
        'password_expiry_enabled_help' => 'The user must set a new password periodically, even when password expiry is off globally. Leave days empty to use the global setting (:days days).',
        'password_expiry_days' => 'Expire after (days)',
    ],

    // Info boxes
    'info' => [
        'dev_user_warning_title' => 'Dev/Superuser Account',
        'dev_user_warning_message' => 'This is a protected dev account with superuser privileges. Some fields are restricted from editing for security purposes.',
        'password_requirements_title' => 'Password Requirements',
        'password_req_min_length' => 'At least 8 characters',
        'password_req_uppercase' => 'At least 1 uppercase letter',
        'password_req_lowercase' => 'At least 1 lowercase letter',
        'password_req_number' => 'At least 1 number',
        'password_req_symbol' => 'At least 1 symbol (!@#$%^&*)',
    ],

    // Buttons
    'buttons' => [
        'save' => 'Save User',
        'saving' => 'Saving...',
        'cancel' => 'Cancel',
    ],

    // Ban modal
    'ban_user_title' => 'Ban User',
    'ban_user_subtitle' => 'This will permanently ban the user\'s account.',
    'ban_reason' => 'Ban Reason',
    'ban_reason_placeholder' => 'Enter the reason for banning this user (optional)',
    'ban_reason_help' => 'Optional: This reason will be shown to the user when they try to log in.',
    'confirm_ban' => 'Ban User',
    'cancel' => 'Cancel',

    // Delete confirmation
    'delete_user_title' => 'Delete User',
    'delete_user_message' => 'Are you sure you want to delete :name? The user will be moved to trash and can be restored later.',
    'confirm_delete' => 'Yes, Delete User',

    // Messages
    'messages' => [
        'user_created' => 'User :name has been created successfully.',
        'user_updated' => 'User :name has been updated successfully.',
        'user_deleted' => 'User has been deleted successfully.',
        'user_banned' => 'User has been banned successfully.',
        'user_unbanned' => 'User has been unbanned successfully.',
        'status_toggled' => 'User status has been updated successfully.',
        'save_failed' => 'Failed to save user',
        'toggle_failed' => 'Failed to toggle user status.',
        'ban_failed' => 'Failed to ban user.',
        'unban_failed' => 'Failed to unban user.',
        'delete_failed' => 'Failed to delete user.',
        'user_not_found' => 'User not found.',
        'no_permission' => 'You do not have permission to view users.',
        'no_permission_create' => 'You do not have permission to create users.',
        'no_permission_update' => 'You do not have permission to update users.',
        'cannot_modify_user' => 'You do not have permission to modify this user.',
        'cannot_modify_dev' => 'Dev/superuser accounts cannot be modified this way.',
        'cannot_ban_dev' => 'Dev/superuser accounts cannot be banned.',
        'cannot_delete_dev' => 'Dev/superuser accounts cannot be deleted.',
        'cannot_delete_self' => 'You cannot delete your own account.',
        'cannot_toggle_banned' => 'Cannot toggle status of banned users. Please unban first.',
        'permission_denied' => 'Permission denied.',
        'invalid_delete_token' => 'Invalid delete token. Please refresh the page.',
        'user_restored' => 'User has been restored successfully.',
        'restore_failed' => 'Failed to restore user.',
        'user_permanently_deleted' => 'User has been permanently deleted.',
        'permanent_delete_failed' => 'Failed to permanently delete user.',
        'permanent_delete_blocked' => 'Cannot permanently delete this user — data still exists in: :tables.',
    ],

    // Validation
    'validation' => [
        'name_required' => 'Name is required.',
        'email_required' => 'Email address is required.',
        'email_invalid' => 'Please enter a valid email address.',
        'email_unique' => 'This email address is already in use.',
        'username_required' => 'Username is required.',
        'username_unique' => 'This username is already taken.',
        'password_required' => 'Password is required.',
        'password_confirmed' => 'Password confirmation does not match.',
        'roles_required' => 'At least one role must be assigned.',
        'roles_min' => 'At least one role must be assigned.',
        'roles_invalid_level' => 'You cannot assign roles with higher privileges than your own.',
    ],
];
