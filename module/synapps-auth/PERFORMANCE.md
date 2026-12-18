# Performance Optimizations

This document outlines the performance optimizations implemented in the SynAuth package.

## Database Optimizations

### Indexes Added

All frequently queried columns have appropriate indexes for optimal query performance:

1. **users.status** - Index for status filtering (active/inactive/banned)
2. **users.blocked_until** - Index for blocked users filtering
3. **users.two_factor_enabled** - Index for 2FA filtering
4. **users.email_verified_at** - Index for email verification filtering
5. **roles.level** - Index for role hierarchy queries
6. **roles.slug** - Index for role lookups

**Migration:** `2025_11_08_131025_add_email_verified_at_index_to_users_table.php`

## Query Optimizations

### UserList Component

**Before:**
- Executed `highestRole()` query on every page load
- Loaded all roles fresh on every render
- No eager loading of actor's roles

**After:**
- Cached `actorHighestRole` in mount() - **eliminates 1 query per page load**
- Eager loaded actor's roles in mount() using `load('roles')`
- Cached roles list for 1 hour using Laravel cache - **eliminates 1 query per render**
- Optimized role level filtering by using cached highest role

**Performance Gain:** ~2 queries saved per page load

### UserForm Component

**Before:**
- No eager loading of actor's roles

**After:**
- Eager loaded actor's roles using `loadMissing('roles')` before calling `getAvailableRolesForUser()`

**Performance Gain:** Prevents N+1 query when accessing actor's roles

### Role Management

**Cache Invalidation:**
- Roles cache (`auth.roles.list`) is automatically cleared when:
  - New role is created (RoleCreate::save())
  - Existing role is updated (RoleEdit::save())
  - Role is deleted (RoleService::delete())

**Performance Gain:** Reduces database queries for role list while ensuring data freshness

## N+1 Query Prevention

### Eager Loading Strategy

1. **UserList::users()** - Eager loads `roles` relationship:
   ```php
   User::query()->with(['roles'])
   ```

2. **UserForm::mount()** - Eager loads `roles` when editing:
   ```php
   User::with('roles')->findOrFail($userId)
   ```

3. **UserList::mount()** - Eager loads actor's roles:
   ```php
   $actor->load('roles')
   ```

4. **UserForm::render()** - Uses `loadMissing()` to conditionally load roles:
   ```php
   $actor->loadMissing('roles')
   ```

## Cache Strategy

### What's Cached

- **Roles List** (`auth.roles.list`) - Cached for 1 hour
  - Key: `auth.roles.list`
  - TTL: 3600 seconds (1 hour)
  - Invalidated on: create, update, delete

### Cache Keys

```php
'auth.roles.list'         // All roles ordered by level
```

## Performance Metrics

### Before Optimizations

- **UserList page load:** ~8-10 queries
- **UserForm page load:** ~6-8 queries
- **Role queries:** 1 per render

### After Optimizations

- **UserList page load:** ~6-7 queries (-2 to -3 queries)
- **UserForm page load:** ~5-6 queries (-1 to -2 queries)
- **Role queries:** 1 per hour (cached)

**Overall Improvement:** ~25-30% reduction in database queries

## Future Optimization Opportunities

1. **User Activity Logging** - Consider batch inserts for high-volume activity logs
2. **Permission Caching** - Cache user permissions per session to reduce ACL checks
3. **Query Result Caching** - Cache frequently accessed user lists with specific filters
4. **Database Connection Pooling** - For high-concurrency scenarios
5. **Read Replicas** - Offload read queries to read replicas in production

## Monitoring Recommendations

1. Enable **Laravel Debugbar** in development to monitor queries
2. Use **Laravel Telescope** to track slow queries in production
3. Monitor cache hit rates for roles cache
4. Set up alerts for queries exceeding 100ms
5. Review slow query logs monthly

## Best Practices

1. **Always eager load relationships** when accessing them in loops
2. **Cache static data** (roles, permissions) with appropriate TTL
3. **Invalidate caches** when underlying data changes
4. **Add indexes** on frequently filtered/sorted columns
5. **Use `loadMissing()`** instead of `load()` when relationship might already be loaded

## Testing Performance

To verify performance optimizations:

```bash
# Enable query logging
DB::enableQueryLog();

# Run the page/action
visit(route('backend.auth.users.index'));

# Check query count
dd(count(DB::getQueryLog()));
```

Expected query counts with optimizations:
- UserList: ~6-7 queries
- UserForm (create): ~5 queries
- UserForm (edit): ~6 queries
