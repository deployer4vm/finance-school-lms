<div
    class="relative overflow-y-auto"
    x-data="authUserPermissions()"
>
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <div class="card mb-6">
        <div class="card-body">
            <div class="flex gap-3">
                <div class="bg-primary/10 flex h-12 w-12 items-center justify-center rounded-full">
                    <span class="ph ph-key text-primary text-xl"></span>
                </div>
                <div class="flex-1">
                    <h3 class="mb-1 text-lg font-semibold text-gray-800 dark:text-white/90">
                        {{ $targetUser->name }}
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('synauth::user_permissions.permissions.assigned_note', ['name' => $targetUser->name]) }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-20 space-y-6">
        @forelse ($moduleAcl as $moduleId => $features)
            <div
                class="card"
                wire:key="module-{{ $moduleId }}"
            >
                <div class="card-header">
                    <h3 class="card-title">
                        <span
                            class="{{ config('synapps.modules.' . $moduleId . '.acl_icon', 'ph ph-cube') }} mr-2"></span>
                        {{ __('synauth::user_permissions.permissions.module_title', ['module' => ucfirst($moduleId)]) }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="max-w-full overflow-x-auto">
                        <table class="datatable min-w-full">
                            <thead>
                                <tr>
                                    <th>
                                        <p>{{ __('synauth::user_permissions.permissions.feature') }}</p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>{{ __('synauth::user_permissions.permissions.mode') }}</p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>{{ __('synauth::user_permissions.permissions.expires') }}</p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>{{ __('synauth::user_permissions.permissions.create') }}</p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>{{ __('synauth::user_permissions.permissions.read') }}</p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>{{ __('synauth::user_permissions.permissions.update') }}</p>
                                    </th>
                                    <th class="w-2/12! text-center">
                                        <p>{{ __('synauth::user_permissions.permissions.delete') }}</p>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($features as $featureSlug => $featureData)
                                    @php $key = $moduleId . '.' . $featureSlug; @endphp
                                    <tr wire:key="feature-{{ $moduleId }}-{{ $featureSlug }}">
                                        <td>
                                            <p class="font-medium">
                                                {{ isset($featureData['label']) ? synav()->translate($featureData['label']) : ucfirst($featureSlug) }}
                                            </p>
                                        </td>
                                        <td class="text-center">
                                            <button
                                                class="btn xs"
                                                type="button"
                                                x-text="modeLabel('{{ $moduleId }}', '{{ $featureSlug }}', null)"
                                                @click="toggleMode('{{ $moduleId }}', '{{ $featureSlug }}', null)"
                                                @disabled(!auth()->user()->can('auth.permissions.update'))
                                            ></button>
                                        </td>
                                        <td class="text-center">
                                            <x-synapse-datepicker
                                                wire:model="expiresAt.{{ $moduleId }}__{{ $featureSlug }}"
                                                flatpickr='{"enableTime":true,"time_24hr":true,"dateFormat":"Y-m-d H:i"}'
                                                :disabled="! auth()->user()->can('auth.permissions.update')"
                                            />
                                        </td>
                                        @foreach (['create', 'read', 'update', 'delete'] as $action)
                                            <td class="text-center">
                                                @if ($featureData[$action] ?? false)
                                                    <input
                                                        class="form-checkbox"
                                                        type="checkbox"
                                                        x-bind:checked="isChecked('{{ $moduleId }}', '{{ $featureSlug }}', null,
                                                            '{{ $action }}')"
                                                        @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', null, '{{ $action }}')"
                                                        @disabled(!auth()->user()->can('auth.permissions.update'))
                                                    >
                                                @else
                                                    <span class="text-gray-400">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>

                                    @if (isset($featureData['sub']) && is_array($featureData['sub']))
                                        @foreach ($featureData['sub'] as $subFeatureSlug => $subFeatureData)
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
                                                    <button
                                                        class="btn xs"
                                                        type="button"
                                                        x-text="modeLabel('{{ $moduleId }}', '{{ $featureSlug }}', '{{ $subFeatureSlug }}')"
                                                        @click="toggleMode('{{ $moduleId }}', '{{ $featureSlug }}', '{{ $subFeatureSlug }}')"
                                                        @disabled(!auth()->user()->can('auth.permissions.update'))
                                                    ></button>
                                                </td>
                                                <td class="text-center">
                                                    <x-synapse-datepicker
                                                        wire:model="expiresAt.{{ $moduleId }}__{{ $featureSlug }}__{{ $subFeatureSlug }}"
                                                        flatpickr='{"enableTime":true,"time_24hr":true,"dateFormat":"Y-m-d H:i"}'
                                                        :disabled="! auth()->user()->can('auth.permissions.update')"
                                                    />
                                                </td>
                                                @foreach (['create', 'read', 'update', 'delete'] as $action)
                                                    <td class="text-center">
                                                        @if ($subFeatureData[$action] ?? false)
                                                            <input
                                                                class="form-checkbox"
                                                                type="checkbox"
                                                                x-bind:checked="isChecked('{{ $moduleId }}',
                                                                    '{{ $featureSlug }}',
                                                                    '{{ $subFeatureSlug }}', '{{ $action }}'
                                                                )"
                                                                @change="togglePermission('{{ $moduleId }}', '{{ $featureSlug }}', '{{ $subFeatureSlug }}', '{{ $action }}')"
                                                                @disabled(!auth()->user()->can('auth.permissions.update'))
                                                            >
                                                        @else
                                                            <span class="text-gray-400">-</span>
                                                        @endif
                                                    </td>
                                                @endforeach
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
                        {{ __('synauth::user_permissions.permissions.no_modules') }}
                    </p>
                </div>
            </div>
        @endforelse
    </div>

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
                    {{ __('synauth::user_permissions.buttons.save') }}
                </span>
                <span
                    wire:loading
                    wire:target="save"
                >
                    <span class="ph ph-spinner-gap syn-spin"></span>
                    {{ __('synauth::user_permissions.buttons.saving') }}
                </span>
            </button>
            @endCanAccess
            <button
                class="btn secondary"
                type="button"
                wire:click="cancel"
                wire:loading.attr="disabled"
            >
                {{ __('synauth::user_permissions.buttons.cancel') }}
            </button>
        </div>
    </div>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            Alpine.data('authUserPermissions', () => ({
                pageName: @js(__('synauth::user_permissions.title', ['name' => $targetUser->name])),
                isHome: false,
                permissions: @js((object) $permissions),
                moduleAcl: @js($moduleAcl),

                // JSON is not reachable from CSP-mode attribute expressions.
                savePermissions() {
                    this.$wire.save(JSON.parse(JSON.stringify(this.permissions)));
                },

                keyFor(module, feature, subFeature) {
                    return subFeature ? `${module}.${feature}.${subFeature}` :
                        `${module}.${feature}`;
                },

                ensureRow(module, feature, subFeature) {
                    const key = this.keyFor(module, feature, subFeature);
                    if (!this.permissions[key]) {
                        this.permissions[key] = {
                            type: 'allow',
                            create: false,
                            read: false,
                            update: false,
                            delete: false
                        };
                    }
                    return key;
                },

                togglePermission(module, feature, subFeature, action) {
                    const key = this.ensureRow(module, feature, subFeature);
                    this.permissions[key][action] = !this.permissions[key][action];
                },

                isChecked(module, feature, subFeature, action) {
                    const key = this.keyFor(module, feature, subFeature);
                    return this.permissions[key]?.[action] ?? false;
                },

                toggleMode(module, feature, subFeature) {
                    const key = this.ensureRow(module, feature, subFeature);
                    this.permissions[key].type = this.permissions[key].type === 'deny' ? 'allow' :
                        'deny';
                },

                modeLabel(module, feature, subFeature) {
                    const key = this.keyFor(module, feature, subFeature);
                    const mode = this.permissions[key]?.type ?? 'allow';
                    return mode === 'deny' ?
                        '{{ __('synauth::user_permissions.permissions.deny') }}' :
                        '{{ __('synauth::user_permissions.permissions.allow') }}';
                },
            }));
        };
        document.addEventListener('alpine:init', register);
        if (window.Alpine) {
            register();
        }
    })();
</script>
