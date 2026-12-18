<div>
    <form wire:submit="save">
        {{-- Header --}}
        <div class="text-center mb-6">
            <div class="mb-4">
                <span class="ph ph-lock-key text-6xl text-primary"></span>
            </div>
            <h2 class="text-2xl font-bold mb-2">
                {{ __('synauth::auth.password_change.title') }}
            </h2>
            <p class="text-sm">
                {{ $isExpired ? __('synauth::auth.password_change.subtitle_expired') : __('synauth::auth.password_change.subtitle') }}
            </p>
        </div>

        {{-- New Password --}}
        <div class="form-box required">
            <label for="password">
                {{ __('synauth::auth.password_change.new_password') }}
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
            <label for="password_confirmation">{{ __('synauth::auth.password_change.confirm_password') }}</label>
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

        {{-- Submit --}}
        <div class="form-box">
            <button
                class="btn primary w-full"
                type="submit"
                wire:loading.attr="disabled"
            >
                <span wire:loading.remove>
                    <span class="ph ph-key"></span>
                    {{ __('synauth::auth.password_change.submit') }}
                </span>
                <span wire:loading>
                    <span class="ph ph-spinner-gap syn-spin"></span>
                    {{ __('synauth::auth.password_change.saving') }}
                </span>
            </button>
        </div>
    </form>

    {{-- Logout (so the user is never trapped on this page) --}}
    <form
        class="text-center mt-4"
        method="POST"
        action="{{ route('auth.logout.frontend') }}"
    >
        @csrf
        <button
            class="text-sm text-primary hover:underline"
            type="submit"
        >
            <span class="ph ph-sign-out mr-1"></span>
            {{ __('synauth::auth.password_change.logout') }}
        </button>
    </form>
</div>
