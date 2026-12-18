<div
    class="relative overflow-y-auto"
    x-data="{ pageName: @js(__('synauth::roles.edit_title')), isHome: false }"
>
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Dev Role Warning -->
    @if ($isDevRole)
        <x-synapse-alert
            type="warning"
            icon="ph ph-crown"
            :title="__('synauth::roles.info.dev_role_warning_title')"
            :message="__('synauth::roles.info.dev_role_warning_message')"
            :dismissible="false"
            class="mb-6"
        />
    @endif

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 mb-16">
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::roles.form.role_information') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Name -->
                    <div class="form-box required">
                        <label for="name">{{ __('synauth::roles.form.name') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('name') has-error @enderror"
                                id="name"
                                name="name"
                                type="text"
                                placeholder="{{ __('synauth::roles.form.name_placeholder') }}"
                                wire:model.live.debounce.300ms="name"
                                @if ($isDevRole) disabled @endif
                            >
                        </div>
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Slug -->
                    <div class="form-box required">
                        <label for="slug">{{ __('synauth::roles.form.slug') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input font-mono @error('slug') has-error @enderror"
                                id="slug"
                                name="slug"
                                type="text"
                                placeholder="{{ __('synauth::roles.form.slug_placeholder') }}"
                                wire:model="slug"
                                @if ($isDevRole) disabled @endif
                            >
                        </div>
                        @error('slug')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                {{ __('synauth::roles.form.slug_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Level -->
                    <div class="form-box required">
                        <label for="level">{{ __('synauth::roles.form.level') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('level') has-error @enderror"
                                id="level"
                                name="level"
                                type="number"
                                min="{{ $isDevRole ? 0 : 1 }}"
                                max="999"
                                wire:model="level"
                                @if ($isDevRole) disabled @endif
                            >
                        </div>
                        @error('level')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                {{ __('synauth::roles.form.level_help') }}
                            </p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::roles.form.based_on') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Based On -->
                    <div class="form-box">
                        <label>{{ __('synauth::roles.form.based_on') }}</label>
                        <x-synapse-adv-select
                            wire-model="based_on_id"
                            :options="$roleOptions"
                            :disabled="$isDevRole"
                        />
                        @error('based_on_id')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                {{ __('synauth::roles.form.based_on_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Description -->
                    <div class="form-box">
                        <label for="description">{{ __('synauth::roles.form.description') }}</label>
                        <div class="input-group">
                            <textarea
                                class="form-input @error('description') has-error @enderror"
                                id="description"
                                name="description"
                                rows="6"
                                placeholder="{{ __('synauth::roles.form.description_placeholder') }}"
                                wire:model="description"
                            ></textarea>
                        </div>
                        @error('description')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Info Box -->
                    @if ($userCount > 0)
                        <x-synapse-alert
                            type="info"
                            icon="ph ph-users"
                            :title="__('synauth::roles.info.active_role_title')"
                            :message="__('synauth::roles.info.active_role_message', ['count' => $userCount])"
                            :dismissible="false"
                        />
                    @endif
                </div>
            </div>

            {{-- Access Control --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::roles.form.access_control') }}</h3>
                </div>
                <div class="card-body space-y-4">
                    @if ($isDevRole)
                        <x-synapse-alert
                            type="warning"
                            :message="__('synauth::roles.info.dev_access_locked')"
                            :dismissible="false"
                        />
                    @endif
                    <div
                        class="form-box"
                        @if ($isDevRole) style="opacity: 0.6; pointer-events: none;" @endif
                    >
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <label
                                    class="text-sm font-medium">{{ __('synauth::roles.form.can_access_frontend') }}</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    {{ __('synauth::roles.form.can_access_frontend_help') }}
                                </p>
                            </div>
                            <x-synapse-toggler
                                wire:model="can_access_frontend"
                                id="can_access_frontend"
                                name="can_access_frontend"
                                activeColor="blue"
                            />
                        </div>
                    </div>
                    <div
                        class="form-box"
                        @if ($isDevRole) style="opacity: 0.6; pointer-events: none;" @endif
                    >
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <label
                                    class="text-sm font-medium">{{ __('synauth::roles.form.can_access_backend') }}</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    {{ __('synauth::roles.form.can_access_backend_help') }}
                                </p>
                            </div>
                            <x-synapse-toggler
                                wire:model="can_access_backend"
                                id="can_access_backend"
                                name="can_access_backend"
                                activeColor="green"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fixed Action Buttons -->
    <div class="card fixed bottom-0 right-0 z-9 m-5 shadow-gray-700">
        <div class="flex gap-2">
            <button
                class="btn primary mr-2"
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span
                    wire:loading.remove
                    wire:target="save"
                >
                    <span class="ph ph-floppy-disk"></span> {{ __('synauth::roles.buttons.save') }}
                </span>
                <span
                    wire:loading
                    wire:target="save"
                >
                    <span class="ph ph-spinner-gap syn-spin"></span> {{ __('synauth::roles.buttons.saving') }}
                </span>
            </button>
            @if (!$role->isDev())
                <a
                    class="btn secondary mr-2"
                    href="{{ backend_route('auth.roles.permissions', ['role' => $role->id]) }}"
                    wire:navigate
                >
                    <span class="ph ph-key"></span> {{ __('synauth::roles.buttons.manage_permissions') }}
                </a>
            @endif
            <button
                class="btn"
                type="button"
                wire:click="cancel"
                wire:loading.attr="disabled"
            >
                {{ __('synauth::roles.buttons.cancel') }}
            </button>
        </div>
    </div>
</div>
