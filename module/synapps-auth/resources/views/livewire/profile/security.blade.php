<div class="container mx-auto px-4 py-8">
    <div class="mx-auto max-w-4xl">
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">{{ __('synauth::profile.security_page.heading') }}</h1>
            <p class="mt-2 text-sm text-gray-600">{{ __('synauth::profile.security_page.description') }}</p>
        </div>

        {{-- Success/Error Messages --}}
        <x-synapse-toastr />

        {{-- Profile Navigation --}}
        @include('synauth::components.profile-nav', ['current' => 'security', 'layout' => $layout])

        {{-- Password Change Section --}}
        <div class="card mb-6">
            <div class="card-body">
                <h2 class="mb-2 text-xl font-semibold">{{ __('synauth::profile.password.heading') }}</h2>
                <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.password.description') }}</p>

                @if (session('password_otp_sent'))
                    <x-synapse-alert
                        class="mb-4"
                        type="success"
                        :message="session('password_otp_sent')"
                    />
                @endif

                <form wire:submit="updatePassword">
                    {{-- New Password --}}
                    <div class="form-box required mb-4">
                        <label for="newPassword">{{ __('synauth::profile.password.new_password') }}</label>
                        <input
                            class="form-input @error('newPassword') has-error @enderror"
                            id="newPassword"
                            type="password"
                            wire:model="newPassword"
                            placeholder="{{ __('synauth::profile.password.new_password_placeholder') }}"
                            required
                        />
                        @error('newPassword')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Confirm Password --}}
                    <div class="form-box required mb-4">
                        <label
                            for="newPassword_confirmation">{{ __('synauth::profile.password.confirm_password') }}</label>
                        <input
                            class="form-input @error('newPassword_confirmation') has-error @enderror"
                            id="newPassword_confirmation"
                            type="password"
                            wire:model="newPassword_confirmation"
                            placeholder="{{ __('synauth::profile.password.confirm_password_placeholder') }}"
                            required
                        />
                        @error('newPassword_confirmation')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- OTP Field --}}
                    <div class="form-box required mb-6">
                        <label for="passwordOtp">{{ __('synauth::profile.password.otp') }}</label>
                        <div class="flex gap-3">
                            <input
                                class="form-input @error('passwordOtp') has-error @enderror flex-1"
                                id="passwordOtp"
                                type="text"
                                wire:model="passwordOtp"
                                placeholder="{{ __('synauth::profile.password.otp_placeholder') }}"
                                maxlength="6"
                                required
                            />
                            <button
                                class="btn secondary whitespace-nowrap"
                                type="button"
                                wire:click="sendPasswordOtp"
                                wire:loading.attr="disabled"
                            >
                                <span
                                    wire:loading.remove
                                    wire:target="sendPasswordOtp"
                                >
                                    {{ __('synauth::profile.password.send_otp') }}
                                </span>
                                <span
                                    wire:loading
                                    wire:target="sendPasswordOtp"
                                >
                                    {{ __('synauth::profile.password.sending_otp') }}
                                </span>
                            </button>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">{{ __('synauth::profile.password.otp_help') }}</p>
                        @error('passwordOtp')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Submit Button --}}
                    <div class="flex items-center justify-between border-t pt-6">
                        <div>
                            @error('password')
                                <p class="text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button
                            class="btn primary"
                            type="submit"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="updatePassword"
                            >
                                {{ __('synauth::profile.password.update') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="updatePassword"
                            >
                                {{ __('synauth::profile.password.updating') }}
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if (config('synapps.auth.features.two_factor'))
            {{-- Two-Factor Authentication Section --}}
            <div class="card">
                <div class="card-body">
                    <h2 class="mb-2 text-xl font-semibold">{{ __('synauth::profile.2fa.heading') }}</h2>
                    <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.2fa.description') }}</p>

                    <div class="syn-status-row">
                        <div>
                            <p class="font-medium text-gray-900">{{ __('synauth::profile.2fa.status') }}</p>
                            <p class="mt-1 text-sm text-gray-600">
                                @if ($twoFactorRequired)
                                    <x-synapse-badge
                                        color="info"
                                        size="sm"
                                    >
                                        {{ __('synauth::profile.2fa.required') }}
                                    </x-synapse-badge>
                                @elseif ($twoFactorEnabled)
                                    <x-synapse-badge
                                        color="success"
                                        size="sm"
                                    >
                                        {{ __('synauth::profile.2fa.enabled') }}
                                    </x-synapse-badge>
                                @else
                                    <x-synapse-badge
                                        color="gray"
                                        size="sm"
                                    >
                                        {{ __('synauth::profile.2fa.disabled') }}
                                    </x-synapse-badge>
                                @endif
                            </p>
                        </div>

                        <div>
                            @if ($twoFactorEnabled)
                                {{-- 2FA is enabled --}}
                                @if ($twoFactorRequired)
                                    {{-- Dev users cannot disable 2FA --}}
                                    <p class="text-sm italic text-gray-500">
                                        {{ __('synauth::profile.2fa.disable_dev_warning') }}
                                    </p>
                                @else
                                    {{-- Regular users can disable 2FA --}}
                                    <button
                                        class="btn danger"
                                        type="button"
                                        wire:click="showDisable2faModal"
                                    >
                                        {{ __('synauth::profile.2fa.disable') }}
                                    </button>
                                @endif
                            @else
                                {{-- 2FA is not enabled - show enable button --}}
                                <button
                                    class="btn primary"
                                    type="button"
                                    wire:click="showEnable2faModal"
                                >
                                    {{ __('synauth::profile.2fa.enable') }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if (config('synapps.auth.features.totp'))
            {{-- TOTP Authenticator Section --}}
            <div class="card mt-6">
                <div class="card-body">
                    <h2 class="mb-2 text-xl font-semibold">{{ __('synauth::profile.totp.heading') }}</h2>
                    <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.totp.description') }}</p>

                    <div class="syn-status-row">
                        <div>
                            <p class="font-medium text-gray-900">{{ __('synauth::profile.totp.status') }}</p>
                            <div class="mt-1 flex items-center gap-2">
                                @if ($totpEnabled)
                                    <x-synapse-badge
                                        color="success"
                                        size="sm"
                                    >
                                        {{ __('synauth::profile.totp.enabled') }}
                                    </x-synapse-badge>
                                    <span class="text-sm text-gray-600">
                                        {{ __('synauth::profile.totp.backup_codes_available', ['count' => $availableBackupCodes]) }}
                                    </span>
                                @else
                                    <x-synapse-badge
                                        color="gray"
                                        size="sm"
                                    >
                                        {{ __('synauth::profile.totp.disabled') }}
                                    </x-synapse-badge>
                                @endif
                            </div>
                        </div>

                        <div class="flex gap-2">
                            @if ($totpEnabled)
                                <button
                                    class="btn secondary"
                                    type="button"
                                    wire:click="showRegenerateBackupCodesModal"
                                >
                                    {{ __('synauth::profile.totp.regenerate_codes') }}
                                </button>
                                <button
                                    class="btn danger"
                                    type="button"
                                    wire:click="showDisableTotpModal"
                                >
                                    {{ __('synauth::profile.totp.disable') }}
                                </button>
                            @else
                                <button
                                    class="btn primary"
                                    type="button"
                                    wire:click="startTotpSetup"
                                >
                                    {{ __('synauth::profile.totp.setup') }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if (config('synapps.auth.features.passkeys', false))
            <livewire:synauth-profile.passkeys />
        @endif
    </div>

    {{-- Enable 2FA Modal --}}
    <x-synapse-modal name="enable-2fa">
        <div class="p-6">
            <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.2fa.enable_title') }}</h3>
            <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.2fa.enable_description') }}</p>

            @if (session('2fa_otp_sent'))
                <x-synapse-alert
                    class="mb-4"
                    type="success"
                    :message="session('2fa_otp_sent')"
                />
            @endif

            <form wire:submit="enable2fa">
                <div class="form-box required mb-6">
                    <label for="twoFactorOtp">{{ __('synauth::profile.2fa.otp') }}</label>
                    <div class="flex gap-3">
                        <input
                            class="form-input @error('twoFactorOtp') has-error @enderror flex-1"
                            id="twoFactorOtp"
                            type="text"
                            wire:model="twoFactorOtp"
                            placeholder="{{ __('synauth::profile.2fa.otp_placeholder') }}"
                            maxlength="6"
                            required
                        />
                        <button
                            class="btn secondary whitespace-nowrap"
                            type="button"
                            wire:click="send2faOtp"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="send2faOtp"
                            >
                                {{ __('synauth::profile.2fa.send_otp') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="send2faOtp"
                            >
                                {{ __('synauth::profile.loading') }}
                            </span>
                        </button>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">{{ __('synauth::profile.2fa.otp_help') }}</p>
                    @error('twoFactorOtp')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <button
                        class="btn secondary"
                        type="button"
                        @click="$dispatch('close-modal-enable-2fa')"
                        wire:click="cancel2faModal"
                    >
                        {{ __('synauth::profile.2fa.cancel') }}
                    </button>
                    <button
                        class="btn primary"
                        type="submit"
                        wire:loading.attr="disabled"
                    >
                        <span
                            wire:loading.remove
                            wire:target="enable2fa"
                        >
                            {{ __('synauth::profile.2fa.verify') }}
                        </span>
                        <span
                            wire:loading
                            wire:target="enable2fa"
                        >
                            {{ __('synauth::profile.2fa.enabling') }}
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </x-synapse-modal>

    {{-- Disable 2FA Modal --}}
    <x-synapse-modal name="disable-2fa">
        <div class="p-6">
            <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.2fa.disable_title') }}</h3>
            <p class="mb-2 text-sm text-gray-600">{{ __('synauth::profile.2fa.disable_description') }}</p>
            <p class="mb-6 text-sm text-yellow-600">
                <strong>{{ __('synauth::profile.2fa.disable_warning') }}</strong>
            </p>

            @if (session('2fa_otp_sent'))
                <x-synapse-alert
                    class="mb-4"
                    type="success"
                    :message="session('2fa_otp_sent')"
                />
            @endif

            <form wire:submit="disable2fa">
                <div class="form-box required mb-6">
                    <label for="twoFactorOtp">{{ __('synauth::profile.2fa.otp') }}</label>
                    <div class="flex gap-3">
                        <input
                            class="form-input @error('twoFactorOtp') has-error @enderror flex-1"
                            id="twoFactorOtp"
                            type="text"
                            wire:model="twoFactorOtp"
                            placeholder="{{ __('synauth::profile.2fa.otp_placeholder') }}"
                            maxlength="6"
                            required
                        />
                        <button
                            class="btn secondary whitespace-nowrap"
                            type="button"
                            wire:click="send2faOtp"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="send2faOtp"
                            >
                                {{ __('synauth::profile.2fa.send_otp') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="send2faOtp"
                            >
                                {{ __('synauth::profile.loading') }}
                            </span>
                        </button>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">{{ __('synauth::profile.2fa.otp_help') }}</p>
                    @error('twoFactorOtp')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <button
                        class="btn secondary"
                        type="button"
                        @click="$dispatch('close-modal-disable-2fa')"
                        wire:click="cancel2faModal"
                    >
                        {{ __('synauth::profile.2fa.cancel') }}
                    </button>
                    <button
                        class="btn danger"
                        type="submit"
                        wire:loading.attr="disabled"
                    >
                        <span
                            wire:loading.remove
                            wire:target="disable2fa"
                        >
                            {{ __('synauth::profile.2fa.verify_disable') }}
                        </span>
                        <span
                            wire:loading
                            wire:target="disable2fa"
                        >
                            {{ __('synauth::profile.2fa.disabling') }}
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </x-synapse-modal>

    {{-- TOTP Setup Modal (3-step) --}}
    <x-synapse-modal
        name="totp-setup"
        size="lg"
    >
        <div class="p-6">
            @if ($totpSetupStep === 'qr')
                {{-- Step 1: QR Code --}}
                <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.totp.setup_title') }}</h3>
                <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.totp.setup_description') }}</p>

                <div class="mb-6 text-center">
                    <div class="mx-auto inline-block rounded-lg bg-white p-4">{!! $totpQrCode !!}</div>
                </div>

                <div class="mb-6 rounded-lg bg-gray-50 p-4">
                    <p class="mb-2 text-sm font-medium text-gray-700">{{ __('synauth::profile.totp.manual_entry') }}
                    </p>
                    <code class="block break-all text-sm text-gray-900">{{ $totpSecret }}</code>
                </div>

                <div class="flex justify-end gap-3">
                    <button
                        class="btn secondary"
                        type="button"
                        @click="$dispatch('close-modal-totp-setup')"
                        wire:click="cancelTotpSetup"
                    >
                        {{ __('synauth::profile.totp.cancel') }}
                    </button>
                    <button
                        class="btn primary"
                        type="button"
                        wire:click="proceedToVerifyTotp"
                    >
                        {{ __('synauth::profile.totp.next') }}
                    </button>
                </div>
            @elseif ($totpSetupStep === 'verify')
                {{-- Step 2: Verify Code --}}
                <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.totp.verify_title') }}</h3>
                <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.totp.verify_description') }}</p>

                <form wire:submit="completeTotpSetup">
                    <div class="form-box required mb-6">
                        <label for="totpVerificationCode">{{ __('synauth::profile.totp.code') }}</label>
                        <input
                            class="form-input @error('totpVerificationCode') has-error @enderror"
                            id="totpVerificationCode"
                            type="text"
                            wire:model="totpVerificationCode"
                            placeholder="{{ __('synauth::profile.totp.code_placeholder') }}"
                            maxlength="6"
                            autofocus
                            required
                        />
                        @error('totpVerificationCode')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-3">
                        <button
                            class="btn secondary"
                            type="button"
                            @click="$dispatch('close-modal-totp-setup')"
                            wire:click="cancelTotpSetup"
                        >
                            {{ __('synauth::profile.totp.cancel') }}
                        </button>
                        <button
                            class="btn primary"
                            type="submit"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="completeTotpSetup"
                            >
                                {{ __('synauth::profile.totp.verify') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="completeTotpSetup"
                            >
                                {{ __('synauth::profile.totp.verifying') }}
                            </span>
                        </button>
                    </div>
                </form>
            @elseif ($totpSetupStep === 'complete')
                {{-- Step 3: Backup Codes --}}
                <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.totp.backup_codes_title') }}</h3>
                <p class="mb-2 text-sm text-gray-600">{{ __('synauth::profile.totp.backup_codes_description') }}</p>
                <p class="mb-6 text-sm font-semibold text-yellow-600">
                    {{ __('synauth::profile.totp.backup_codes_warning') }}</p>

                <div class="mb-6 grid grid-cols-2 gap-2 rounded-lg bg-gray-50 p-4">
                    @foreach ($totpBackupCodes as $code)
                        <code class="block text-sm font-mono text-gray-900">{{ $code }}</code>
                    @endforeach
                </div>

                <div class="flex justify-end">
                    <button
                        class="btn primary"
                        type="button"
                        @click="$dispatch('close-modal-totp-setup')"
                        wire:click="finishTotpSetup"
                    >
                        {{ __('synauth::profile.totp.done') }}
                    </button>
                </div>
            @endif
        </div>
    </x-synapse-modal>

    {{-- Disable TOTP Modal --}}
    <x-synapse-modal name="disable-totp">
        <div class="p-6">
            <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.totp.disable_title') }}</h3>
            <p class="mb-2 text-sm text-gray-600">{{ __('synauth::profile.totp.disable_description') }}</p>
            <p class="mb-6 text-sm font-semibold text-yellow-600">{{ __('synauth::profile.totp.disable_warning') }}
            </p>

            <form wire:submit="disableTotp">
                <div class="form-box required mb-6">
                    <label for="totpDisableCode">{{ __('synauth::profile.totp.verification_code') }}</label>
                    <input
                        class="form-input @error('totpDisableCode') has-error @enderror"
                        id="totpDisableCode"
                        type="text"
                        wire:model="totpDisableCode"
                        placeholder="{{ __('synauth::profile.totp.verification_code_placeholder') }}"
                        required
                    />
                    <p class="mt-1 text-sm text-gray-500">{{ __('synauth::profile.totp.verification_code_help') }}</p>
                    @error('totpDisableCode')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <button
                        class="btn secondary"
                        type="button"
                        @click="$dispatch('close-modal-disable-totp')"
                    >
                        {{ __('synauth::profile.totp.cancel') }}
                    </button>
                    <button
                        class="btn danger"
                        type="submit"
                        wire:loading.attr="disabled"
                    >
                        <span
                            wire:loading.remove
                            wire:target="disableTotp"
                        >
                            {{ __('synauth::profile.totp.disable_confirm') }}
                        </span>
                        <span
                            wire:loading
                            wire:target="disableTotp"
                        >
                            {{ __('synauth::profile.totp.disabling') }}
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </x-synapse-modal>

    {{-- Regenerate Backup Codes Modal --}}
    <x-synapse-modal name="regenerate-backup-codes">
        <div class="p-6">
            @if ($showBackupCodesModal)
                {{-- Show new backup codes --}}
                <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.totp.new_backup_codes_title') }}</h3>
                <p class="mb-2 text-sm text-gray-600">{{ __('synauth::profile.totp.new_backup_codes_description') }}
                </p>
                <p class="mb-6 text-sm font-semibold text-yellow-600">
                    {{ __('synauth::profile.totp.backup_codes_warning') }}
                </p>

                <div class="mb-6 grid grid-cols-2 gap-2 rounded-lg bg-gray-50 p-4">
                    @foreach ($totpBackupCodes as $code)
                        <code class="block text-sm font-mono text-gray-900">{{ $code }}</code>
                    @endforeach
                </div>

                <div class="flex justify-end">
                    <button
                        class="btn primary"
                        type="button"
                        @click="$dispatch('close-modal-regenerate-backup-codes')"
                        wire:click="closeBackupCodesModal"
                    >
                        {{ __('synauth::profile.totp.done') }}
                    </button>
                </div>
            @else
                {{-- Request verification code --}}
                <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.totp.regenerate_codes_title') }}</h3>
                <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.totp.regenerate_codes_description') }}
                </p>

                <form wire:submit="regenerateBackupCodes">
                    <div class="form-box required mb-6">
                        <label
                            for="regenerateBackupCodesCode">{{ __('synauth::profile.totp.verification_code') }}</label>
                        <input
                            class="form-input @error('regenerateBackupCodesCode') has-error @enderror"
                            id="regenerateBackupCodesCode"
                            type="text"
                            wire:model="regenerateBackupCodesCode"
                            placeholder="{{ __('synauth::profile.totp.verification_code_placeholder') }}"
                            required
                        />
                        <p class="mt-1 text-sm text-gray-500">{{ __('synauth::profile.totp.verification_code_help') }}
                        </p>
                        @error('regenerateBackupCodesCode')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-3">
                        <button
                            class="btn secondary"
                            type="button"
                            @click="$dispatch('close-modal-regenerate-backup-codes')"
                        >
                            {{ __('synauth::profile.totp.cancel') }}
                        </button>
                        <button
                            class="btn primary"
                            type="submit"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="regenerateBackupCodes"
                            >
                                {{ __('synauth::profile.totp.regenerate') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="regenerateBackupCodes"
                            >
                                {{ __('synauth::profile.totp.regenerating') }}
                            </span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </x-synapse-modal>
</div>
