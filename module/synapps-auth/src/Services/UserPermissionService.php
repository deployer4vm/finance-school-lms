<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use VmEngine\SynAuth\Enums\PermissionType;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;

class UserPermissionService
{
    /**
     * Get all direct permission rows for a user.
     *
     * @return Collection<int, UserPermission>
     */
    public function getPermissionsForUser(User $user): Collection
    {
        return UserPermission::where('user_id', $user->id)->get();
    }

    /**
     * Check if $actor may edit $target's direct permissions.
     *
     * Mirrors RoleService::canEditPermissions(): non-dev actors may only edit
     * permissions for a strictly lower-privilege user (higher level number),
     * never their own or an equal/higher-privilege user's.
     */
    public function canEditPermissions(User $actor, User $target): bool
    {
        if ($actor->isDev()) {
            return true;
        }

        if ($target->isDev()) {
            return false;
        }

        $actorHighestRole = $actor->highestRole();
        $targetHighestRole = $target->highestRole();

        if (! $actorHighestRole || ! $targetHighestRole) {
            return false;
        }

        return $targetHighestRole->level > $actorHighestRole->level;
    }

    /**
     * Replace all of $target's direct permissions with $permissions.
     *
     * @param  array<string, array{type?: string, expires_at?: string|null, create?: bool, read?: bool, update?: bool, delete?: bool}>  $permissions
     *                                                                                                                                                Keyed by "module.feature" or "module.feature.subFeature".
     */
    public function syncPermissions(User $actor, User $target, array $permissions): void
    {
        $rows = [];
        $now = now();

        $existingConditions = UserPermission::where('user_id', $target->id)
            ->get(['module_slug', 'feature_slug', 'sub_feature_slug', 'condition'])
            ->mapWithKeys(fn (UserPermission $p) => [
                ($p->sub_feature_slug
                    ? "{$p->module_slug}.{$p->feature_slug}.{$p->sub_feature_slug}"
                    : "{$p->module_slug}.{$p->feature_slug}") => $p->condition,
            ])
            ->all();

        foreach ($permissions as $key => $data) {
            $parts = explode('.', $key);
            $module = $parts[0];
            $feature = $parts[1] ?? null;
            $subFeature = $parts[2] ?? null;

            if ($feature === null) {
                continue;
            }

            $create = (bool) ($data['create'] ?? false);
            $read = (bool) ($data['read'] ?? false);
            $update = (bool) ($data['update'] ?? false);
            $delete = (bool) ($data['delete'] ?? false);

            if (! $create && ! $read && ! $update && ! $delete) {
                continue;
            }

            $type = PermissionType::tryFrom((string) ($data['type'] ?? 'allow')) ?? PermissionType::Allow;
            $expiresAt = ! empty($data['expires_at']) ? Carbon::parse($data['expires_at']) : null;
            $existingCondition = $existingConditions[$key] ?? null;

            $rows[] = [
                'user_id' => $target->id,
                'type' => $type->value,
                'module_slug' => $module,
                'feature_slug' => $feature,
                'sub_feature_slug' => $subFeature,
                'expires_at' => $expiresAt,
                'condition' => $existingCondition !== null ? json_encode($existingCondition) : null,
                'can_create' => $create,
                'can_read' => $read,
                'can_update' => $update,
                'can_delete' => $delete,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $oldPermissions = UserPermission::where('user_id', $target->id)
            ->get(['type', 'module_slug', 'feature_slug', 'sub_feature_slug', 'expires_at', 'condition', 'can_create', 'can_read', 'can_update', 'can_delete'])
            ->map(fn (UserPermission $p) => $p->toArray())
            ->all();

        DB::transaction(function () use ($target, $rows) {
            UserPermission::where('user_id', $target->id)->delete();

            if ($rows !== []) {
                UserPermission::insert($rows);
            }
        });

        SynAuth::logActivity(
            $actor->id,
            'user.direct_permissions_updated',
            "Updated direct permissions for user: {$target->name} ({$target->email})",
            'auth.users',
            before: ['id' => $target->id, 'permissions' => $oldPermissions],
            after: ['id' => $target->id, 'permissions' => $rows],
        );
    }
}
