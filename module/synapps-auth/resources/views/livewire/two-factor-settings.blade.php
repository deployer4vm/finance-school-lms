<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <div class="card">
            <div class="card-header">
                <h2 class="text-xl font-bold">
                    <span class="ph ph-shield-check mr-2"></span>
                    Two-Factor Authentication
                </h2>
                <p class="text-sm mt-1">
                    Add an extra layer of security to your account
                </p>
            </div>

            <div class="card-body space-y-6">
                {{-- Success Message --}}
                @if ($successMessage)
                    <x-synapse-alert
                        type="success"
                        :message="$successMessage"
                    />
                @endif

                {{-- Error Message --}}
                @if ($errorMessage)
                    <x-synapse-alert
                        type="danger"
                        :message="$errorMessage"
                    />
                @endif

                {{-- Current Status --}}
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div>
                        <h3 class="font-semibold">Status</h3>
                        <p class="text-sm">
                            @if ($twoFactorEnabled)
                                <span class="text-green-600 dark:text-green-400">
                                    <span class="ph ph-check-circle mr-1"></span>
                                    Two-factor authentication is enabled
                                </span>
                            @else
                                <span class="text-gray-600 dark:text-gray-400">
                                    <span class="ph ph-x-circle mr-1"></span>
                                    Two-factor authentication is disabled
                                </span>
                            @endif
                        </p>
                    </div>
                    <div>
                        @if ($twoFactorEnabled)
                            @if ($canDisable)
                                <button
                                    class="btn danger"
                                    type="button"
                                    wire:click="startDisable"
                                    wire:loading.attr="disabled"
                                >
                                    <span class="ph ph-shield-slash mr-1"></span>
                                    Disable
                                </button>
                            @else
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    Required for your role
                                </span>
                            @endif
                        @else
                            <button
                                class="btn primary"
                                type="button"
                                wire:click="startEnable"
                                wire:loading.attr="disabled"
                            >
                                <span
                                    wire:loading.remove
                                    wire:target="startEnable"
                                >
                                    <span class="ph ph-shield-check mr-1"></span>
                                    Enable 2FA
                                </span>
                                <span
                                    wire:loading
                                    wire:target="startEnable"
                                >
                                    <span class="ph ph-spinner-gap syn-spin mr-1"></span>
                                    Loading...
                                </span>
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Enable 2FA Form --}}
                @if ($showEnableForm)
                    <div class="border border-primary/20 dark:border-primary/40 rounded-lg p-6 space-y-4">
                        <div>
                            <h3 class="font-semibold text-lg mb-2">
                                <span class="ph ph-envelope-open mr-2"></span>
                                Verify Your Email
                            </h3>
                            <p class="text-sm">
                                We've sent a 6-digit verification code to your email address. Please enter it below to
                                enable two-factor authentication.
                            </p>
                        </div>

                        <form wire:submit="enable">
                            <div class="form-box required">
                                <label for="verificationCode">Verification Code</label>
                                <input
                                    class="form-input text-center text-2xl font-bold tracking-widest @error('verificationCode') has-error @enderror"
                                    id="verificationCode"
                                    name="verificationCode"
                                    type="text"
                                    wire:model="verificationCode"
                                    inputmode="numeric"
                                    pattern="[0-9]{6}"
                                    maxlength="6"
                                    required
                                    autofocus
                                    placeholder="000000"
                                />
                                @error('verificationCode')
                                    <p class="form-error-message">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-box flex gap-3">
                                <button
                                    class="btn secondary flex-1"
                                    type="button"
                                    wire:click="cancelEnable"
                                >
                                    <span class="ph ph-x"></span> Cancel
                                </button>
                                <button
                                    class="btn primary flex-1"
                                    type="submit"
                                    wire:loading.attr="disabled"
                                >
                                    <span
                                        wire:loading.remove
                                        wire:target="enable"
                                    >
                                        <span class="ph ph-check"></span> Enable 2FA
                                    </span>
                                    <span
                                        wire:loading
                                        wire:target="enable"
                                    >
                                        <span class="ph ph-spinner-gap syn-spin"></span> Enabling...
                                    </span>
                                </button>
                            </div>

                            <div class="text-center mt-4">
                                <button
                                    class="text-sm text-primary hover:underline"
                                    type="button"
                                    wire:click="resendCode"
                                    wire:loading.attr="disabled"
                                >
                                    <span
                                        wire:loading.remove
                                        wire:target="resendCode"
                                    >
                                        <span class="ph ph-envelope mr-1"></span>
                                        Resend Code
                                    </span>
                                    <span
                                        wire:loading
                                        wire:target="resendCode"
                                    >
                                        <span class="ph ph-spinner-gap syn-spin mr-1"></span>
                                        Sending...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                {{-- Disable 2FA Form --}}
                @if ($showDisableForm)
                    <div class="border border-danger/20 dark:border-danger/40 rounded-lg p-6 space-y-4">
                        <div>
                            <h3 class="font-semibold text-lg mb-2 text-danger">
                                <span class="ph ph-warning mr-2"></span>
                                Disable Two-Factor Authentication
                            </h3>
                            <p class="text-sm">
                                Please enter your password to confirm that you want to disable two-factor
                                authentication. This will make your account less secure.
                            </p>
                        </div>

                        <form wire:submit="disable">
                            <div class="form-box required">
                                <label for="password">Current Password</label>
                                <x-synapse-password
                                    @class(['has-error' => $errors->has('password')])
                                    id="password"
                                    name="password"
                                    wire:model="password"
                                    required
                                    placeholder="Enter your password"
                                ></x-synapse-password>
                                @error('password')
                                    <p class="form-error-message">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-box flex gap-3">
                                <button
                                    class="btn secondary flex-1"
                                    type="button"
                                    wire:click="cancelDisable"
                                >
                                    <span class="ph ph-x"></span> Cancel
                                </button>
                                <button
                                    class="btn danger flex-1"
                                    type="submit"
                                    wire:loading.attr="disabled"
                                >
                                    <span
                                        wire:loading.remove
                                        wire:target="disable"
                                    >
                                        <span class="ph ph-shield-slash"></span> Disable 2FA
                                    </span>
                                    <span
                                        wire:loading
                                        wire:target="disable"
                                    >
                                        <span class="ph ph-spinner-gap syn-spin"></span> Disabling...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                {{-- Information Section --}}
                @if (!$showEnableForm && !$showDisableForm)
                    <div class="space-y-4">
                        <h3 class="font-semibold">How It Works</h3>
                        <ul class="space-y-2 text-sm">
                            <li class="flex items-start gap-2">
                                <span class="ph ph-check text-primary mt-1"></span>
                                <span>When enabled, you'll need to enter a verification code sent to your email each
                                    time you log in.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="ph ph-check text-primary mt-1"></span>
                                <span>This adds an extra layer of security to protect your account from unauthorized
                                    access.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="ph ph-check text-primary mt-1"></span>
                                <span>Verification codes expire after
                                    {{ config('synapps.auth.security.otp_expiry_minutes', 10) }} minutes.</span>
                            </li>
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
