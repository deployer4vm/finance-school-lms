<div>
    <form wire:submit="sendResetLink">
        {{-- Header --}}
        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold mb-2">
                {{ __('synauth::auth.password_reset.request_title', [], 'en') }}
            </h2>
            <p class="text-sm">
                {{ __('synauth::auth.password_reset.request_subtitle') }}
            </p>
        </div>

        {{-- Success Message --}}
        @if ($successMessage)
            <x-synapse-alert
                class="mb-4"
                type="success"
                :title="__('synauth::auth.password_reset.success_title', [], 'en')"
            >
                {{ $successMessage }}
            </x-synapse-alert>
        @endif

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

        {{-- Credential Input --}}
        @php
            $loginMode = config('synapps.auth.login_credential', 'email');
            $credentialLabel = __('synauth::auth.password_reset.credential_' . $loginMode, [], 'en');
            $credentialPlaceholder = __('synauth::auth.password_reset.credential_placeholder_' . $loginMode, [], 'en');
            $credentialIcon = $loginMode === 'email' ? 'ph-envelope' : 'ph-user';
            $inputType = $loginMode === 'email' ? 'email' : 'text';
        @endphp

        <div class="form-box required">
            <label for="credential">{{ $credentialLabel }}</label>
            <div class="input-group">
                <span class="input-group-item left">
                    <span class="ph {{ $credentialIcon }}"></span>
                </span>
                <input
                    class="form-input pl-[62px]! @error('credential') has-error @enderror"
                    id="credential"
                    name="credential"
                    type="{{ $inputType }}"
                    wire:model="credential"
                    autocomplete="{{ $loginMode === 'email' ? 'email' : 'username' }}"
                    required
                    placeholder="{{ $credentialPlaceholder }}"
                />
            </div>
            @error('credential')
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
                    <span class="ph ph-paper-plane"></span>
                    {{ __('synauth::auth.password_reset.send_link', [], 'en') }}
                </span>
                <span wire:loading>
                    <span class="ph ph-spinner-gap syn-spin"></span>
                    {{ __('synauth::auth.password_reset.sending', [], 'en') }}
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
</div>
