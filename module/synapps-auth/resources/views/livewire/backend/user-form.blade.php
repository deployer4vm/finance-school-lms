<div
    class="relative overflow-y-auto"
    x-data="{ pageName: '{{ $isEditMode ? __('synauth::users.edit_user') : __('synauth::users.create_user') }}', isHome: false }"
>
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Dev User Warning -->
    @if ($isDevUser)
        <x-synapse-alert
            type="warning"
            icon="ph ph-crown"
            :title="__('synauth::users.info.dev_user_warning_title')"
            :message="__('synauth::users.info.dev_user_warning_message')"
            :dismissible="false"
            class="mb-6"
        />
    @endif

    <!-- Pending Invitation (edit mode) -->
    @if ($invitationExpiresAt)
        <x-synapse-alert
            class="mb-6"
            :type="$invitationExpiresAt->isPast() ? 'warning' : 'info'"
            icon="ph ph-envelope-simple"
            :title="__('synauth::invitations.pending_title')"
            :dismissible="false"
        >
            <p>
                {{ __('synauth::invitations.pending_sent', ['date' => $user->invited_at->isoFormat('LLL')]) }}
                {{ __($invitationExpiresAt->isPast() ? 'synauth::invitations.pending_expired' : 'synauth::invitations.pending_expires', ['date' => $invitationExpiresAt->isoFormat('LLL')]) }}
            </p>
            <button
                class="btn secondary mt-3"
                type="button"
                wire:click="resendInvitation"
                wire:loading.attr="disabled"
                wire:target="resendInvitation"
            >
                <span class="ph ph-paper-plane-tilt" aria-hidden="true"></span>
                {{ __('synauth::invitations.resend') }}
            </button>
        </x-synapse-alert>
    @endif

    <div class="mb-16 grid grid-cols-1 gap-6 sm:grid-cols-2">
        <!-- Left Column: User Information -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::users.form.user_information') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Name -->
                    <div class="form-box required">
                        <label for="name">{{ __('synauth::users.form.name') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('name') has-error @enderror"
                                id="name"
                                name="name"
                                type="text"
                                placeholder="{{ __('synauth::users.form.name_placeholder') }}"
                                wire:model="name"
                                @if ($isDevUser) disabled @endif
                            >
                        </div>
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div class="form-box required">
                        <label for="email">{{ __('synauth::users.form.email') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('email') has-error @enderror"
                                id="email"
                                name="email"
                                type="email"
                                placeholder="{{ __('synauth::users.form.email_placeholder') }}"
                                wire:model="email"
                                @if ($isDevUser) disabled @endif
                            >
                        </div>
                        @error('email')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Username (Conditional) -->
                    @php
                        $loginMode = config('synapps.auth.login_credential', 'email');
                        $usernameRequired = in_array($loginMode, ['username', 'both']);
                        $minLength = config('synapps.auth.username.min_length', 3);
                        $maxLength = config('synapps.auth.username.max_length', 20);
                    @endphp

                    @if ($usernameRequired)
                        <div class="form-box {{ $loginMode === 'username' ? 'required' : '' }}">
                            <label for="username">{{ __('synauth::users.form.username') }}</label>
                            <div class="input-group">
                                <input
                                    class="form-input @error('username') has-error @enderror"
                                    id="username"
                                    name="username"
                                    type="text"
                                    placeholder="{{ __('synauth::users.form.username_placeholder') }}"
                                    wire:model="username"
                                    @if ($isDevUser) disabled @endif
                                >
                            </div>
                            <p class="form-hint">
                                {{ __('synauth::users.form.username_help', ['min' => $minLength, 'max' => $maxLength]) }}
                            </p>
                            @error('username')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <!-- Invitation (create mode) -->
                    @if (!$isEditMode && config('synapps.auth.features.invitations', false))
                        <div class="form-box">
                            <label class="flex cursor-pointer items-center gap-2">
                                <input
                                    class="form-checkbox"
                                    id="invite_by_email"
                                    name="invite_by_email"
                                    type="checkbox"
                                    wire:model.live="inviteByEmail"
                                >
                                <span>{{ __('synauth::invitations.form.invite_by_email') }}</span>
                            </label>
                            <p class="ml-6 mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::invitations.form.invite_by_email_help', ['hours' => config('synapps.auth.invitations.expiry_hours', 48)]) }}
                            </p>
                        </div>
                    @endif

                    @if (!$this->sendsInvitation())
                    <!-- Password -->
                    <div class="form-box {{ !$isEditMode ? 'required' : '' }}">
                        <label for="password">
                            {{ __('synauth::users.form.password') }}
                            @if ($isEditMode)
                                <span
                                    class="text-xs text-gray-500 dark:text-gray-400">{{ __('synauth::users.form.password_optional') }}</span>
                            @endif
                        </label>
                        <x-synapse-password
                            id="password"
                            name="password"
                            placeholder="{{ __('synauth::users.form.password_placeholder') }}"
                            wire:model="password"
                            @class([
                                'has-error' => $errors->has('password'),
                            ])
                        />
                        @error('password')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::users.form.password_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Password Confirmation -->
                    <div class="form-box {{ !$isEditMode ? 'required' : '' }}">
                        <label
                            for="password_confirmation">{{ __('synauth::users.form.password_confirmation') }}</label>
                        <x-synapse-password
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="{{ __('synauth::users.form.password_confirmation_placeholder') }}"
                            wire:model="password_confirmation"
                            @class([
                                'has-error' => $errors->has('password_confirmation'),
                            ])
                        />
                        @error('password_confirmation')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-box">
                        <label for="">Password Generator</label>
                        <x-synapse-password-generator
                            :length="12"
                            :model="['password', 'password_confirmation']"
                        />
                    </div>
                    @endif

                    {{-- Extension Point: User Information Fields --}}
                    @php
                        $hooks = \VmEngine\SynAuth\Facades\SynAuthExtension::getFormHooks(
                            \VmEngine\SynAuth\Livewire\Backend\UserForm::class,
                        );
                    @endphp
                    @foreach ($hooks as $hookIndex => $hook)
                        <div wire:key="user-form-hook-{{ $hookIndex }}">
                            {!! $hook($this) !!}
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Column: Roles & Settings -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::users.form.roles_and_settings') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Roles -->
                    <div class="form-box required">
                        <label for="roles">{{ __('synauth::users.form.roles') }}</label>
                        <x-synapse-adv-select
                            wire-model="roles"
                            :multiple="true"
                            :options="$availableRoles
                                ->map(fn($role) => ['value' => $role->id, 'label' => $role->name])
                                ->toArray()"
                        />
                        @error('roles')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::users.form.roles_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div class="form-box required">
                        <label>{{ __('synauth::users.form.status') }}</label>
                        <x-synapse-adv-select
                            wire-model="status"
                            :options="$statusOptions"
                            :disabled="$isDevUser"
                        />
                        @error('status')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::users.form.status_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Email Verified -->
                    <div class="form-box">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input
                                class="form-checkbox"
                                id="email_verified"
                                name="email_verified"
                                type="checkbox"
                                wire:model="email_verified"
                                @if ($isDevUser) disabled @endif
                            >
                            <span>{{ __('synauth::users.form.email_verified') }}</span>
                        </label>
                        <p class="ml-6 mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('synauth::users.form.email_verified_help') }}
                        </p>
                    </div>

                    <!-- Two-Factor Authentication -->
                    <div class="form-box">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input
                                class="form-checkbox"
                                id="two_factor_enabled"
                                name="two_factor_enabled"
                                type="checkbox"
                                wire:model="two_factor_enabled"
                            >
                            <span>{{ __('synauth::users.form.two_factor_enabled') }}</span>
                        </label>
                        <p class="ml-6 mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('synauth::users.form.two_factor_help') }}
                        </p>
                    </div>

                    <!-- Require Password Change -->
                    @if (!$this->sendsInvitation())
                    <div class="form-box">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input
                                class="form-checkbox"
                                id="password_change_required"
                                name="password_change_required"
                                type="checkbox"
                                wire:model="password_change_required"
                            >
                            <span>{{ __('synauth::users.form.password_change_required') }}</span>
                        </label>
                        <p class="ml-6 mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('synauth::users.form.password_change_required_help') }}
                        </p>
                    </div>
                    @endif

                    <!-- Password Expiry -->
                    <div class="form-box">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input
                                class="form-checkbox"
                                id="password_expiry_enabled"
                                name="password_expiry_enabled"
                                type="checkbox"
                                wire:model.live="password_expiry_enabled"
                            >
                            <span>{{ __('synauth::users.form.password_expiry_enabled') }}</span>
                        </label>
                        <p class="ml-6 mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('synauth::users.form.password_expiry_enabled_help', ['days' => config('synapps.auth.password.expiry.days', 90)]) }}
                        </p>
                    </div>

                    @if ($password_expiry_enabled)
                        <div class="form-box">
                            <label for="password_expiry_days">{{ __('synauth::users.form.password_expiry_days') }}</label>
                            <input
                                class="form-input @error('password_expiry_days') has-error @enderror"
                                id="password_expiry_days"
                                name="password_expiry_days"
                                type="number"
                                min="1"
                                max="3650"
                                placeholder="{{ config('synapps.auth.password.expiry.days', 90) }}"
                                wire:model="password_expiry_days"
                            >
                            @error('password_expiry_days')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <!-- Password Requirements Info Box -->
                    @if (!$isEditMode && !$this->sendsInvitation())
                        <x-synapse-alert
                            type="info"
                            icon="ph ph-shield-check"
                            :title="__('synauth::users.info.password_requirements_title')"
                            :dismissible="false"
                            class="mt-6"
                        >
                            <ul class="space-y-1 text-sm">
                                <li><span
                                        class="ph ph-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_min_length') }}
                                </li>
                                <li><span
                                        class="ph ph-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_uppercase') }}
                                </li>
                                <li><span
                                        class="ph ph-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_lowercase') }}
                                </li>
                                <li><span
                                        class="ph ph-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_number') }}
                                </li>
                                <li><span
                                        class="ph ph-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_symbol') }}
                                </li>
                            </ul>
                        </x-synapse-alert>
                    @endif
                </div>
            </div>

            @if ($isEditMode && config('synapps.auth.features.passkeys', false))
                <livewire:synauth-backend.user-passkeys
                    :user-id="$userId"
                    :key="'user-passkeys-'.$userId"
                />
            @endif
        </div>
    </div>

    <!-- Fixed Action Buttons -->
    <div class="card z-9 fixed bottom-0 right-0 m-5 shadow-gray-700">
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
                    <span class="ph ph-floppy-disk"></span> {{ __('synauth::users.buttons.save') }}
                </span>
                <span
                    wire:loading
                    wire:target="save"
                >
                    <span class="ph ph-spinner-gap syn-spin"></span> {{ __('synauth::users.buttons.saving') }}
                </span>
            </button>
            <button
                class="btn secondary"
                type="button"
                wire:click="cancel"
                wire:loading.attr="disabled"
            >
                {{ __('synauth::users.buttons.cancel') }}
            </button>
        </div>
    </div>
</div>
