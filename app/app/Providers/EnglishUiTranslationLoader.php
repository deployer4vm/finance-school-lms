<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Contracts\Translation\Loader;

final class EnglishUiTranslationLoader implements Loader
{
    private const UI_GROUPS = [
        '*' => ['pagination'],
        'academy' => ['acl', 'menu'],
        'auth' => ['acl', 'menu'],
        'commerce' => ['acl', 'menu'],
        'cms' => ['access', 'acl', 'builder', 'labels', 'menu', 'search'],
        'example' => ['acl', 'catalog', 'components', 'forms', 'integrations', 'labels', 'lists', 'menu', 'notifications', 'pages', 'search'],
        'fallback' => ['acl', 'labels', 'menu'],
        'fm' => ['acl', 'labels', 'menu'],
        'home' => ['acl', 'menu'],
        'settings' => ['acl', 'menu', 'page'],
        'synauth' => ['acl', 'activity', 'api_users', 'auth', 'blocked_logins', 'geoip', 'impersonation', 'invitations', 'login_attempts', 'menu', 'otp_protect', 'passkeys', 'profile', 'recaptcha', 'roles', 'search', 'user_permissions', 'users'],
    ];

    private const LOCALIZED_AUTH_GROUPS = ['email', 'messages'];

    private const UI_JSON_KEYS = [
        '(opens in a new tab)', 'Actions', 'All notifications', 'Back', 'Breadcrumb', 'Cancel', 'Clear filters',
        'Clear selection', 'Close', 'Close alert', 'Copied', 'Copy failed', 'Copy password', 'Create', 'Delete',
        'Delete record', 'Delete selected', 'Delete the selected records?', 'Deleted.', 'Dismiss notification',
        'Edit', 'Enter or generate password', 'Enter your password', 'Error', 'Generate password', 'Apply password',
        'Hex color', 'Invalid delete token.', 'Loading…', 'Mark all as read', 'Mark as read', 'Next month', 'No',
        'No events this month', 'No notifications yet.', 'No records found', 'No results found.', 'Notifications',
        'Per page', 'Pick a color', 'Previous month', 'Required field', 'Save', 'Saved.', 'Saving…', 'Search',
        'Search pages and content…', 'Searching…', 'Select an option', 'Select row', 'Success', 'Today',
        'This cannot be undone.', 'This record cannot be deleted.', 'Type at least 2 characters to search.',
        'View all', 'Yes', 'Yes, delete', 'You are not allowed to do that.', 'more',
    ];

    public function __construct(private readonly Loader $loader) {}

    public function load($locale, $group, $namespace = null): array
    {
        $lines = $this->loader->load($locale, $group, $namespace);

        if ($locale === 'en') {
            return $lines;
        }

        if ($namespace === '*' && $group === '*') {
            return array_diff_key($lines, array_flip(self::UI_JSON_KEYS));
        }

        if (! in_array($group, self::UI_GROUPS[$namespace ?? '*'] ?? [], true)) {
            return $lines;
        }

        $english = $this->loader->load('en', $group, $namespace);

        if ($namespace === 'synauth' && $group === 'auth') {
            $english = array_diff_key($english, array_flip(self::LOCALIZED_AUTH_GROUPS));
        }

        return array_replace_recursive($lines, $english);
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->loader->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->loader->addJsonPath($path);
    }

    public function namespaces(): array
    {
        return $this->loader->namespaces();
    }
}
