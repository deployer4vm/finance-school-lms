@props(['page', 'action' => null])

@php
    $recaptchaService = app(\VmEngine\SynAuth\Services\RecaptchaService::class);
    $isEnabled = $recaptchaService->isEnabledForPage($page);
    $version = $recaptchaService->getVersion();
    $siteKey = $recaptchaService->getSiteKey();
    $action = $action ?? $page;
@endphp

@if ($isEnabled && $siteKey)
    @if ($version === 'v2')
        {{-- reCAPTCHA v2 Checkbox --}}
        <div class="form-box">
            <div
                class="g-recaptcha"
                data-sitekey="{{ $siteKey }}"
                data-callback="onRecaptchaSuccess_{{ $page }}"
                data-expired-callback="onRecaptchaExpired_{{ $page }}"
                wire:ignore
            ></div>
            <input
                id="recaptcha-token-{{ $page }}"
                name="recaptcha_token"
                type="hidden"
                wire:model="recaptchaToken"
            />
            @error('recaptchaToken')
                <p class="form-error-message">{{ $message }}</p>
            @enderror
        </div>

        @once
            @push('scripts')
                <script
                    src="https://www.google.com/recaptcha/api.js"
                    async
                    defer
                ></script>
                <script nonce="{{ csp_nonce() }}">
                    function setRecaptchaToken_{{ $page }}(token) {
                        if (typeof Livewire === 'undefined') {
                            console.warn('Livewire not ready');
                            return;
                        }

                        const input = document.getElementById('recaptcha-token-{{ $page }}');
                        if (!input) return;

                        const wireId = input.closest('[wire\\:id]')?.getAttribute('wire:id');
                        if (!wireId) return;

                        const component = Livewire.find(wireId);
                        if (component) {
                            component.set('recaptchaToken', token, false); // false = don't commit immediately
                        }
                    }

                    function onRecaptchaSuccess_{{ $page }}(token) {
                        setRecaptchaToken_{{ $page }}(token);
                    }

                    function onRecaptchaExpired_{{ $page }}() {
                        setRecaptchaToken_{{ $page }}('');
                    }

                    // Listen for reset event from Livewire
                    document.addEventListener('livewire:init', () => {
                        Livewire.on('reset-recaptcha-{{ $page }}', () => {
                            if (typeof grecaptcha !== 'undefined') {
                                grecaptcha.reset();
                            }
                        });
                    });
                </script>
            @endpush
        @endonce
    @else
        {{-- reCAPTCHA v3 Invisible --}}
        <input
            id="recaptcha-token-{{ $page }}"
            name="recaptcha_token"
            type="hidden"
            wire:model="recaptchaToken"
        />

        @once
            @push('scripts')
                <script src="https://www.google.com/recaptcha/api.js?render={{ $siteKey }}"></script>
                <script nonce="{{ csp_nonce() }}">
                    function setRecaptchaToken_{{ $page }}(token) {
                        if (typeof Livewire === 'undefined') {
                            console.warn('Livewire not ready');
                            return;
                        }

                        const input = document.getElementById('recaptcha-token-{{ $page }}');
                        if (!input) return;

                        const wireId = input.closest('[wire\\:id]')?.getAttribute('wire:id');
                        if (!wireId) return;

                        const component = Livewire.find(wireId);
                        if (component) {
                            component.set('recaptchaToken', token, false); // false = don't commit immediately
                        }
                    }

                    function executeRecaptcha_{{ $page }}() {
                        grecaptcha.ready(function() {
                            grecaptcha.execute('{{ $siteKey }}', {
                                    action: '{{ $action }}'
                                })
                                .then(function(token) {
                                    setRecaptchaToken_{{ $page }}(token);
                                });
                        });
                    }

                    document.addEventListener('DOMContentLoaded', function() {
                        // Generate token on page load
                        executeRecaptcha_{{ $page }}();
                    });

                    // Listen for reset event from Livewire
                    document.addEventListener('livewire:init', () => {
                        Livewire.on('reset-recaptcha-{{ $page }}', () => {
                            executeRecaptcha_{{ $page }}();
                        });
                    });
                </script>
            @endpush
        @endonce
    @endif
@endif
