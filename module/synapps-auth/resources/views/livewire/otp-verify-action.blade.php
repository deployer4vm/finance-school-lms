<div>
    <x-synapse-modal
        :name="$modalName"
        maxWidth="md"
    >
        <div class="p-6">
            <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::otp_protect.heading') }}</h3>
            <p class="mb-6 text-sm text-gray-600">
                @if ($otpMethod === 'totp')
                    {{ __('synauth::otp_protect.totp_instruction') }}
                @else
                    {{ __('synauth::otp_protect.email_instruction') }}
                @endif
            </p>

            @if ($errorMessage)
                <x-synapse-alert
                    class="mb-4"
                    type="danger"
                    :message="$errorMessage"
                />
            @endif

            @if ($successMessage)
                <x-synapse-alert
                    class="mb-4"
                    type="success"
                    :message="$successMessage"
                />
            @endif

            <form wire:submit="verifyOtp">
                <div class="form-box required mb-6">
                    <label for="otp-verify-{{ $modalName }}">
                        @if ($showBackupCodeInput)
                            {{ __('synauth::otp_protect.use_backup_code') }}
                        @else
                            {{ __('synauth::otp_protect.code_label') }}
                        @endif
                    </label>

                    @if ($otpMethod === 'email')
                        <div class="flex gap-3">
                            <input
                                class="form-input @error('otpCode') has-error @enderror flex-1"
                                id="otp-verify-{{ $modalName }}"
                                type="text"
                                wire:model="otpCode"
                                autofocus
                                @if ($showBackupCodeInput)
                            placeholder="{{ __('synauth::otp_protect.backup_code_placeholder') }}"
                        @else
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            placeholder="{{ __('synauth::otp_protect.code_placeholder') }}"
                    @endif
                    required
                    />
                    @if (!$showBackupCodeInput)
                        <button
                            class="btn secondary whitespace-nowrap"
                            type="button"
                            wire:click="sendOtp"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="sendOtp"
                            >
                                {{ $otpSent ? __('synauth::otp_protect.resend_otp') : __('synauth::otp_protect.send_otp') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="sendOtp"
                            >
                                {{ __('synauth::otp_protect.sending_otp') }}
                            </span>
                        </button>
                    @endif
                </div>
                @if (!$showBackupCodeInput)
                    <p class="mt-1 text-sm text-gray-500">{{ __('synauth::otp_protect.otp_help') }}</p>
                @endif
            @else
                {{-- TOTP: Simple input --}}
                <input
                    class="form-input @error('otpCode') has-error @enderror"
                    id="otp-verify-{{ $modalName }}"
                    type="text"
                    wire:model="otpCode"
                    autofocus
                    @if ($showBackupCodeInput)
                placeholder="{{ __('synauth::otp_protect.backup_code_placeholder') }}"
            @else
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                placeholder="{{ __('synauth::otp_protect.code_placeholder') }}"
                @endif
                required
                />
                @endif

                @error('otpCode')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
        </div>

        <div class="flex justify-end gap-3">
            <button
                class="btn secondary"
                type="button"
                wire:click="cancel"
            >
                {{ __('synauth::otp_protect.cancel') }}
            </button>
            <button
                class="btn primary"
                type="submit"
                wire:loading.attr="disabled"
            >
                <span
                    wire:loading.remove
                    wire:target="verifyOtp"
                >
                    {{ __('synauth::otp_protect.verify') }}
                </span>
                <span
                    wire:loading
                    wire:target="verifyOtp"
                >
                    {{ __('synauth::otp_protect.verifying') }}
                </span>
            </button>
        </div>

        {{-- Toggle between app code and backup code --}}
        <div class="mt-4 text-center text-sm">
            <button
                class="text-primary hover:underline"
                type="button"
                wire:click="toggleBackupCodeInput"
            >
                @if ($showBackupCodeInput)
                    @if ($otpMethod === 'totp')
                        {{ __('synauth::otp_protect.use_app_code') }}
                    @else
                        {{ __('synauth::otp_protect.method_email') }}
                    @endif
                @else
                    {{ __('synauth::otp_protect.use_backup_code') }}
                @endif
            </button>
        </div>
        </form>
</div>
</x-synapse-modal>
</div>
