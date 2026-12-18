# Architecture & Design

Detailed architecture and design documentation for the Synapse Authentication Module.

## Table of Contents

- [Overview](#overview)
- [System Architecture](#system-architecture)
- [Database Design](#database-design)
- [Authentication Flow](#authentication-flow)
- [Permission System](#permission-system)
- [Security Considerations](#security-considerations)
- [Design Patterns](#design-patterns)
- [Extension Points](#extension-points)

## Overview

The Synapse Authentication Module is built as a package-based module following Laravel's best practices and the Synapse modular architecture. It provides:

- **Authentication** - Complete user authentication system
- **Authorization** - Role-based access control with ACL
- **Security** - 2FA, login throttling, activity logging
- **Extensibility** - Designed to be extended and customized

### Key Design Principles

1. **Modular** - Self-contained package that can be installed/removed
2. **Extensible** - Provides hooks and extension points
3. **Secure** - Security-first design with multiple protection layers
4. **Developer-Friendly** - Clean API, helper functions, facades
5. **Testable** - Designed with testing in mind

## System Architecture

### High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     Application Layer                        │
│  ┌─────────────┐  ┌──────────────┐  ┌──────────────┐       │
│  │   Routes    │  │ Controllers  │  │   Livewire   │       │
│  │             │  │              │  │  Components  │       │
│  └──────┬──────┘  └──────┬───────┘  └──────┬───────┘       │
│         │                │                  │                │
└─────────┼────────────────┼──────────────────┼────────────────┘
          │                │                  │
┌─────────┼────────────────┼──────────────────┼────────────────┐
│         │     Middleware Layer              │                │
│  ┌──────▼──────┐  ┌──────▼────────┐  ┌─────▼─────┐         │
│  │Authenticate │  │  Permission   │  │  HasRole  │         │
│  └──────┬──────┘  └──────┬────────┘  └─────┬─────┘         │
└─────────┼─────────────────┼─────────────────┼───────────────┘
          │                 │                 │
┌─────────┼─────────────────┼─────────────────┼───────────────┐
│         │         Service Layer             │               │
│  ┌──────▼──────┐  ┌──────▼────────┐  ┌─────▼──────────┐    │
│  │ AuthService │  │  RoleService  │  │TwoFactorService│    │
│  └──────┬──────┘  └──────┬────────┘  └─────┬──────────┘    │
│  ┌──────▼──────┐  ┌──────▼────────┐  ┌─────▼──────────┐    │
│  │ UserService │  │   (Others)    │  │                │    │
│  └──────┬──────┘  └──────┬────────┘  └─────┬──────────┘    │
└─────────┼─────────────────┼─────────────────┼───────────────┘
          │                 │                 │
┌─────────┼─────────────────┼─────────────────┼───────────────┐
│         │          Model Layer              │               │
│  ┌──────▼──────┐  ┌──────▼────────┐  ┌─────▼──────────────┐│
│  │    User     │  │     Role      │  │  RolePermission    ││
│  └──────┬──────┘  └──────┬────────┘  └─────┬──────────────┘│
│  ┌──────▼──────┐  ┌──────▼────────┐  ┌─────▼──────────┐    │
│  │LoginAttempt │  │ UserActivity  │  │PasswordReset   │    │
│  └──────┬──────┘  └──────┬────────┘  └─────┬──────────┘    │
└─────────┼─────────────────┼─────────────────┼───────────────┘
          │                 │                 │
┌─────────▼─────────────────▼─────────────────▼───────────────┐
│                      Database Layer                          │
│   users, roles, role_permissions, role_user,                │
│   login_attempts, user_activities, password_reset_tokens    │
└─────────────────────────────────────────────────────────────┘
```

### Component Interaction

```
User Request
     │
     ▼
[Middleware] ──> Checks auth status, permissions, blocks
     │
     ▼
[Service] ──────> Business logic, validation
     │
     ▼
[Model] ────────> Data access, relationships
     │
     ▼
[Database] ─────> Persistence
```

## Database Design

### Entity-Relationship Diagram

```
┌──────────────┐         ┌──────────────┐
│    users     │◄───┐    │    roles     │
├──────────────┤    │    ├──────────────┤
│ id           │    │    │ id           │
│ name         │    │    │ name         │
│ email        │    │    │ slug         │
│ password     │    │    │ level        │
│ is_api_user  │    │    │ based_on_id  │◄─┐
│ 2fa_secret   │    │    │ description  │  │
│ blocked_until│    │    │              │  │
└──────────────┘    │    └──────────────┘  │
       │            │           │           │
       │            │           │           │
       │      ┌─────▼─────┐     │           │
       │      │ role_user │     │           │
       │      ├───────────┤     │           │
       │      │ user_id   │     │           │
       │      │ role_id   │     │           │
       │      └───────────┘     │           │
       │                        │           │
       │                ┌────▼───────────┐  │
       │                │role_permissions│  │
       │                ├────────────────┤  │
       │                │ id             │  │
       │                │ role_id        │  │
       │                │ module_slug    │  │
       │                │ feature_slug   │  │
       │                │ sub_feat_slug  │  │
       │                │ can_create     │  │
       │                │ can_read       │  │
       │                │ can_update     │  │
       │                │ can_delete     │  │
       │                └────────────────┘  │
       │                                    │
  ┌────▼──────────┐         ┌──────────────▼┐
  │ login_attempts│         │ user_activities│
  ├───────────────┤         ├────────────────┤
  │ id            │         │ id             │
  │ email         │         │ user_id        │
  │ ip_address    │         │ action         │
  │ user_agent    │         │ module         │
  │ success       │         │ feature        │
  │ attempted_at  │         │ description    │
  └───────────────┘         └────────────────┘
```

### Table Details

#### users

Stores user accounts.

```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    two_factor_secret TEXT NULL,
    two_factor_recovery_codes TEXT NULL,
    is_api_user BOOLEAN DEFAULT FALSE,
    failed_login_attempts INT DEFAULT 0,
    blocked_until TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_blocked_until (blocked_until),
    INDEX idx_is_api_user (is_api_user)
);
```

#### roles

Stores user roles with hierarchical levels.

```sql
CREATE TABLE roles (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    level INT NOT NULL,
    based_on_role_id BIGINT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_level (level),
    FOREIGN KEY (based_on_role_id) REFERENCES roles(id) ON DELETE SET NULL
);
```

#### role_permissions

Stores role-specific permissions with granular CRUD control.

```sql
CREATE TABLE role_permissions (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    role_id BIGINT NOT NULL,
    module_slug VARCHAR(255) NOT NULL,
    feature_slug VARCHAR(255) NOT NULL,
    sub_feature_slug VARCHAR(255) NULL,
    can_create BOOLEAN DEFAULT FALSE,
    can_read BOOLEAN DEFAULT FALSE,
    can_update BOOLEAN DEFAULT FALSE,
    can_delete BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    INDEX idx_role_module (role_id, module_slug),
    UNIQUE KEY unique_role_permission (role_id, module_slug, feature_slug, sub_feature_slug)
);
```

#### role_user

Many-to-many pivot table for users and roles.

```sql
CREATE TABLE role_user (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    role_id BIGINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_user (user_id, role_id)
);
```

#### login_attempts

Tracks all login attempts for security monitoring.

```sql
CREATE TABLE login_attempts (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT NULL,
    success BOOLEAN DEFAULT FALSE,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_attempted (email, attempted_at),
    INDEX idx_success (success)
);
```

#### user_activities

Audit log of user actions.

```sql
CREATE TABLE user_activities (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    action VARCHAR(255) NOT NULL,
    module VARCHAR(255) NOT NULL,
    feature VARCHAR(255) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    metadata JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_module_feature (module, feature),
    INDEX idx_created_at (created_at)
);
```

## Authentication Flow

### Login Flow

```
┌──────────────────────────────────────────────────────────┐
│ 1. User submits credentials (email + password)           │
└────────────────────────┬─────────────────────────────────┘
                         │
                         ▼
┌──────────────────────────────────────────────────────────┐
│ 2. Validate input (required fields, format)              │
└────────────────────────┬─────────────────────────────────┘
                         │
                         ▼
┌──────────────────────────────────────────────────────────┐
│ 3. Find user by email                                    │
└────────────────────────┬─────────────────────────────────┘
                         │
                   ┌─────▼─────┐
                   │User found?│
                   └─────┬─────┘
                    No   │   Yes
              ┌──────────┼──────────┐
              ▼                     ▼
       ┌─────────────┐    ┌────────────────┐
       │Log attempt  │    │Check if blocked│
       │Return error │    └────────┬───────┘
       └─────────────┘             │
                              ┌────▼────┐
                              │Blocked? │
                              └────┬────┘
                            No     │     Yes
                       ┌───────────┼───────────┐
                       ▼                       ▼
              ┌─────────────────┐    ┌──────────────┐
              │Verify password  │    │Return blocked│
              └────────┬────────┘    │    error     │
                       │             └──────────────┘
                  ┌────▼────┐
                  │Valid?   │
                  └────┬────┘
                No     │     Yes
           ┌───────────┼───────────┐
           ▼                       ▼
    ┌──────────────┐    ┌──────────────────┐
    │Increment     │    │Reset failed      │
    │failed count  │    │attempts          │
    │              │    └────────┬─────────┘
    │Check if max  │             │
    │reached       │             ▼
    └──────┬───────┘    ┌──────────────────┐
           │            │Check if dev role │
           ▼            └────────┬─────────┘
    ┌──────────────┐             │
    │Block user if │        ┌────▼────┐
    │max reached   │        │Is dev?  │
    └──────┬───────┘        └────┬────┘
           │              No     │     Yes
           ▼                     │
    ┌──────────────┐             ▼
    │Return error  │    ┌──────────────────┐
    └──────────────┘    │Send OTP via email│
                        └────────┬─────────┘
                                 │
                                 ▼
                        ┌──────────────────┐
                        │Redirect to 2FA   │
                        │challenge         │
                        └────────┬─────────┘
                                 │
           ┌─────────────────────┴─────────────────────┐
           │Check if 2FA enabled for regular users     │
           └────────┬──────────────────────┬────────────┘
                 No │                      │ Yes
                    │                      │
                    ▼                      ▼
         ┌──────────────────┐   ┌──────────────────┐
         │Create session    │   │Send OTP          │
         │Log activity      │   │Redirect to 2FA   │
         │Redirect dashboard│   └──────────────────┘
         └──────────────────┘
```

### Permission Check Flow

```
┌──────────────────────────────────────────────────────────┐
│ Permission Check: has_permission($module, $feature, $act)│
└────────────────────────┬─────────────────────────────────┘
                         │
                         ▼
                  ┌──────────────┐
                  │Get auth user │
                  └──────┬───────┘
                         │
                    ┌────▼────┐
                    │User?    │
                    └────┬────┘
                   No    │    Yes
              ┌──────────┼──────────┐
              ▼                     ▼
       ┌─────────────┐    ┌─────────────────┐
       │Return false │    │Check if dev role│
       └─────────────┘    └────────┬────────┘
                                   │
                              ┌────▼────┐
                              │Is dev?  │
                              └────┬────┘
                            No     │     Yes
                       ┌───────────┼───────────┐
                       ▼                       ▼
              ┌─────────────────┐    ┌──────────────┐
              │Get user's roles │    │Return true   │
              └────────┬────────┘    │(dev bypasses)│
                       │             └──────────────┘
                       ▼
              ┌─────────────────┐
              │For each role... │
              └────────┬────────┘
                       │
                       ▼
              ┌─────────────────┐
              │Get ACL rules    │
              └────────┬────────┘
                       │
                       ▼
              ┌─────────────────┐
              │Get permissions  │
              └────────┬────────┘
                       │
                       ▼
              ┌─────────────────┐
              │Check if matches:│
              │- Module         │
              │- Feature        │
              │- Action         │
              └────────┬────────┘
                       │
                  ┌────▼────┐
                  │Match?   │
                  └────┬────┘
                 No    │    Yes
          ┌───────────┼───────────┐
          ▼                       ▼
   ┌─────────────┐      ┌──────────────┐
   │Continue loop│      │Return true   │
   │Next role    │      └──────────────┘
   └──────┬──────┘
          │
          ▼
   ┌─────────────┐
   │All checked? │
   └──────┬──────┘
          │
          ▼
   ┌─────────────┐
   │Return false │
   └─────────────┘
```

## Permission System

### Permission Structure

Permissions are structured hierarchically:

```
module.feature.sub_feature [action]

Examples:
- blog.posts [create]
- blog.posts.categories [read]
- ecommerce.products [update]
- ecommerce.products.variants [delete]
```

### Permission Resolution Algorithm

```python
def check_permission(user, module, feature, action):
    # Dev role bypasses all checks
    if user.has_role('dev'):
        return True

    # Get all user roles
    roles = user.get_roles()

    for role in roles:
        # Get permissions for role (including inherited)
        permissions = get_role_permissions(role)

        for permission in permissions:
            # Check module match
            if permission.module != module and permission.module != '*':
                continue

            # Check feature match
            if permission.feature != feature and permission.feature != '*':
                continue

            # Check action
            if action == 'create' and permission.can_create:
                return True
            if action == 'read' and permission.can_read:
                return True
            if action == 'update' and permission.can_update:
                return True
            if action == 'delete' and permission.can_delete:
                return True

    return False
```

### Role Inheritance

Roles can inherit from higher-level roles:

```
Level 0: dev (superuser)
Level 5: admin
Level 8: moderator (based on admin, but restricted)
Level 10: user
```

When a role is based on another:
1. It inherits all base role permissions
2. Additional permissions can be added
3. Permissions CANNOT exceed base role (security)
4. Level must be higher (larger number = lower priority)

## Security Considerations

### Authentication Security

1. **Password Hashing** - Bcrypt with cost factor 10
2. **Login Throttling** - Max attempts before temporary block
3. **Session Management** - Secure session handling
4. **Remember Me** - Secure token-based remember functionality

### Authorization Security

1. **Default Deny** - All permissions denied by default
2. **Principle of Least Privilege** - Users get minimum needed permissions
3. **Role Hierarchy** - Lower roles cannot have more permissions than higher
4. **Dev Role Protection** - Cannot be assigned through normal UI

### 2FA Security

1. **Time-Based OTP** - OTP expires after configurable time
2. **Email Delivery** - OTP delivered via secure email
3. **Mandatory for Dev** - Dev users must use OTP
4. **One-Time Use** - OTP invalidated after use

### Activity Logging

1. **Comprehensive Logging** - All auth events logged
2. **IP Tracking** - IP addresses recorded
3. **User Agent** - Browser/device information stored
4. **Tamper Protection** - Logs are append-only

## Design Patterns

### Service Layer Pattern

Business logic isolated in service classes:
- AuthService
- TwoFactorService
- RoleService
- UserService

### Repository Pattern

Data access through Eloquent models:
- Consistent interface
- Testable
- Cacheable

### Facade Pattern

Clean API access:
- SynAuth facade (bound to AuthService)
- Laravel's Auth facade (configured for SynAuth User model)

### Strategy Pattern

Different authentication strategies:
- Password-based
- 2FA
- Dev OTP

### Observer Pattern

Event-driven architecture:
- UserLoggedIn event
- UserBlocked event
- PermissionDenied event

## Extension Points

### Custom Guards

```php
// Register custom guard
$this->app['auth']->extend('custom', function ($app, $name, array $config) {
    return new CustomGuard(...);
});
```

### Custom Middleware

```php
// Add custom permission logic
class CustomCheckPermission extends CheckPermission
{
    protected function hasPermission($user, $module, $feature, $action)
    {
        // Custom logic
        return parent::hasPermission($user, $module, $feature, $action);
    }
}
```

### Event Listeners

```php
// Listen to auth events
Event::listen(UserLoggedIn::class, function ($event) {
    // Custom handling
});
```

### Service Extension

```php
// Extend AuthService
class CustomAuthService extends AuthService
{
    public function login(array $credentials): array
    {
        // Add custom logic before login
        $result = parent::login($credentials);

        // Add custom logic after login
        return $result;
    }
}
```

## Next Steps

- [Installation Guide](INSTALLATION.md)
- [Usage Guide](USAGE.md)
- [API Reference](API.md)
- [Contributing Guide](CONTRIBUTING.md)
