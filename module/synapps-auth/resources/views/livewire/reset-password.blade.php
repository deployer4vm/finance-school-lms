<div>
    @if ($tokenValid)
        <form wire:submit="resetPassword">
            {{-- Header --}}
            <div class="text-center mb-6">
                <h2 class="text-2xl font-bold mb-2">
                    {{ __('synauth::auth.password_reset.reset_title', [], 'en') }}
                </h2>
                <p class="text-sm">
                    {{ __('synauth::auth.password_reset.reset_subtitle') }}
                </p>
            </div>

            {{-- Error Message --}}
            @if ($errorMessage)
                <x-synapse-alert
                    class="mb-4"
                    type="danger"
                    :title="__('synauth::auth.password_reset.error_title', [], 'en')"
                >
                    {{ $errorMessage }}
                </x-synapse-alert>
            @endif

            {{-- Email (Read-only) --}}
            <div class="form-box">
                <label for="email">{{ __('synauth::auth.password_reset.email', [], 'en') }}</label>
                <div class="input-group">
                    <span class="input-group-item left">
                        <span class="ph ph-envelope"></span>
                    </span>
                    <input
                        class="form-input pl-[62px]! bg-gray-50 dark:bg-gray-700"
                        id="email"
                        name="email"
                        type="email"
                        wire:model="email"
                        readonly
                    />
                </div>
            </div>

            {{-- New Password --}}
            <div class="form-box required">
                <label for="password">
                    {{ __('synauth::auth.password_reset.new_password', [], 'en') }}
                    <span class="has-tooltip group inline-block ml-1 cursor-help">
                        <span class="ph ph-info text-primary"></span>
                        <span class="tooltip w-64">
                            <strong class="block mb-1">{{ __('synauth::auth.register.password_requirements') }}</strong>
                            <ul class="space-y-0.5 list-disc list-inside text-xs">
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
                    @class(['has-error' => $errors->has('password')])
                    id="password"
                    name="password"
                    wire:model="password"
                ></x-synapse-password>
                @error('password')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
            </div>

            {{-- Confirm Password --}}
            <div class="form-box required">
                <label for="password_confirmation">{{ __('synauth::auth.password_reset.confirm_password', [], 'en') }}</label>
                <x-synapse-password
                    @class(['has-error' => $errors->has('password_confirmation')])
                    id="password_confirmation"
                    name="password_confirmation"
                    wire:model="password_confirmation"
                ></x-synapse-password>
                @error('password_confirmation')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
            </div>

            {{-- Submit Button --}}
            <div class="form-box">
                <button
                    class="btn primary w-full"
                    type="submit"
                    wire:loading.attr="disabled"
                >
                    <span wire:loading.remove>
                        <span class="ph ph-key"></span>
                        {{ __('synauth::auth.password_reset.reset_password', [], 'en') }}
                    </span>
                    <span wire:loading>
                        <span class="ph ph-spinner-gap syn-spin"></span>
                        {{ __('synauth::auth.password_reset.resetting', [], 'en') }}
                    </span>
                </button>
            </div>

            {{-- Back to Login --}}
            <div class="text-center mt-4">
                <a
                    class="text-sm text-primary hover:underline"
                    href="{{ route('auth.login') }}"
                    wire:navigate
                >
                    <span class="ph ph-arrow-left mr-1"></span>
                    {{ __('synauth::auth.password_reset.back_to_login', [], 'en') }}
                </a>
            </div>
        </form>
    @else
        {{-- Invalid Token Message --}}
        <div class="text-center mb-6">
            <div class="mb-4">
                <span class="ph ph-warning text-6xl text-danger"></span>
            </div>
            <h2 class="text-2xl font-bold mb-2">
                {{ __('synauth::auth.password_reset.invalid_token_title', [], 'en') }}
            </h2>
            <p class="text-sm mb-6">
                {{ __('synauth::auth.password_reset.invalid_token_message') }}
            </p>

            <div class="flex gap-3 justify-center">
                <a
                    class="btn secondary"
                    href="{{ route('auth.login') }}"
                    wire:navigate
                >
                    <span class="ph ph-arrow-left"></span>
                    {{ __('synauth::auth.password_reset.back_to_login', [], 'en') }}
                </a>
                <a
                    class="btn primary"
                    href="{{ route('auth.password.request') }}"
                    wire:navigate
                >
                    <span class="ph ph-paper-plane"></span>
                    {{ __('synauth::auth.password_reset.request_new_link', [], 'en') }}
                </a>
            </div>
        </div>
    @endif
</div>
