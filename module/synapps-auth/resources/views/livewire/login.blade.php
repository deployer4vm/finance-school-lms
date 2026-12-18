<div>
    @if (!$requires2FA)
        <form wire:submit="login">
            {{-- Standard Login Form --}}
            <div class="mb-6 text-center">
                <h2 class="mb-2 text-2xl font-bold">
                    {{ __('synauth::auth.login.title', [], 'en') }}
                </h2>
                <p class="text-sm">
                    @if (config('synapps.auth.features.registration', true))
                        {!! __('synauth::auth.login.subtitle_with_register', [
                            'register' =>
                                '<a class="text-primary hover:underline" href="' .
                                route('auth.register') .
                                '" wire:navigate>' .
                                __('synauth::auth.login.register_link', [], 'en') .
                                '</a>',
                        ]) !!}
                    @else
                        {{ __('synauth::auth.login.subtitle') }}
                    @endif
                </p>
            </div>

            {{-- @if, not @session: Livewire morph-marks @if blocks only. Unmarked, the first re-render after a
                 flash (e.g. "logged out") drops the alert, the morph misaligns the siblings and replaces the
                 passkey block, cutting off a sign-in in progress. --}}
            @if (session()->has('success'))
                {{-- No title: the flashed message is already a full sentence, and the registration messages open
                     with "Registration successful." themselves, so titling the alert with that same key printed
                     it twice — "Pendaftaran berhasil. Pendaftaran berhasil. Silakan periksa email Anda…". --}}
                <x-synapse-alert
                    class="mb-4"
                    type="success"
                >
                    {{ session('success') }}
                </x-synapse-alert>
            @endif

            @if ($errorMessage)
                <x-synapse-alert
                    class="mb-4"
                    type="danger"
                    :title="__('synauth::auth.login.error_title')"
                >
                    {{ $errorMessage }}
                    @if ($warningMessage)
                        <div class="mt-2 text-sm">
                            {{ $warningMessage }}
                        </div>
                    @endif
                </x-synapse-alert>
            @endif

            @php
                $loginMode = config('synapps.auth.login_credential', 'email');
                $credentialLabel = __('synauth::auth.login.credential_' . $loginMode, [], 'en');
                $credentialPlaceholder = __('synauth::auth.login.credential_placeholder_' . $loginMode, [], 'en');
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
                        autocomplete="{{ $loginMode === 'email' ? 'email' : 'username' }}{{ config('synapps.auth.features.passkeys', false) ? ' webauthn' : '' }}"
                        required
                        placeholder="{{ $credentialPlaceholder }}"
                    />
                </div>
                @error('credential')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-box required">
                <label for="password">{{ __('synauth::auth.login.password', [], 'en') }}</label>
                <x-synapse-password
                    id="password"
                    name="password"
                    @class([
                        'has-error' => $errors->has('password'),
                    ])
                    wire:model="password"
                ></x-synapse-password>
                @error('password')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
            </div>

            {{-- reCAPTCHA Widget --}}
            <x-synauth-recaptcha-widget page="login" />

            <div class="form-box">
                <label
                    class="flex cursor-pointer items-center"
                    for="remember"
                >
                    <input
                        class="form-checkbox"
                        id="remember"
                        name="remember"
                        type="checkbox"
                        wire:model="remember"
                    />
                    <span class="ml-2">{{ __('synauth::auth.login.remember_me', [], 'en') }}</span>
                </label>
            </div>

            <div class="form-box">
                <button
                    class="btn primary w-full"
                    type="submit"
                >
                    <span wire:loading.remove><span class="ph ph-sign-in"></span>
                        {{ __('synauth::auth.login.submit', [], 'en') }}</span>
                    <span wire:loading><span class="ph ph-spinner-gap syn-spin"></span>
                        {{ __('synauth::auth.login.submitting', [], 'en') }}</span>
                </button>
            </div>

            @if (config('synapps.auth.features.passkeys', false))
                <div
                    class="mt-4"
                    x-data="synauthPasskeyLogin"
                    x-show="supported"
                    x-cloak
                >
                    <div class="mb-4 flex items-center gap-3 text-xs uppercase text-gray-500">
                        <span class="h-px flex-1 bg-gray-200"></span>
                        {{ __('synauth::passkeys.login.divider') }}
                        <span class="h-px flex-1 bg-gray-200"></span>
                    </div>
                    <button
                        class="btn secondary w-full"
                        type="button"
                        x-on:click="signIn"
                        x-bind:disabled="busy"
                    >
                        <span
                            class="ph ph-fingerprint"
                            aria-hidden="true"
                        ></span>
                        {{ __('synauth::passkeys.login.button') }}
                    </button>
                </div>
            @endif

            <div class="mt-4 space-y-2 text-center">
                @if (config('synapps.auth.features.password_reset', true))
                    <div>
                        <a
                            class="text-primary text-sm hover:underline"
                            href="{{ route('auth.password.request') }}"
                            wire:navigate
                        >
                            {{ __('synauth::auth.login.forgot_password', [], 'en') }}
                        </a>
                    </div>
                @endif

                @if (config('synapps.auth.features.email_verification', false))
                    <div>
                        <a
                            class="text-primary text-sm hover:underline"
                            href="{{ route('auth.verification.notice') }}"
                            wire:navigate
                        >
                            <span class="ph ph-envelope-open mr-1"></span>
                            {{ __('synauth::auth.login.resend_verification', [], 'en') }}
                        </a>
                    </div>
                @endif
            </div>
        </form>
    @else
        {{-- 2FA Verification Form --}}
        <div class="mb-6 text-center">
            <h2 class="mb-2 text-2xl font-bold">
                {{ __('synauth::auth.2fa.title', [], 'en') }}
            </h2>
            <p class="text-sm">
                @if ($showBackupCodeInput)
                    {{ __('synauth::auth.2fa.backup_code_description') }}
                @elseif ($twoFactorMethod === 'totp')
                    {{ __('synauth::auth.2fa.totp_description') }}
                @else
                    {{ __('synauth::auth.2fa.email_description') }}
                @endif
            </p>
        </div>

        <form wire:submit="verify2FA">
            @if ($errorMessage)
                <x-synapse-alert
                    class="mb-4"
                    type="danger"
                    :title="__('synauth::auth.2fa.error_title', [], 'en')"
                    :message="$errorMessage"
                />
            @endif

            @if ($resendMessage)
                <x-synapse-alert
                    class="mb-4"
                    type="success"
                    :message="$resendMessage"
                />
            @endif

            <div class="form-box required">
                <label for="twoFactorCode">
                    @if ($showBackupCodeInput)
                        {{ __('synauth::auth.2fa.backup_code', [], 'en') }}
                    @else
                        {{ __('synauth::auth.2fa.code', [], 'en') }}
                    @endif
                </label>
                <input
                    class="form-input @error('twoFactorCode') has-error @enderror text-center text-2xl font-bold tracking-widest"
                    id="twoFactorCode"
                    name="twoFactorCode"
                    type="text"
                    wire:model="twoFactorCode"
                    @if ($showBackupCodeInput) placeholder="{{ __('synauth::auth.2fa.backup_code_placeholder', [], 'en') }}"
                                @else
                                    inputmode="numeric"
                                    pattern="[0-9]{6}"
                                    maxlength="6"
                                    placeholder="{{ __('synauth::auth.2fa.code_placeholder', [], 'en') }}" @endif
                    required
                    autofocus
                />
                @error('twoFactorCode')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-box flex gap-3">
                <button
                    class="btn secondary flex-1"
                    type="button"
                    wire:click="cancel2FA"
                >
                    <span class="ph ph-x"></span> {{ __('synauth::auth.2fa.cancel', [], 'en') }}
                </button>
                <button
                    class="btn primary flex-1"
                    type="submit"
                >
                    <span wire:loading.remove><span class="ph ph-check"></span>
                        {{ __('synauth::auth.2fa.verify', [], 'en') }}</span>
                    <span wire:loading><span class="ph ph-spinner-gap syn-spin"></span>
                        {{ __('synauth::auth.2fa.verifying', [], 'en') }}</span>
                </button>
            </div>

            <div class="mt-4 space-y-2 text-center">
                {{-- Toggle backup code input (show for TOTP users) --}}
                @if ($twoFactorMethod === 'totp')
                    <div>
                        <button
                            class="text-primary text-sm hover:underline"
                            type="button"
                            wire:click="toggleBackupCodeInput"
                        >
                            @if ($showBackupCodeInput)
                                <span class="ph ph-device-mobile mr-1"></span>
                                {{ __('synauth::auth.2fa.use_app_code', [], 'en') }}
                            @else
                                <span class="ph ph-key mr-1"></span>
                                {{ __('synauth::auth.2fa.use_backup_code', [], 'en') }}
                            @endif
                        </button>
                    </div>
                @endif

                {{-- Resend OTP (only for email OTP) --}}
                @if ($twoFactorMethod === 'email' && !$showBackupCodeInput)
                    <div>
                        <button
                            class="text-primary text-sm hover:underline"
                            type="button"
                            wire:click="resendOtp"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="resendOtp"
                            >
                                <span class="ph ph-envelope mr-1"></span>
                                {{ __('synauth::auth.2fa.resend_code', [], 'en') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="resendOtp"
                            >
                                <span class="ph ph-spinner-gap syn-spin mr-1"></span>
                                {{ __('synauth::auth.2fa.sending', [], 'en') }}
                            </span>
                        </button>
                    </div>
                @endif

                {{-- Backup code toggle for email OTP users --}}
                @if ($twoFactorMethod === 'email')
                    <div>
                        <button
                            class="text-primary text-sm hover:underline"
                            type="button"
                            wire:click="toggleBackupCodeInput"
                        >
                            @if ($showBackupCodeInput)
                                <span class="ph ph-envelope mr-1"></span>
                                {{ __('synauth::auth.2fa.use_email_code', [], 'en') }}
                            @else
                                <span class="ph ph-key mr-1"></span>
                                {{ __('synauth::auth.2fa.use_backup_code', [], 'en') }}
                            @endif
                        </button>
                    </div>
                @endif
            </div>
        </form>
    @endif

    @if (config('synapps.auth.features.passkeys', false))
        <script nonce="{{ csp_nonce() }}">
            (() => {
                const register = () => {
                    Alpine.data('synauthPasskeyLogin', () => {
                        // Kept outside Alpine's reactive proxy: native methods cannot be called through it.
                        let abortController = null;

                        const abortPending = () => {
                            if (abortController) {
                                abortController.abort();
                                abortController = null;
                            }
                        };

                        return {
                            supported: false,
                            busy: false,

                            async init() {
                                this.supported = window.PublicKeyCredential !== undefined &&
                                    typeof window.PublicKeyCredential.parseRequestOptionsFromJSON ===
                                    'function';

                                if (this.supported &&
                                    typeof window.PublicKeyCredential.isConditionalMediationAvailable ===
                                    'function' &&
                                    await window.PublicKeyCredential.isConditionalMediationAvailable()) {
                                    this.request('conditional');
                                }
                            },

                            destroy() {
                                abortPending();
                            },

                            signIn() {
                                abortPending();
                                this.request('optional');
                            },

                            async request(mediation) {
                                const optionsJson = await this.$wire.passkeyLoginOptions();

                                if (!optionsJson) {
                                    return;
                                }

                                const controller = new AbortController();
                                abortController = controller;
                                this.busy = mediation !== 'conditional';

                                try {
                                    const credential = await navigator.credentials.get({
                                        mediation,
                                        signal: controller.signal,
                                        publicKey: window.PublicKeyCredential
                                            .parseRequestOptionsFromJSON(JSON.parse(optionsJson)),
                                    });

                                    if (credential) {
                                        await this.$wire.loginWithPasskey(JSON.stringify(credential
                                        .toJSON()));
                                    }
                                } catch (error) {
                                    // NotAllowedError = the user cancelled; AbortError = we cancelled it.
                                    if (error.name !== 'NotAllowedError' && error.name !== 'AbortError') {
                                        console.warn('Passkey sign-in failed', error);
                                    }
                                } finally {
                                    if (abortController === controller) {
                                        abortController = null;
                                    }
                                    this.busy = false;
                                }
                            },
                        };
                    });
                };

                document.addEventListener('alpine:init', register);
                if (window.Alpine) {
                    register();
                }
            })();
        </script>
    @endif
</div>
