# Installation Guide

This guide covers detailed installation instructions for the Synapse Authentication Module.

## Table of Contents

- [Prerequisites](#prerequisites)
- [Installation Methods](#installation-methods)
- [Configuration](#configuration)
- [Post-Installation](#post-installation)
- [Troubleshooting](#troubleshooting)

## Prerequisites

Before installing the Synapse Authentication Module, ensure you have:

### System Requirements

- **PHP**: 8.5 or higher
- **Laravel**: 13.x
- **Database**: MySQL 5.7+, PostgreSQL 10+, or SQLite 3.8+
- **Composer**: 2.x

### Required Packages

- `laravel/framework`: ^13.0
- `livewire/livewire`: ^4.0 (transitive via `vm-engine/synapse`)
- `laravel/sanctum`: ^4.0
- `vm-engine/synapse`: ^3.4

### Recommended Packages

- `laravel/pail`: For log viewing
- `pestphp/pest`: For testing
- `larastan/larastan`: For static analysis

## Installation Methods

This is a private package — it is not published on Packagist, so Composer needs to be told where to fetch it from via a `vcs`-type repository entry. Add that **before** requiring the package in either method below.

#### Step 1: Add the VCS Repository to composer.json

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "ssh://git@repo.4visionmedia.com:40288/vm-engine/synapps-auth.git"
        }
    ]
}
```

### Method 1: Local Development

Track the latest unreleased commits on the default branch:

```bash
composer require vm-engine/synapps-auth:@dev
```

The package will be installed to `vendor/vm-engine/synapps-auth`.

### Method 2: Tagged Release

Pin to a stable tagged version instead (recommended for production):

```bash
composer require vm-engine/synapps-auth:^3.1
```

## Configuration

### Step 1: Run Installation Command

The installation command guides you through the setup process:

```bash
php artisan synauth:install
```

#### Installation Prompts

**1. Use Synapse Auth as default authentication?**
- `yes`: Standard "auth" middleware uses Synapse
- `no`: Use "auth:synapse" middleware explicitly
- Default: `yes`

```
Use Synapse Auth as default authentication? (yes/no) [yes]:
> yes
```

**2. Enable user registration?**
- `yes`: Users can register new accounts
- `no`: Only admins can create accounts
- Default: `yes`

```
Enable user registration? (yes/no) [yes]:
> yes
```

**3. Enable email verification?**
- `yes`: Users must verify email before logging in
- `no`: Users can login immediately after registration
- Default: `yes`

```
Enable email verification? (yes/no) [yes]:
> yes
```

**4. Enable Two-Factor Authentication?**
- `yes`: 2FA available for users to enable
- `no`: 2FA disabled (except for dev users)
- Default: `yes`

```
Enable Two-Factor Authentication? (yes/no) [yes]:
> yes
```

**5. Max login attempts before blocking**
- Number of failed login attempts before temporary block
- Default: `5`

```
Max login attempts before blocking [5]:
> 5
```

**6. Block duration in minutes**
- How long to block account after max attempts
- Default: `30` (minutes)

```
Block duration in minutes [30]:
> 30
```

**7. Dev user credentials**
- Creates the initial superuser account
- This user has the "dev" role with full access

```
Dev user name:
> System Administrator

Dev user email:
> admin@example.com

Dev user password:
> ********
```

### Step 2: Mail Configuration

The auth module uses email for OTP and password reset. Configure mail settings in your `.env` file:

```env
# Mail Settings (required for OTP and password reset)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@example.com"
MAIL_FROM_NAME="${APP_NAME}"

# Session Settings
SESSION_DRIVER=database
SESSION_LIFETIME=120
```

### Step 3: Configuration File

The installation command automatically creates `synapps/config/auth.json` with your settings (re-run the wizard any time with `php artisan synauth:config`). Abridged:

```json
{
    "override_default_auth": true,
    "login_credential": "email",
    "features": {
        "registration": true,
        "email_verification": false,
        "two_factor": true,
        "email_otp": true,
        "totp": true,
        "passkeys": false,
        "remember_me": true,
        "password_reset": true,
        "invitations": false,
        "geoip": false
    },
    "passkeys": {
        "rp_id": ""
    },
    "invitations": {
        "expiry_hours": 48
    },
    "geoip": {
        "cloudflare_header": false,
        "online_lookup": false,
        "maxmind": {
            "account_id": "env::MAXMIND_ACCOUNT_ID",
            "license_key": "env::MAXMIND_LICENSE_KEY"
        }
    },
    "security": {
        "max_login_attempts": 5,
        "block_duration_minutes": 30,
        "ip_block_enabled": true,
        "max_ip_login_attempts": 20,
        "ip_block_duration_minutes": 30,
        "require_2fa_for_dev": true,
        "otp_expiry_minutes": 10
    },
    "password": {
        "expiry": { "enabled": false, "days": 90 }
    },
    "session": {
        "lifetime": 120,
        "expire_on_close": false
    },
    "routes": {
        "override_prefix": "",
        "backend_prefix": "/apps",
        "backend_name_prefix": "backend",
        "after_login": "home.dashboard",
        "after_login_frontend": "home.landing",
        "after_logout": "home.landing",
        "middleware": ["web"]
    }
}
```

Unset keys fall back to the package defaults in `config/synapps-auth.php` (`two_factor.*`, `otp_protection.*`, `api.*`, …).

**Configuration is accessed via:** `config('synapps.auth.{key}')`

For example:
```php
config('synapps.auth.features.registration'); // true/false
config('synapps.auth.security.max_login_attempts'); // 5
```

You can edit this file manually and then run `php artisan config:clear` to apply changes.

### Step 4: Publish Views (Optional)

To customize the authentication views:

```bash
php artisan vendor:publish --tag=synapps-auth-views
```

Views will be published to `resources/views/vendor/synapps-auth/`.

### Step 5: Discover Modules

Register the module with Synapse:

```bash
php artisan synapps:discover
```

This updates `config/synapse.php` and `config/synapps.php`.

### Step 6: Run Migrations

If not automatically run by the installer:

```bash
php artisan migrate
```

This creates the following tables:
- `users`
- `roles`
- `permissions`
- `role_user`
- `acl_rules`
- `login_attempts`
- `user_activities`

### Step 7: Patch Resources (Optional)

If you plan to customize frontend assets:

```bash
php artisan synapps:patch
```

## Post-Installation

### Verify Installation

#### 1. Check Database Tables

```bash
php artisan db:show
```

You should see all authentication tables listed.

#### 2. Test Dev User Login

Visit `/login` and login with the dev user credentials you created.

#### 3. Verify Routes

```bash
php artisan route:list --name=auth
```

You should see all authentication routes registered.

#### 4. Check Livewire Components

```bash
php artisan livewire:list
```

Look for components prefixed with `auth::`.

### Initial Setup Tasks

#### 1. Create Additional Roles

```bash
php artisan tinker
```

```php
use VmEngine\SynAuth\Models\Role;

Role::create([
    'name' => 'Administrator',
    'slug' => 'admin',
    'level' => 5,
    'description' => 'Full administrative access',
]);

Role::create([
    'name' => 'User',
    'slug' => 'user',
    'level' => 10,
    'description' => 'Standard user access',
]);
```

#### 2. Set Up Permissions for Other Modules

In your module's service provider:

```php
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Services\RoleService;

public function boot(): void
{
    $adminRole = Role::where('slug', 'admin')->first();

    if ($adminRole) {
        app(RoleService::class)->registerModulePermissions($adminRole, 'your-module', [
            'feature1' => [
                'label' => '__your-module::acl.feature1',
                'create' => 1,
                'read' => 1,
                'update' => 1,
                'delete' => 1,
            ],
            'feature2' => [
                'label' => '__your-module::acl.feature2',
                'create' => 1,
                'read' => 1,
                'update' => 1,
                'delete' => 1,
            ],
        ]);
    }
}
```

#### 3. Configure Mail Settings

Test email configuration:

```bash
php artisan tinker
```

```php
Mail::raw('Test email', function ($message) {
    $message->to('test@example.com')->subject('Test');
});
```

Check your mail service for the test email.

#### 4. Set Up Session Storage

If using database sessions:

```bash
php artisan session:table
php artisan migrate
```

#### 5. Clear Caches

```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

## Troubleshooting

### Common Issues

#### Issue: "Class not found" errors

**Solution:**

```bash
composer dump-autoload
php artisan config:clear
php artisan cache:clear
```

#### Issue: "Table not found" errors

**Solution:**

```bash
php artisan migrate:fresh
php artisan synauth:install
```

**Warning:** This will delete all data!

#### Issue: Permissions not loading from all modules

**Solution:**

```bash
# Compile ACL from all modules
php artisan config:cache

# Re-run seeder to load all permissions
php artisan db:seed --class=VmEngine\\SynAuth\\Database\\Seeders\\PermissionsTableSeeder
```

#### Issue: Livewire components not rendering

**Solution:**

```bash
php artisan livewire:publish --config
php artisan view:clear
```

#### Issue: Routes not found

**Solution:**

```bash
php artisan route:clear
php artisan synapps:discover
php artisan route:cache
```

#### Issue: Views not found

**Solution:**

```bash
php artisan vendor:publish --tag=synapps-auth-views --force
php artisan view:clear
```

#### Issue: Emails not sending

**Solution:**

1. Check `.env` mail configuration
2. Test mail connection:

```bash
php artisan tinker
```

```php
Mail::raw('Test', function($m) { $m->to('test@example.com'); });
```

3. Check Laravel logs:

```bash
php artisan pail
```

#### Issue: 2FA OTP not working

**Solution:**

1. Check mail configuration (OTPs sent via email)
2. Verify `user_activities` table exists
3. Check OTP expiry setting in config

```bash
php artisan config:show synapps-auth.security.otp_expiry_minutes
```

#### Issue: Permission checks always failing

**Solution:**

1. Verify user has roles assigned:

```php
$user->roles; // Should return collection of roles
```

2. Verify roles have permissions:

```php
$role->aclRules()->with('permission')->get();
```

3. Clear permission cache:

```bash
php artisan cache:forget permission_cache
```

### Getting Help

If you encounter issues not covered here:

1. Check the [FAQ](FAQ.md)
2. Search [existing issues](https://github.com/vm-engine/synapps-auth/issues)
3. Create a [new issue](https://github.com/vm-engine/synapps-auth/issues/new)
4. Join our [Discord community](https://discord.gg/vm-engine)

## Next Steps

- [Configuration Guide](CONFIGURATION.md)
- [Usage Guide](USAGE.md)
- [API Reference](API.md)
- [Migration Guide](MIGRATION.md)
