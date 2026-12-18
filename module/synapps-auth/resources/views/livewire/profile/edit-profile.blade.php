<div class="container mx-auto px-4 py-8">
    <div class="mx-auto max-w-4xl">
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">{{ __('synauth::profile.profile.heading') }}</h1>
            <p class="mt-2 text-sm text-gray-600">{{ __('synauth::profile.profile.description') }}</p>
        </div>

        {{-- Success/Error Messages --}}
        <x-synapse-toastr />

        {{-- Profile Navigation --}}
        @include('synauth::components.profile-nav', ['current' => 'profile', 'layout' => $layout])

        {{-- Pending Email Change Notice --}}
        @if ($hasPendingEmailChange)
            <x-synapse-alert
                class="mb-6"
                type="warning"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-medium">
                            {!! __('synauth::profile.email_change.pending_notice', ['email' => $pendingEmail]) !!}</p>
                    </div>
                    <button
                        class="btn primary"
                        type="button"
                        wire:click="cancelPendingEmailChange"
                        wire:loading.attr="disabled"
                    >
                        {{ __('synauth::profile.email_change.cancel_pending') }}
                    </button>
                </div>
            </x-synapse-alert>
        @endif

        {{-- Profile Form --}}
        <div class="card">
            <div class="card-body">
                <form wire:submit="updateProfile">
                    {{-- Name Field --}}
                    <div class="form-box required mb-6">
                        <label for="name">{{ __('synauth::profile.profile.name') }}</label>
                        <input
                            class="form-input @error('name') has-error @enderror"
                            id="name"
                            type="text"
                            wire:model="name"
                            placeholder="{{ __('synauth::profile.profile.name_placeholder') }}"
                            required
                        />
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Username Field (Conditional) --}}
                    @php
                        $loginMode = config('synapps.auth.login_credential', 'email');
                        $usernameRequired = in_array($loginMode, ['username', 'both']);
                        $minLength = config('synapps.auth.username.min_length', 3);
                        $maxLength = config('synapps.auth.username.max_length', 20);
                    @endphp

                    @if ($usernameRequired)
                        <div class="form-box {{ $loginMode === 'username' ? 'required' : '' }} mb-6">
                            <label for="username">{{ __('synauth::profile.profile.username') }}</label>
                            <input
                                class="form-input @error('username') has-error @enderror"
                                id="username"
                                type="text"
                                wire:model="username"
                                placeholder="{{ __('synauth::profile.profile.username_placeholder') }}"
                                {{ $loginMode === 'username' ? 'required' : '' }}
                            />
                            <p class="form-hint">
                                {{ __('synauth::profile.profile.username_help', ['min' => $minLength, 'max' => $maxLength]) }}
                            </p>
                            @error('username')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Email Field --}}
                    <div class="form-box required mb-6">
                        <label for="newEmail">{{ __('synauth::profile.profile.email') }}</label>
                        <div class="flex gap-3">
                            <input
                                class="form-input @error('newEmail') has-error @enderror flex-1"
                                id="newEmail"
                                type="email"
                                wire:model.live="newEmail"
                                placeholder="{{ __('synauth::profile.profile.email_placeholder') }}"
                            />
                            <button
                                class="btn secondary whitespace-nowrap"
                                type="button"
                                wire:click="requestEmailChange"
                                wire:loading.attr="disabled"
                            >
                                <span
                                    wire:loading.remove
                                    wire:target="requestEmailChange"
                                >
                                    {{ __('synauth::profile.email_change.confirm_button') }}
                                </span>
                                <span
                                    wire:loading
                                    wire:target="requestEmailChange"
                                >
                                    {{ __('synauth::profile.loading') }}
                                </span>
                            </button>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ __('synauth::profile.profile.email') }}: {{ $email }}
                            @if ($newEmail && $newEmail !== $email)
                                <span class="ml-2 text-blue-600">→ {{ $newEmail }}</span>
                            @endif
                        </p>
                        @error('newEmail')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Avatar Upload --}}
                    <div class="form-box mb-6">
                        <label>{{ __('synauth::profile.profile.avatar') }}</label>
                        <p class="mb-3 text-sm text-gray-500">{{ __('synauth::profile.profile.avatar_help') }}</p>

                        {{-- Warning about resize/crop --}}
                        <x-synapse-alert
                            class="mb-3"
                            type="info"
                            :dismissible="false"
                            :message="__('synauth::profile.profile.avatar_warning')"
                        />

                        {{-- Current Avatar Preview --}}
                        @if ($avatarPreview)
                            <div class="mb-4">
                                <p class="mb-2 text-sm font-medium text-gray-700">
                                    {{ __('synauth::profile.profile.current_avatar') }}</p>
                                <div class="flex items-center gap-4">
                                    <img
                                        class="h-24 w-24 rounded-full object-cover"
                                        src="{{ $avatarPreview }}"
                                        alt="Current avatar"
                                    >
                                    <button
                                        class="btn sm danger"
                                        type="button"
                                        wire:click="removeAvatar"
                                        wire:loading.attr="disabled"
                                    >
                                        <span
                                            wire:loading.remove
                                            wire:target="removeAvatar"
                                        >
                                            {{ __('synauth::profile.profile.remove_avatar') }}
                                        </span>
                                        <span
                                            wire:loading
                                            wire:target="removeAvatar"
                                        >
                                            {{ __('synauth::profile.loading') }}
                                        </span>
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- Drag and Drop Upload --}}
                        <x-synapse-drag-n-drop
                            name="avatar"
                            wire-model="avatar"
                            accept="image/jpeg,image/png,image/webp"
                            :max-size="5120"
                            :max-width="1500"
                            :max-height="1500"
                            :preview="true"
                            :label="__('synauth::profile.profile.avatar')"
                            description="{{ __('synauth::profile.profile.avatar_help') }}"
                            :error="$errors->first('avatar')"
                        />
                    </div>

                    {{-- Extension Point: Profile Fields --}}
                    @php
                        $hooks = \VmEngine\SynAuth\Facades\SynAuthExtension::getFormHooks(
                            \VmEngine\SynAuth\Livewire\Profile\EditProfile::class,
                        );
                    @endphp
                    @foreach ($hooks as $hookIndex => $hook)
                        <div wire:key="profile-hook-{{ $hookIndex }}">
                            {!! $hook($this) !!}
                        </div>
                    @endforeach

                    {{-- Submit Button --}}
                    <div class="flex items-center justify-between border-t pt-6">
                        <div>
                            @error('profile')
                                <p class="text-sm text-red-600">{{ $message }}</p>
                            @enderror

                            {{-- Upload Progress Indicator --}}
                            <div
                                class="text-sm text-blue-600"
                                wire:loading
                                wire:target="avatar"
                            >
                                <i class="ph ph-spinner-gap syn-spin mr-1"></i>
                                Uploading avatar...
                            </div>
                        </div>
                        <button
                            class="btn primary"
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="updateProfile,avatar"
                        >
                            <span
                                wire:loading.remove
                                wire:target="updateProfile,avatar"
                            >
                                {{ __('synauth::profile.profile.save') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="updateProfile"
                            >
                                {{ __('synauth::profile.profile.saving') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="avatar"
                            >
                                Uploading...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Email Change Confirmation Modal --}}
    <x-synapse-modal name="email-change">
        <div class="p-6">
            <h3 class="mb-4 text-lg font-semibold">{{ __('synauth::profile.email_change.confirm_title') }}</h3>
            <p class="mb-6 text-sm text-gray-600">
                {!! __('synauth::profile.email_change.confirm_message', ['old_email' => $email, 'new_email' => $newEmail]) !!}
            </p>
            <div class="flex justify-end gap-3">
                <button
                    class="btn secondary"
                    type="button"
                    @click="$dispatch('close-modal-email-change')"
                    wire:click="cancelEmailChangeConfirm"
                >
                    {{ __('synauth::profile.email_change.cancel_button') }}
                </button>
                <button
                    class="btn primary"
                    type="button"
                    wire:click="confirmEmailChange"
                    wire:loading.attr="disabled"
                >
                    <span
                        wire:loading.remove
                        wire:target="confirmEmailChange"
                    >
                        {{ __('synauth::profile.email_change.confirm_button') }}
                    </span>
                    <span
                        wire:loading
                        wire:target="confirmEmailChange"
                    >
                        {{ __('synauth::profile.loading') }}
                    </span>
                </button>
            </div>
        </div>
    </x-synapse-modal>
</div>
