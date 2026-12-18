---
paths:
  - 'packages/synmod-pm/resources/views/**'
---

# Synmod Pm Resources Views

## Migrate project-detail quick-stats to x-synapse-stat-tile
`packages/synapse` ships `<x-synapse-stat-tile>` (icon square + label/value, or `:bordered="false"` flat gray-50 style with a slot for badges/progress bars), but `packages/synmod-pm/resources/views/components/project/project-detail/project-detail.blade.php:29-72` still hand-rolls its 4 "Quick Stats" cards (`rounded-lg bg-gray-50 p-4`): Status (badge in slot), Progress (value + progress-bar slot), Priority (badge in slot), Budget Status (plain value).

Migrate opportunistically when touching this file:
```blade
<x-synapse-stat-tile label="{{ __('pm::project.status') }}" :bordered="false">
    <span class="bg-{{ $statusColor }}-100 text-{{ $statusColor }}-800 dark:bg-{{ $statusColor }}-900/30 dark:text-{{ $statusColor }}-300 inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-sm font-medium">
        {{ $project->status ? $project->status->label() : '-' }}
    </span>
</x-synapse-stat-tile>

<x-synapse-stat-tile label="{{ __('pm::project.progress') }}" value="{{ $project->progress }}%" :bordered="false">
    <div class="mt-2 h-2.5 w-full rounded-full bg-gray-200 dark:bg-gray-700">
        <div class="h-2.5 rounded-full bg-blue-600" style="width: {{ $project->progress }}%"></div>
    </div>
</x-synapse-stat-tile>

<x-synapse-stat-tile label="{{ __('pm::project.budget_status') }}" value="Rp {{ number_format($project->nominal ?? 0, 0, ',', '.') }}" :bordered="false" />
```
