<div
    class="relative overflow-y-auto"
    x-data="authRolePermissions()"
>
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Info Box -->
    <div class="card mb-6">
        <div class="card-body">
            <div class="flex gap-3">
                <div class="bg-primary/10 flex h-12 w-12 items-center justify-center rounded-full">
                    @if ($role->level === 0)
                        <span class="ph ph-crown text-warning text-xl"></span>
                    @else
                        <span class="ph ph-shield-check text-primary text-xl"></span>
                    @endif
                </div>
                <div class="flex-1">
                    <h3 class="mb-1 text-lg font-semibold text-gray-800 dark:text-white/90">
                        {{ $role->name }}
                        <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                            ({{ __('synauth::roles.table.level') }} {{ $role->level }})
                        </span>
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        @if ($userCount > 0)
                            {!! __('synauth::roles.permissions.assigned_to', ['count' => $userCount]) !!}
                        @else
                            {{ __('synauth::roles.permissions.not_assigned') }}
                        @endif
                        @if ($role->description)
                            <br>{{ $role->description }}
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Permissions by Module -->
    <div class="mb-20 space-y-6">
        @forelse ($moduleAcl as $moduleId => $features)
            <div
                class="card"
                wire:key="module-{{ $moduleId }}"
            >
                <div class="card-header">
                    <div class="flex w-full items-center justify-between">
                        <h3 class="card-title">
                            <span
                                class="{{ config('synapps.modules.' . $moduleId . '.acl_icon', 'ph ph-cube') }} mr-2"
                            ></span>
                            {{ __('synauth::roles.permissions.module_title', ['module' => ucfirst($moduleId)]) }}
                        </h3>
                        <label class="group flex cursor-pointer items-center gap-2">
                            <input
                                class="form-checkbox"
                                type="checkbox"
                                x-bind:checked="isModuleAllChecked('{{ $moduleId }}')"
                                @change="toggleAllInModule('{{ $moduleId }}')"
                                @disabled(! auth()->user()->can('auth.permissions.update'))
                            >
                            <span class="group-hover:text-primary text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('synauth::roles.permissions.select_all') }}
                            </span>
                        </label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="max-w-full overflow-x-auto">
                        <table class="datatable min-w-full">
                            <thead>
                                <tr>
                                    <th>
                                        <p>{{ __('synauth::roles.permissions.feature') }}</p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>
                                            <span class="ph ph-plus mr-1"></span>
                                            {{ __('synauth::roles.permissions.create') }}
                                        </p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>
                                            <span class="ph ph-eye mr-1"></span>
                                            {{ __('synauth::roles.permissions.read') }}
                                        </p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>
                                            <span class="ph ph-pencil-simple mr-1"></span>
                                            {{ __('synauth::roles.permissions.update') }}
                                        </p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>
                                            <span class="ph ph-trash mr-1"></span>
                                            {{ __('synauth::roles.permissions.delete') }}
                                        </p>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($features as $featureSlug => $featureData)
                                    @php
                                        $key = $moduleId . '.' . $featureSlug;
                                    @endphp
                                    <tr wire:key="feature-{{ $moduleId }}-{{ $featureSlug }}">
                                        <td>
                                            <p class="font-medium">
                                                {{ isset($featureData['label']) ? synav()->translate($featureData['label']) : ucfirst($featureSlug) }}
                                            </p>
                                        </td>
                                        <td class="text-center">
                                            @if ($featureData['create'] ?? false)
                                                <input
                                                    class="form-checkbox"
                                                    type="checkbox"
                                                    x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}', null,
                                                        'create')"
                                                    @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', null, 'create')"
                                                    @disabled(! auth()->user()->can('auth.permissions.update'))
                                                >
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($featureData['read'] ?? false)
                                                <input
                                                    class="form-checkbox"
                                                    type="checkbox"
                                                    x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}', null,
                                                        'read')"
                                                    @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', null, 'read')"
                                                    @disabled(! auth()->user()->can('auth.permissions.update'))
                                                >
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($featureData['update'] ?? false)
                                                <input
                                                    class="form-checkbox"
                                                    type="checkbox"
                                                    x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}', null,
                                                        'update')"
                                                    @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', null, 'update')"
                                                    @disabled(! auth()->user()->can('auth.permissions.update'))
                                                >
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($featureData['delete'] ?? false)
                                                <input
                                                    class="form-checkbox"
                                                    type="checkbox"
                                                    x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}', null,
                                                        'delete')"
                                                    @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', null, 'delete')"
                                                    @disabled(! auth()->user()->can('auth.permissions.update'))
                                                >
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                    </tr>

                                    {{-- Sub-features --}}
                                    @if (isset($featureData['sub']) && is_array($featureData['sub']))
                                        @foreach ($featureData['sub'] as $subFeatureSlug => $subFeatureData)
                                            @php
                                                $subKey = $moduleId . '.' . $featureSlug . '.' . $subFeatureSlug;
                                            @endphp
                                            <tr
                                                class="bg-gray-50 dark:bg-gray-800/50"
                                                wire:key="sub-{{ $moduleId }}-{{ $featureSlug }}-{{ $subFeatureSlug }}"
                                            >
                                                <td>
                                                    <p class="pl-6 text-sm text-gray-600 dark:text-gray-400">
                                                        <span class="ph ph-arrow-bend-down-right mr-2 text-xs"></span>
                                                        {{ isset($subFeatureData['label']) ? synav()->translate($subFeatureData['label']) : ucfirst($subFeatureSlug) }}
                                                    </p>
                                                </td>
                                                <td class="text-center">
                                                    @if ($subFeatureData['create'] ?? false)
                                                        <input
                                                            class="form-checkbox"
                                                            type="checkbox"
                                                            x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}',
                                                                '{{ $subFeatureSlug }}', 'create')"
                                                            @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', '{{ $subFeatureSlug }}', 'create')"
                                                            @disabled(! auth()->user()->can('auth.permissions.update'))
                                                        >
                                                    @else
                                                        <span class="text-gray-400">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if ($subFeatureData['read'] ?? false)
                                                        <input
                                                            class="form-checkbox"
                                                            type="checkbox"
                                                            x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}',
                                                                '{{ $subFeatureSlug }}', 'read')"
                                                            @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', '{{ $subFeatureSlug }}', 'read')"
                                                            @disabled(! auth()->user()->can('auth.permissions.update'))
                                                        >
                                                    @else
                                                        <span class="text-gray-400">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if ($subFeatureData['update'] ?? false)
                                                        <input
                                                            class="form-checkbox"
                                                            type="checkbox"
                                                            x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}',
                                                                '{{ $subFeatureSlug }}', 'update')"
                                                            @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', '{{ $subFeatureSlug }}', 'update')"
                                                            @disabled(! auth()->user()->can('auth.permissions.update'))
                                                        >
                                                    @else
                                                        <span class="text-gray-400">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if ($subFeatureData['delete'] ?? false)
                                                        <input
                                                            class="form-checkbox"
                                                            type="checkbox"
                                                            x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}',
                                                                '{{ $subFeatureSlug }}', 'delete')"
                                                            @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', '{{ $subFeatureSlug }}', 'delete')"
                                                            @disabled(! auth()->user()->can('auth.permissions.update'))
                                                        >
                                                    @else
                                                        <span class="text-gray-400">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body py-12 text-center">
                    <span class="ph ph-shield-check mb-4 text-6xl text-gray-300 dark:text-gray-600"></span>
                    <p class="text-gray-500 dark:text-gray-400">
                        {{ __('synauth::roles.permissions.no_modules') }}
                    </p>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Fixed Action Buttons -->
    <div class="card z-9 fixed bottom-0 right-0 m-5 shadow-gray-700">
        <div class="flex gap-2">
            @canAccess('auth.permissions.update')
            <button
                class="btn primary mr-2"
                type="button"
                @click="savePermissions()"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span
                    wire:loading.remove
                    wire:target="save"
                >
                    <span class="ph ph-floppy-disk"></span>
                    {{ __('synauth::roles.buttons.save_permissions') }}
                </span>
                <span
                    wire:loading
                    wire:target="save"
                >
                    <span class="ph ph-spinner-gap syn-spin"></span> {{ __('synauth::roles.buttons.saving') }}
                </span>
            </button>
            @endCanAccess
            <button
                class="btn secondary"
                type="button"
                wire:click="cancel"
                wire:loading.attr="disabled"
            >
                {{ __('synauth::roles.buttons.cancel') }}
            </button>
        </div>
    </div>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
        Alpine.data('authRolePermissions', () => ({
            pageName: '{{ __('synauth::roles.permissions.title', ['name' => $role->name]) }}',
            isHome: false,
            permissions: @js((object) $permissions),
            moduleAcl: @js($moduleAcl),

            // JSON is not reachable from CSP-mode attribute expressions.
            savePermissions() {
                this.$wire.save(JSON.parse(JSON.stringify(this.permissions)));
            },

            togglePermission(module, feature, subFeature, action) {
                const key = subFeature ?
                    `${module}.${feature}.${subFeature}` :
                    `${module}.${feature}`;

                if (!this.permissions[key]) {
                    this.permissions[key] = {
                        create: false,
                        read: false,
                        update: false,
                        delete: false
                    };
                }

                this.permissions[key][action] = !this.permissions[key][action];
            },

            isChecked(module, feature, subFeature, action) {
                const key = subFeature ?
                    `${module}.${feature}.${subFeature}` :
                    `${module}.${feature}`;
                return this.permissions[key]?.[action] ?? false;
            },

            toggleAllInModule(module) {
                const moduleFeatures = this.getModuleFeatures(module);
                const allChecked = this.isModuleAllChecked(module);

                moduleFeatures.forEach(({
                    key
                }) => {
                    if (!this.permissions[key]) {
                        this.permissions[key] = {
                            create: false,
                            read: false,
                            update: false,
                            delete: false
                        };
                    }

                    ['create', 'read', 'update', 'delete'].forEach(action => {
                        this.permissions[key][action] = !allChecked;
                    });
                });
            },

            isModuleAllChecked(module) {
                const moduleFeatures = this.getModuleFeatures(module);
                if (moduleFeatures.length === 0) return false;

                return moduleFeatures.every(({
                    key
                }) => {
                    const perms = this.permissions[key];
                    return perms && (perms.create || perms.read || perms.update || perms.delete);
                });
            },

            getModuleFeatures(module) {
                const features = [];
                const moduleDef = this.moduleAcl[module];
                if (!moduleDef) return features;

                Object.keys(moduleDef).forEach(featureSlug => {
                    features.push({
                        key: `${module}.${featureSlug}`
                    });
                    const featureData = moduleDef[featureSlug];
                    if (featureData.sub) {
                        Object.keys(featureData.sub).forEach(subSlug => {
                            features.push({
                                key: `${module}.${featureSlug}.${subSlug}`
                            });
                        });
                    }
                });
                return features;
            },
        }));
        };
    document.addEventListener('alpine:init', register);
    if (window.Alpine) {
        register();
    }
    })();
</script>
