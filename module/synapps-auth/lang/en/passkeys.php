<?php

declare(strict_types=1);

return [
    'default_name' => 'Passkey :number',
    'added_on' => 'Added :date',
    'last_used' => 'last used :date',
    'never_used' => 'never used',
    'invalid_delete_token' => 'Invalid delete token.',
    'error_title' => 'Error',
    'success_title' => 'Done',

    'login' => [
        'divider' => 'or',
        'button' => 'Sign in with a passkey',
        'failed' => "Passkey sign-in didn't work. Try again or use your password.",
        'throttled' => 'Too many passkey attempts. Wait a minute, then try again.',
    ],

    'profile' => [
        'heading' => 'Passkeys',
        'description' => 'Sign in with your fingerprint, face or device PIN instead of your password.',
        'unsupported' => "This browser can't use passkeys.",
        'empty_title' => 'No passkeys yet',
        'empty_text' => 'Add one to sign in without typing your password.',
        'add' => 'Add a passkey',
        'added' => 'Passkey added.',
        'add_failed' => "The passkey couldn't be added. Try again.",
        'duplicate_device' => 'This device already has a passkey for your account.',
        'rename' => 'Rename',
        'rename_title' => 'Rename passkey',
        'name' => 'Name',
        'save' => 'Save name',
        'renamed' => 'Passkey renamed.',
        'remove' => 'Remove',
        'remove_title' => 'Remove passkey',
        'remove_message' => 'You will no longer be able to sign in with ":name".',
        'removed' => 'Passkey removed.',
    ],

    'admin' => [
        'heading' => 'Passkeys',
        'description' => "Remove a passkey if the user's device is lost or stolen. They can still sign in with their password.",
        'empty' => 'This user has no passkeys.',
        'remove' => 'Remove',
        'remove_title' => 'Remove passkey',
        'remove_message' => '":name" will no longer sign this user in.',
        'remove_all' => 'Remove all passkeys',
        'remove_all_title' => 'Remove all passkeys',
        'remove_all_message' => "None of this user's passkeys will sign them in any more.",
        'removed' => 'Passkey removed.',
        'all_removed' => 'All passkeys removed.',
    ],

    'mail' => [
        'greeting' => 'Hello :name,',
        'details' => 'Time: :time · IP address: :ip · Browser: :browser',
        'action' => 'Review your passkeys',
        'added' => [
            'subject' => 'A passkey was added to your :app account',
            'intro' => 'The passkey ":name" was added to your account.',
            'warning' => "If this wasn't you, remove it and change your password.",
        ],
        'removed' => [
            'subject' => 'A passkey was removed from your :app account',
            'intro_by_you' => 'You removed: :names.',
            'intro_by_admin' => 'An administrator removed: :names.',
            'outro' => 'You can still sign in with your password.',
        ],
    ],
];
