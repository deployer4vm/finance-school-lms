<?php

declare(strict_types=1);

return [
    'title' => 'API Users',
    'create_api_user' => 'Create API User',
    'edit_api_user' => 'Edit API User',

    // List page
    'search_placeholder' => 'Search API users by name or email...',
    'no_api_users' => 'No API users yet.',
    'no_api_users_found' => 'No API users found matching your criteria.',

    // Table columns
    'name' => 'Name',
    'email' => 'Email',
    'roles' => 'Roles',
    'status_column' => 'Status',
    'tokens' => 'Tokens',
    'created_at' => 'Created At',
    'actions' => 'Actions',

    // Filter options
    'filters' => [
        'all' => 'All',
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],

    // Status
    'status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],

    // Form
    'form' => [
        'user_information' => 'API User Information',
        'name' => 'Name',
        'name_placeholder' => 'Enter API user name (e.g., Payment Gateway)',
        'email' => 'Email',
        'email_placeholder' => 'Enter contact email for this API user',
        'username' => 'Username',
        'username_placeholder' => 'Enter username (optional)',
        'status' => 'Status',
        'status_help' => 'Inactive API users cannot authenticate via their tokens.',
        'roles' => 'Roles',
        'roles_help' => 'Assign roles to control what this API user can access.',
        'roles_and_settings' => 'Roles & Settings',
        'token_name' => 'Token Name',
        'token_name_placeholder' => 'Enter a descriptive name for the token (e.g., production-v1)',
        'token_name_help' => 'A descriptive name to identify this token.',
        'allowed_ips' => 'Allowed IPs',
        'allowed_ips_placeholder' => 'Enter IP addresses (one per line)...',
        'allowed_ips_help' => 'Restrict token to specific IPs. Leave empty to allow all. Supports CIDR (e.g., 10.0.0.0/24).',
    ],

    // Token management
    'token' => [
        'section_title' => 'API Tokens',
        'generate_new' => 'Generate New Token',
        'name' => 'Token Name',
        'created_at' => 'Created',
        'last_used' => 'Last Used',
        'never_used' => 'Never',
        'revoke' => 'Revoke',
        'no_tokens' => 'No tokens generated yet.',
        'revoke_title' => 'Revoke Token',
        'revoke_message' => 'Are you sure you want to revoke the token ":name"? Any applications using this token will no longer be able to authenticate.',
        'revoke_confirm' => 'Revoke Token',
        'revoked' => 'Token revoked successfully.',
        'generated' => 'New token generated successfully.',
        'allowed_ips' => 'Allowed IPs',
        'all_ips' => 'All IPs',
        'ips_updated' => 'Token IP whitelist updated.',
    ],

    // Signing secret management
    'signing_secret' => [
        'column_label' => 'Signing Secret',
        'generate' => 'Generate',
        'rotate' => 'Rotate',
        'clear' => 'Clear',
        'configured' => 'Configured',
        'not_configured' => 'Not configured',
        'generated_title' => 'Signing Secret Generated',
        'generated_warning' => 'This is the only time the signing secret will be shown. Copy it now and store it securely — it cannot be recovered later.',
        'copy' => 'Copy Secret',
        'dismiss' => 'I\'ve copied the secret',
        'confirm_rotate_title' => 'Rotate Signing Secret',
        'confirm_rotate_message' => 'Rotating will invalidate the current signing secret immediately. Any clients still using the old secret will fail signature verification until they switch to the new one. Continue?',
        'confirm_clear_title' => 'Clear Signing Secret',
        'confirm_clear_message' => 'Clearing will remove the signing secret from this token. Any signed requests using this token will be rejected with a "signing_not_configured" error until a new secret is generated. Continue?',
        'secret_generated' => 'Signing secret generated successfully.',
        'secret_rotated' => 'Signing secret rotated successfully.',
        'secret_cleared' => 'Signing secret cleared successfully.',
    ],

    // Client token management
    'client_token' => [
        'section_title' => 'Client Tokens (Login Credentials)',
        'section_help' => 'Client tokens are required as the X-App-Token header on every POST /api/v1/login request. They inherit IP restrictions from this API User\'s API tokens. Store them securely — they are shown only once.',
        'name' => 'Token Name',
        'name_placeholder' => 'Enter a name for this login credential (e.g., hrms-prod)',
        'generate_new' => 'Generate Login Credential',
        'created_at' => 'Created',
        'last_used' => 'Last Used',
        'no_tokens' => 'No client tokens generated yet.',
        'revoke' => 'Revoke',
        'revoke_title' => 'Revoke Client Token',
        'revoke_message' => 'Are you sure you want to revoke the client token ":name"? The application using it will no longer be able to initiate logins.',
        'revoke_confirm' => 'Revoke',
        'revoked' => 'Client token revoked successfully.',
        'generated' => 'New client token generated successfully.',
    ],

    // Token display modal
    'token_modal' => [
        'title' => 'API Token Generated',
        'subtitle' => 'Make sure to copy your token now. You will not be able to see it again!',
        'copy' => 'Copy Token',
        'copied' => 'Copied!',
        'warning' => 'This token will not expire. Store it securely and never share it in public repositories.',
        'close' => 'I\'ve copied the token',
    ],

    // Buttons
    'buttons' => [
        'save' => 'Save',
        'saving' => 'Saving...',
        'cancel' => 'Cancel',
        'create' => 'Create API User',
    ],

    // Messages
    'messages' => [
        'no_permission' => 'You do not have permission to manage API users.',
        'no_permission_create' => 'You do not have permission to create API users.',
        'no_permission_update' => 'You do not have permission to update API users.',
        'api_user_created' => 'API user ":name" created successfully.',
        'api_user_updated' => 'API user ":name" updated successfully.',
        'api_user_deleted' => 'API user deleted successfully.',
        'delete_failed' => 'Failed to delete API user.',
        'save_failed' => 'Failed to save API user',
        'ip_not_allowed' => 'Request IP is not in the token\'s whitelist.',
        'client_token_required' => 'A valid X-App-Token header is required to authenticate.',
        'invalid_client_token' => 'The provided client token is invalid.',
        'user_not_found' => 'API user not found.',
        'cannot_modify_user' => 'You do not have permission to modify this API user.',
        'status_toggled' => 'API user status updated successfully.',
        'toggle_failed' => 'Failed to toggle API user status.',
    ],

    // Delete confirmation
    'delete_title' => 'Delete API User',
    'delete_message' => 'Are you sure you want to delete ":name"? All associated tokens will be revoked.',
    'confirm_delete' => 'Delete',
    'cancel' => 'Cancel',
    'edit' => 'Edit',
    'delete' => 'Delete',
    'no_roles' => 'No roles',

    // Validation
    'validation' => [
        'name_required' => 'The API user name is required.',
        'email_required' => 'The email address is required.',
        'email_invalid' => 'Please enter a valid email address.',
        'email_unique' => 'This email address is already in use.',
        'roles_required' => 'At least one role must be assigned.',
        'roles_min' => 'At least one role must be assigned.',
        'roles_invalid_level' => 'You cannot assign a role with higher privileges than your own.',
        'token_name_required' => 'A token name is required.',
        'invalid_ip' => '":ip" is not a valid IP address or CIDR range.',
    ],

    // Info
    'info' => [
        'api_user_description' => 'API users are service accounts for host-to-host authentication. They use permanent bearer tokens that never expire.',
    ],
];
