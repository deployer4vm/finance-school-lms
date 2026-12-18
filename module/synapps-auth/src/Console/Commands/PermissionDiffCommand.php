<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;

use function Laravel\Prompts\multiselect;

class PermissionDiffCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'synauth:permission-diff
                            {role : Role slug or ID to diff against its based-on parent}
                            {--all : Apply every parent-to-child gap without prompting}
                            {--dry-run : Only display the diff, apply nothing}';

    /**
     * The console command description.
     */
    protected $description = "Diff a role's permissions against its based-on parent and optionally sync selected gaps";

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $identifier = (string) $this->argument('role');
        $role = $this->resolveRole($identifier);

        if ($role === null) {
            $this->error("Role \"{$identifier}\" not found.");

            return self::FAILURE;
        }

        if ($role->based_on_id === null) {
            $this->error("Role \"{$role->name}\" has no based-on parent role to diff against.");

            return self::FAILURE;
        }

        $parent = Role::find($role->based_on_id);

        if ($parent === null) {
            // Defensive only: based_on_id is a FK with onDelete('set null'), so this
            // shouldn't be reachable in practice.
            $this->error("Role \"{$role->name}\"'s based-on parent (id {$role->based_on_id}) no longer exists.");

            return self::FAILURE;
        }

        $parentPermissions = $this->keyedPermissions($parent);
        $childPermissions = $this->keyedPermissions($role);

        $gaps = [];
        $extras = [];

        foreach ($parentPermissions as $key => $parentRow) {
            $childRow = $childPermissions[$key] ?? null;

            if ($childRow === null || ! $this->sameRow($parentRow, $childRow)) {
                $gaps[$key] = $parentRow;
            }
        }

        foreach ($childPermissions as $key => $childRow) {
            if (! isset($parentPermissions[$key])) {
                $extras[$key] = $childRow;
            }
        }

        if ($gaps === [] && $extras === []) {
            $this->info("Role \"{$role->name}\" is already in sync with parent \"{$parent->name}\".");

            return self::SUCCESS;
        }

        if ($gaps !== []) {
            $this->line("Gaps (present on parent \"{$parent->name}\", missing or different on \"{$role->name}\"):");
            $this->table(
                ['Feature', 'Parent C R U D', 'Child C R U D'],
                collect($gaps)->map(fn (RolePermission $parentRow, string $key) => [
                    $key,
                    $this->actionsSummary($parentRow),
                    isset($childPermissions[$key]) ? $this->actionsSummary($childPermissions[$key]) : '— missing —',
                ])->values()->all(),
            );
        }

        if ($extras !== []) {
            $this->newLine();
            $this->line("Child-specific (present on \"{$role->name}\" only, not from parent \"{$parent->name}\"):");
            $this->table(
                ['Feature', 'Child C R U D'],
                collect($extras)->map(fn (RolePermission $childRow, string $key) => [$key, $this->actionsSummary($childRow)])->values()->all(),
            );
        }

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        if ($gaps === []) {
            $this->newLine();
            $this->info('No gaps to apply.');

            return self::SUCCESS;
        }

        // Options are a plain list of keys (no "(C R U D)" label like the table above) so
        // Artisan's expectsChoice() test helper compares against getAutocompleterValues()
        // rather than getChoices() — an associative [key => label] array made two of the
        // interactive tests fail on option-list mismatches. The gaps table already showed
        // each key's C/R/U/D flags immediately above this prompt.
        $keysToApply = $this->option('all')
            ? array_keys($gaps)
            : multiselect(
                label: 'Select which permissions to copy from the parent',
                options: array_keys($gaps),
            );

        if ($keysToApply === []) {
            $this->info('No changes selected.');

            return self::SUCCESS;
        }

        $applied = [];

        DB::transaction(function () use ($keysToApply, $gaps, $role, &$applied) {
            foreach ($keysToApply as $key) {
                $key = (string) $key;

                if (! isset($gaps[$key])) {
                    continue;
                }

                $parentRow = $gaps[$key];
                [$module, $feature, $subFeature] = $this->splitKey($key);

                RolePermission::updateOrCreate(
                    [
                        'role_id' => $role->id,
                        'module_slug' => $module,
                        'feature_slug' => $feature,
                        'sub_feature_slug' => $subFeature,
                    ],
                    [
                        'can_create' => $parentRow->can_create,
                        'can_read' => $parentRow->can_read,
                        'can_update' => $parentRow->can_update,
                        'can_delete' => $parentRow->can_delete,
                        'condition' => $parentRow->condition,
                    ],
                );

                $applied[] = $key;
            }
        });

        // No SynAuth::logActivity() here: user_activities.user_id is a hard NOT NULL FK
        // and this command runs from the CLI with no authenticated user to attribute the
        // change to. The console output below (and the operator's own shell history) is
        // this action's audit trail instead.
        $this->newLine();
        $this->info('Applied '.count($applied)." permission(s) to role \"{$role->name}\" from parent \"{$parent->name}\": ".implode(', ', $applied));

        return self::SUCCESS;
    }

    /**
     * Resolve a role by numeric ID or slug.
     */
    protected function resolveRole(string $identifier): ?Role
    {
        if (is_numeric($identifier)) {
            return Role::find((int) $identifier);
        }

        return Role::where('slug', $identifier)->first();
    }

    /**
     * Get this role's permissions keyed by "module.feature[.subFeature]".
     *
     * @return array<string, RolePermission>
     */
    protected function keyedPermissions(Role $role): array
    {
        return RolePermission::where('role_id', $role->id)->get()
            ->mapWithKeys(fn (RolePermission $p) => [$this->permissionKey($p) => $p])
            ->all();
    }

    protected function permissionKey(RolePermission $permission): string
    {
        return $permission->sub_feature_slug
            ? "{$permission->module_slug}.{$permission->feature_slug}.{$permission->sub_feature_slug}"
            : "{$permission->module_slug}.{$permission->feature_slug}";
    }

    /**
     * @return array{0: string, 1: string, 2: string|null}
     */
    protected function splitKey(string $key): array
    {
        $parts = explode('.', $key, 3);

        return [$parts[0], $parts[1], $parts[2] ?? null];
    }

    protected function sameRow(RolePermission $a, RolePermission $b): bool
    {
        return $a->can_create === $b->can_create
            && $a->can_read === $b->can_read
            && $a->can_update === $b->can_update
            && $a->can_delete === $b->can_delete
            && $a->condition === $b->condition;
    }

    protected function actionsSummary(RolePermission $permission): string
    {
        return implode(' ', [
            $permission->can_create ? 'C' : '-',
            $permission->can_read ? 'R' : '-',
            $permission->can_update ? 'U' : '-',
            $permission->can_delete ? 'D' : '-',
        ]);
    }
}
