# Blade Directives Reference

SynAuth provides custom Blade directives for easy authorization checks in your views.

## Permission Directives

### @canAccess

Check if the authenticated user has permission to access a specific feature with an action.

```blade
@canAccess('blog.posts.create')
    <a href="{{ route('blog.posts.create') }}">Create Post</a>
@endcanAccess

@canAccess('blog.posts.delete')
    <button wire:click="deletePost">Delete</button>
@endcanAccess

@canAccess('blog.posts.categories.update')
    <button>Edit Category</button>
@endcanAccess
```

**Syntax:** `@canAccess('module.feature.action')` or `@canAccess('module.feature.subfeature.action')`

**Actions:** `create`, `read`, `update`, `delete`

**Permission Format:**

-   **2-part:** `module.feature` - Defaults to `read` action
-   **3-part:** `module.feature.action` OR `module.feature.subfeature` (defaults to `read`)
-   **4-part:** `module.feature.subfeature.action`
-   **Wildcard:** `module.any` - Check any feature in the module

```blade
<!-- Defaults to 'read' action -->
@canAccess('blog.posts')
    <div>View posts list</div>
@endcanAccess

<!-- Check any feature in auth module -->
@canAccess('auth.any')
    <a href="{{ route('backend.auth.settings.index') }}">Auth Settings</a>
@endcanAccess
```

### Negation

Use Laravel's `@unless` for negation, or the PascalCase `@unless<Name>` alias (closes with the same `@end<Name>` tag as the positive form):

```blade
@unless(has_permission('blog.posts.delete'))
    <p>You don't have permission to delete posts.</p>
@endunless

@unlessCanAccess('blog.posts.delete')
    <p>You don't have permission to delete posts.</p>
@endCanAccess
```

### @hasDirectPermission

Check if a permission is granted by a direct user-level allow grant specifically — not by a role. Useful for admin/audit screens that need to show *why* a user has access (e.g. the direct-permissions management UI itself), not for ordinary page gating (use `@canAccess` for that).

```blade
@hasDirectPermission('blog.posts.delete')
    <span class="badge badge-info">Granted directly</span>
@endHasDirectPermission
```

### @isDenied

Check if a permission is explicitly blocked by a direct deny rule, as opposed to simply never having been granted. A deny rule always overrides role grants and direct allow grants.

```blade
@isDenied('blog.posts.delete')
    <span class="badge badge-danger">Explicitly blocked</span>
@endIsDenied
```

---

## Role Directives

### @hasRole

Check if the authenticated user has a specific role.

```blade
@hasRole('admin')
    <a href="{{ route('settings') }}">Admin Settings</a>
@endhasRole

@hasRole('editor')
    <div class="editor-toolbar">
        <!-- Editor-specific tools -->
    </div>
@endhasRole
```

**Syntax:** `@hasRole('role-slug')` or `@hasRole(roleId)`

Accepts either role slug (string) or role ID (integer).

### Negation

```blade
@unless(has_role('admin'))
    <p>Admin access required.</p>
@endunless

@unlessHasRole('admin')
    <p>Admin access required.</p>
@endHasRole
```

### @hasAnyRole

Check if the authenticated user has any of several roles (pipe-separated OR).

```blade
@hasAnyRole('admin|editor')
    <div class="editor-toolbar">
        <!-- Visible to admins and editors -->
    </div>
@endHasAnyRole
```

**Syntax:** `@hasAnyRole('role-a|role-b|role-c')`

---

## User Status Directives

### @isDev

Check if the authenticated user is a developer/superuser (role level 0).

```blade
@isDev
    <div class="dev-toolbar">
        <a href="{{ backend_route('system.config') }}">System Config</a>
        <a href="{{ backend_route('logs') }}">System Logs</a>
    </div>
@endisDev
```

Dev users have full access to all permissions and cannot be banned or deleted.

### @impersonating

True while a dev is impersonating another user (see `ImpersonationService`). Use `@unlessimpersonating` to hide things that must not be reachable during impersonation, such as account-settings links.

```blade
@unlessimpersonating
    <a href="{{ route('auth.profile.edit') }}">Edit Profile</a>
@endimpersonating
```

The `<x-synauth::impersonation-banner />` component uses it to show the "Stop impersonating" banner.

### @isActive

Check if the authenticated user's status is active.

```blade
@isActive
    <p>Your account is active.</p>
@endisActive
```

### @isBanned

Check if the authenticated user is banned.

```blade
@isBanned
    <div class="alert alert-danger">
        Your account has been banned. Please contact support.
    </div>
@endisBanned
```

### @isBlocked

Check if the authenticated user is temporarily blocked (failed login attempts).

```blade
@isBlocked
    <div class="alert alert-warning">
        Your account is temporarily blocked until {{ Auth::user()->blocked_until }}.
    </div>
@endisBlocked
```

### @emailVerified

Check if the authenticated user's email is verified.

```blade
@emailVerified
    <p>Email verified ✓</p>
@else
    <a href="{{ route('verification.notice') }}">Verify your email</a>
@endemailVerified
```

### @has2FA

Check if the authenticated user has two-factor authentication enabled.

```blade
@has2FA
    <span class="badge badge-success">2FA Enabled</span>
@else
    <a href="{{ backend_route('2fa.settings') }}">Enable 2FA</a>
@endhas2FA
```

---

## Helper Functions

All directives use helper functions that you can also use in your PHP code:

```php
// Permission check - simplified API (single parameter)
has_permission('blog.posts.create'); // bool
has_permission('blog.posts.categories.update'); // bool
has_permission('blog.posts'); // Defaults to 'read' action

// Alias for has_permission (more readable)
can_access('blog.posts.delete'); // bool

// Role check
has_role('admin'); // bool
has_role(1); // By role ID

// User status
is_dev(); // bool
is_admin(); // bool (shortcut for has_role('admin'))

// Get authenticated user
auth_user(); // VmEngine\SynAuth\Models\User|null

// Using User model methods directly
Auth::user()->can('blog.posts.create'); // bool
Auth::user()->hasRole('admin'); // bool
Auth::user()->isDev(); // bool
```

---

## Combining Directives

You can combine multiple directives for complex authorization:

```blade
@isDev
    <!-- Dev sees everything -->
    <div>Full access</div>
@elseif(hasRole('admin'))
    <!-- Admin sees admin panel -->
    <div>Admin panel</div>
@elseif(canAccess('blog.posts.create'))
    <!-- User with post creation permission -->
    <div>Create posts</div>
@else
    <!-- Everyone else -->
    <div>Read-only access</div>
@endif
```

Or use logical operators:

```blade
@if(is_dev() || has_role('admin'))
    <a href="{{ backend_route('users.index') }}">Manage Users</a>
@endif

@if(has_permission('blog.posts.update') && Auth::user()->isActive())
    <button>Edit Post</button>
@endif
```

---

## Guest Checks

All directives return `false` when user is not authenticated. Use `@guest` and `@auth` for guest-specific logic:

```blade
@guest
    <a href="{{ route('login') }}">Login</a>
@endguest

@auth
    @canAccess('blog.posts')
        <a href="{{ route('blog.posts.index') }}">My Posts</a>
    @endcanAccess
@endauth
```

---

## Best Practices

1. **Use directives for UI conditionals** - They're cleaner than helper functions in views
2. **Check permissions at controller level too** - Directives are for UI only, not security
3. **Use @isDev sparingly** - Create specific permissions instead of dev-only features
4. **Cache permission checks** - For heavy pages, consider eager loading roles/permissions
5. **Test authorization** - Write tests to verify permission checks work correctly

---

## Examples

### Navigation Menu

```blade
<nav>
    @auth
        <a href="{{ route('dashboard') }}">Dashboard</a>

        @canAccess('blog.posts')
            <a href="{{ route('blog.posts.index') }}">Posts</a>
        @endcanAccess

        @canAccess('blog.posts.create')
            <a href="{{ route('blog.posts.create') }}">New Post</a>
        @endcanAccess

        @hasRole('admin')
            <a href="{{ route('backend.users.index') }}">Users</a>
            <a href="{{ route('backend.roles.index') }}">Roles</a>
        @endhasRole

        @isDev
            <a href="{{ route('backend.system') }}">System</a>
        @endisDev
    @endauth
</nav>
```

### Post Actions

```blade
<div class="post-actions">
    @canAccess('blog.posts.update')
        <a href="{{ route('blog.posts.edit', $post) }}">Edit</a>
    @endcanAccess

    @canAccess('blog.posts.delete')
        <button wire:click="delete({{ $post->id }})">Delete</button>
    @endcanAccess
</div>
```

### User Profile

```blade
<div class="user-profile">
    <h1>{{ Auth::user()->name }}</h1>

    @isActive
        <span class="badge badge-success">Active</span>
    @endisActive

    @isBanned
        <span class="badge badge-danger">Banned</span>
    @endisBanned

    @emailVerified
        <span class="badge badge-info">Email Verified</span>
    @else
        <a href="{{ route('verification.notice') }}" class="btn btn-warning">
            Verify Email
        </a>
    @endemailVerified

    @has2FA
        <span class="badge badge-success">2FA Enabled</span>
    @endhas2FA
</div>
```

---

## Related Documentation

-   [Usage Guide](USAGE.md) - Complete usage documentation
-   [API Reference](API.md) - Full API documentation
-   [Quick Reference](QUICK_REFERENCE.md) - Quick lookup guide
