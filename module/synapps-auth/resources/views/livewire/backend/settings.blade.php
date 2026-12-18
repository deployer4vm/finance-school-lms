<div x-data="{ pageName: '{{ __('auth::menu.be.settings') }}', isHome: false }">
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <div class="space-y-5 sm:space-y-6">
        {{-- Tab Navigation --}}
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="syn-tabs">
                <button
                    class="syn-tab @if ($activeTab === 'security') syn-tab-active @endif"
                    type="button"
                    wire:click="$set('activeTab', 'security')"
                >
                    <span class="ph ph-shield-check mr-2"></span>
                    {{ __('synauth::recaptcha.tabs.security') }}
                </button>
                <button
                    class="syn-tab @if ($activeTab === 'general') syn-tab-active @endif"
                    type="button"
                    wire:click="$set('activeTab', 'general')"
                >
                    <span class="ph ph-gear mr-2"></span>
                    {{ __('synauth::recaptcha.tabs.general') }}
                </button>
            </div>
        </div>

        {{-- Security Tab Content --}}
        @if ($activeTab === 'security')
            <x-synapse-panel :title="__('synauth::recaptcha.title')">
                <div class="syn-panel-body">
                    <form wire:submit="save">
                        <div class="space-y-4 p-5 sm:p-6">
                            {{-- Enable/Disable --}}
                            <div class="form-box">
                                <label
                                    class="flex cursor-pointer items-center"
                                    for="enabled"
                                >
                                    <input
                                        class="form-checkbox"
                                        id="enabled"
                                        type="checkbox"
                                        wire:model.live="enabled"
                                    />
                                    <span class="ml-2">{{ __('synauth::recaptcha.fields.enabled') }}</span>
                                </label>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                    {{ __('synauth::recaptcha.fields.enabled_help') }}
                                </p>
                            </div>

                            @if ($enabled)
                                {{-- Version Selection --}}
                                <div class="form-box required">
                                    <label for="version">{{ __('synauth::recaptcha.fields.version') }}</label>
                                    <div class="mt-2 space-y-2">
                                        <label class="flex cursor-pointer items-center">
                                            <input
                                                class="form-radio"
                                                name="version"
                                                type="radio"
                                                value="v2"
                                                wire:model.live="version"
                                            />
                                            <span class="ml-2">reCAPTCHA v2 (Checkbox)</span>
                                        </label>
                                        <label class="flex cursor-pointer items-center">
                                            <input
                                                class="form-radio"
                                                name="version"
                                                type="radio"
                                                value="v3"
                                                wire:model.live="version"
                                            />
                                            <span class="ml-2">reCAPTCHA v3 (Invisible)</span>
                                        </label>
                                    </div>
                                    @error('version')
                                        <p class="form-error-message">{{ $message }}</p>
                                    @enderror
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('synauth::recaptcha.fields.version_help') }}
                                    </p>
                                </div>

                                {{-- Site Key --}}
                                <div class="form-box required">
                                    <label for="siteKey">{{ __('synauth::recaptcha.fields.site_key') }}</label>
                                    <input
                                        class="form-input @error('siteKey') has-error @enderror"
                                        id="siteKey"
                                        type="text"
                                        wire:model="siteKey"
                                        placeholder="6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI"
                                    />
                                    @error('siteKey')
                                        <p class="form-error-message">{{ $message }}</p>
                                    @enderror
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('synauth::recaptcha.fields.site_key_help') }}
                                    </p>
                                </div>

                                {{-- Secret Key --}}
                                <div class="form-box required">
                                    <label for="secretKey">{{ __('synauth::recaptcha.fields.secret_key') }}</label>
                                    <div class="input-group">
                                        <input
                                            class="form-input @error('secretKey') has-error @enderror"
                                            id="secretKey"
                                            type="{{ $showSecretKey ? 'text' : 'password' }}"
                                            wire:model="secretKey"
                                            placeholder="{{ __('synauth::recaptcha.fields.secret_key_placeholder') }}"
                                        />
                                        <button
                                            class="input-group-item right"
                                            type="button"
                                            wire:click="$toggle('showSecretKey')"
                                        >
                                            <span class="ph ph-{{ $showSecretKey ? 'eye-slash' : 'eye' }}"></span>
                                        </button>
                                    </div>
                                    @error('secretKey')
                                        <p class="form-error-message">{{ $message }}</p>
                                    @enderror
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('synauth::recaptcha.fields.secret_key_help') }}
                                    </p>
                                </div>

                                {{-- v3 Threshold (only for v3) --}}
                                @if ($version === 'v3')
                                    <div class="form-box required">
                                        <label for="v3Threshold">
                                            {{ __('synauth::recaptcha.fields.v3_threshold') }}
                                            <span class="font-normal text-sm">({{ $v3Threshold }})</span>
                                        </label>
                                        <input
                                            class="form-input @error('v3Threshold') has-error @enderror"
                                            id="v3Threshold"
                                            type="range"
                                            min="0"
                                            max="1"
                                            step="0.1"
                                            wire:model.live="v3Threshold"
                                        />
                                        @error('v3Threshold')
                                            <p class="form-error-message">{{ $message }}</p>
                                        @enderror
                                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                            {{ __('synauth::recaptcha.fields.v3_threshold_help') }}
                                        </p>
                                    </div>
                                @endif

                                {{-- Pages Selection --}}
                                <div class="form-box">
                                    <label>{{ __('synauth::recaptcha.fields.pages') }}</label>
                                    <div class="mt-2 space-y-2">
                                        <label class="flex cursor-pointer items-center">
                                            <input
                                                class="form-checkbox"
                                                type="checkbox"
                                                value="login"
                                                wire:model="pages"
                                            />
                                            <span class="ml-2">{{ __('synauth::recaptcha.pages.login') }}</span>
                                        </label>
                                        <label class="flex cursor-pointer items-center">
                                            <input
                                                class="form-checkbox"
                                                type="checkbox"
                                                value="register"
                                                wire:model="pages"
                                            />
                                            <span class="ml-2">{{ __('synauth::recaptcha.pages.register') }}</span>
                                        </label>
                                    </div>
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('synauth::recaptcha.fields.pages_help') }}
                                    </p>
                                </div>
                            @endif
                        </div>

                        <div class="syn-panel-footer">
                            <button
                                class="btn primary"
                                type="submit"
                                wire:loading.attr="disabled"
                            >
                                <span
                                    wire:loading.remove
                                    wire:target="save"
                                >
                                    <span class="ph ph-floppy-disk"></span>
                                    {{ __('synauth::recaptcha.actions.save') }}
                                </span>
                                <span
                                    wire:loading
                                    wire:target="save"
                                >
                                    <span class="ph ph-spinner-gap syn-spin"></span>
                                    {{ __('synauth::recaptcha.actions.saving') }}
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </x-synapse-panel>
        @endif

        {{-- General Tab Content --}}
        @if ($activeTab === 'general')
            <x-synapse-panel>
                <div class="p-5 text-center sm:p-6">
                    <p class="text-gray-600 dark:text-gray-400">
                        General settings coming soon...
                    </p>
                </div>
            </x-synapse-panel>
        @endif
    </div>
</div>
