<div>
    {{-- Header --}}
    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary/10 mb-4">
            <span class="ph ph-envelope-open text-3xl text-primary"></span>
        </div>
        <h2 class="text-2xl font-bold mb-2">
            {{ __('synauth::auth.verify_email.title', [], 'en') }}
        </h2>
        <p class="text-sm">
            {{ __('synauth::auth.verify_email.subtitle') }}
        </p>
    </div>

    @if ($successMessage)
        <x-synapse-alert
            class="mb-4"
            type="success"
            :message="$successMessage"
        />
    @endif

    @if ($errorMessage)
        <x-synapse-alert
            class="mb-4"
            type="danger"
            :message="$errorMessage"
        />
    @endif

    <div class="space-y-4">
        <p class="text-sm text-center">
            {{ __('synauth::auth.verify_email.instructions') }}
        </p>

        <form wire:submit="resendVerificationEmail">
            <div class="pt-4">
                {{-- Email Field --}}
                <div class="form-box required mb-5">
                    <label for="email">{{ __('synauth::auth.login.email', [], 'en') }}</label>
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
                            placeholder="{{ __('synauth::auth.login.email_placeholder', [], 'en') }}"
                        />
                    </div>
                    @error('email')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-box">
                    <button
                        class="btn primary w-full"
                        type="submit"
                        wire:loading.attr="disabled"
                    >
                        <span wire:loading.remove>
                            <span class="ph ph-paper-plane"></span>
                            {{ __('synauth::auth.verify_email.resend', [], 'en') }}
                        </span>
                        <span wire:loading>
                            <span class="ph ph-spinner-gap syn-spin"></span>
                            {{ __('synauth::auth.verify_email.resending', [], 'en') }}
                        </span>
                    </button>
                </div>
            </div>
        </form>

        <div class="pt-4 border-t border-gray-200 dark:border-gray-700 text-center">
            <p class="text-sm">
                <a
                    class="text-primary hover:underline"
                    href="{{ route('auth.login') }}"
                    wire:navigate
                >
                    <span class="ph ph-arrow-left mr-1"></span>
                    {{ __('synauth::auth.verify_email.back_to_login', [], 'en') }}
                </a>
            </p>
        </div>
    </div>
</div>
