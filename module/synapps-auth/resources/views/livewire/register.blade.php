<div>
    <form wire:submit="register">
        {{-- Header --}}
        <div class="mb-6 text-center">
            <h2 class="mb-2 text-2xl font-bold">
                {{ __('synauth::auth.register.title', [], 'en') }}
            </h2>
            <p class="text-sm">
                {{ __('synauth::auth.register.subtitle') }}
                <a
                    class="text-primary hover:underline"
                    href="{{ route('auth.login') }}"
                    wire:navigate
                >
                    {{ __('synauth::auth.register.login_link', [], 'en') }}
                </a>
            </p>
        </div>

        @if ($errorMessage)
            <x-synapse-alert
                class="mb-4"
                type="danger"
                :title="__('synauth::auth.register.error_title', [], 'en')"
                :message="$errorMessage"
            />
        @endif

        {{-- Name Field --}}
        <div class="form-box required">
            <label for="name">{{ __('synauth::auth.register.name', [], 'en') }}</label>
            <div class="input-group">
                <span class="input-group-item left">
                    <span class="ph ph-user"></span>
                </span>
                <input
                    class="form-input pl-[62px]! @error('name') has-error @enderror"
                    id="name"
                    name="name"
                    type="text"
                    wire:model="name"
                    autocomplete="name"
                    required
                    placeholder="{{ __('synauth::auth.register.name_placeholder', [], 'en') }}"
                />
            </div>
            @error('name')
                <p class="form-error-message">{{ $message }}</p>
            @enderror
        </div>

        {{-- Email Field --}}
        <div class="form-box required">
            <label for="email">{{ __('synauth::auth.register.email', [], 'en') }}</label>
            <div class="input-group">
                <span class="input-group-item left">
                    <span class="ph ph-envelope"></span>
                </span>
                <input
                    class="form-input pl-[62px]! @error('email') has-error @enderror"
                    id="email"
                    name="email"
                    type="email"
                    wire:model="email"
                    autocomplete="email"
                    required
                    placeholder="{{ __('synauth::auth.register.email_placeholder', [], 'en') }}"
                />
            </div>
            @error('email')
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
            <div class="form-box {{ $loginMode === 'username' ? 'required' : '' }}">
                <label for="username">{{ __('synauth::auth.register.username', [], 'en') }}</label>
                <div class="input-group">
                    <span class="input-group-item left">
                        <span class="ph ph-identification-card"></span>
                    </span>
                    <input
                        class="form-input pl-[62px]! @error('username') has-error @enderror"
                        id="username"
                        name="username"
                        type="text"
                        wire:model="username"
                        autocomplete="username"
                        {{ $loginMode === 'username' ? 'required' : '' }}
                        placeholder="{{ __('synauth::auth.register.username_placeholder', [], 'en') }}"
                    />
                </div>
                <p class="form-hint">
                    {{ __('synauth::auth.register.username_hint', ['min' => $minLength, 'max' => $maxLength]) }}
                </p>
                @error('username')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- Password Field --}}
        <div class="form-box required">
            <label for="password">
                {{ __('synauth::auth.register.password', [], 'en') }}
                <span class="has-tooltip group ml-1 inline-block cursor-help">
                    <span class="ph ph-info text-primary"></span>
                    <span class="tooltip w-64">
                        <strong class="mb-1 block">{{ __('synauth::auth.register.password_requirements') }}</strong>
                        <ul class="list-inside list-disc space-y-0.5 text-xs">
                            <li>{{ __('synauth::auth.register.password_min_length') }}</li>
                            <li>{{ __('synauth::auth.register.password_uppercase') }}</li>
                            <li>{{ __('synauth::auth.register.password_lowercase') }}</li>
                            <li>{{ __('synauth::auth.register.password_number') }}</li>
                            <li>{{ __('synauth::auth.register.password_symbol') }}</li>
                        </ul>
                    </span>
                </span>
            </label>
            <x-synapse-password
                id="password"
                name="password"
                @class([
                    'has-error' => $errors->has('password'),
                ])
                wire:model="password"
                autocomplete="new-password"
            ></x-synapse-password>
            @error('password')
                <p class="form-error-message">{{ $message }}</p>
            @enderror
        </div>

        {{-- Confirm Password Field --}}
        <div class="form-box required">
            <label for="password_confirmation">{{ __('synauth::auth.register.password_confirmation', [], 'en') }}</label>
            <x-synapse-password
                id="password_confirmation"
                name="password_confirmation"
                @class([
                    'has-error' => $errors->has('password_confirmation'),
                ])
                wire:model="password_confirmation"
                autocomplete="new-password"
            ></x-synapse-password>
            @error('password_confirmation')
                <p class="form-error-message">{{ $message }}</p>
            @enderror
        </div>

        {{-- Extension Point: Registration Fields --}}
        @php
            $hooks = \VmEngine\SynAuth\Facades\SynAuthExtension::getFormHooks(
                \VmEngine\SynAuth\Livewire\Register::class,
            );
        @endphp
        @foreach ($hooks as $hookIndex => $hook)
            <div wire:key="register-hook-{{ $hookIndex }}">
                {!! $hook($this) !!}
            </div>
        @endforeach

        {{-- reCAPTCHA Widget --}}
        <x-synauth-recaptcha-widget page="register" />

        {{-- Submit Button --}}
        <div class="form-box">
            <button
                class="btn primary w-full"
                type="submit"
                wire:loading.attr="disabled"
            >
                <span wire:loading.remove>
                    <span class="ph ph-user-plus"></span> {{ __('synauth::auth.register.submit', [], 'en') }}
                </span>
                <span wire:loading>
                    <span class="ph ph-spinner-gap syn-spin"></span>
                    {{ __('synauth::auth.register.submitting', [], 'en') }}
                </span>
            </button>
        </div>

        {{-- Terms Notice --}}
        <p class="mt-4 text-center text-xs">
            {{ __('synauth::auth.register.terms_notice') }}
            <a
                class="text-primary hover:underline"
                href="#"
            >{{ __('synauth::auth.register.terms_link', [], 'en') }}</a>
            and
            <a
                class="text-primary hover:underline"
                href="#"
            >{{ __('synauth::auth.register.privacy_link', [], 'en') }}</a>
        </p>

        {{-- Email Verification Link --}}
        @if (config('synapps.auth.features.email_verification', false))
            <div class="mt-4 text-center">
                <a
                    class="text-primary text-sm hover:underline"
                    href="{{ route('auth.verification.notice') }}"
                    wire:navigate
                >
                    <span class="ph ph-envelope-open mr-1"></span>
                    {{ __('synauth::auth.register.already_registered', [], 'en') }}
                </a>
            </div>
        @endif
    </form>
</div>
