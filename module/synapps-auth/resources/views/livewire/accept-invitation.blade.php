<div>
    @if ($state === 'valid')
        <form wire:submit="accept">
            <div class="mb-6 text-center">
                <h2 class="mb-2 text-2xl font-bold">{{ __('synauth::invitations.accept.title') }}</h2>
                <p class="text-sm">{{ __('synauth::invitations.accept.subtitle', ['name' => $name]) }}</p>
            </div>

            <div class="form-box">
                <label for="email">{{ __('synauth::invitations.accept.email') }}</label>
                <div class="input-group">
                    <span class="input-group-item left">
                        <span
                            class="ph ph-envelope"
                            aria-hidden="true"
                        ></span>
                    </span>
                    <input
                        class="form-input pl-[62px]! bg-gray-50 dark:bg-gray-700"
                        id="email"
                        type="email"
                        value="{{ $email }}"
                        autocomplete="username"
                        readonly
                    />
                </div>
            </div>

            <div class="form-box required">
                <label for="password">
                    {{ __('synauth::invitations.accept.password') }}
                    <span class="has-tooltip group ml-1 inline-block cursor-help">
                        <span
                            class="ph ph-info text-primary"
                            aria-hidden="true"
                        ></span>
                        <span class="tooltip w-64">
                            <strong class="mb-1 block">{{ __('synauth::auth.register.password_requirements') }}</strong>
                            <ul class="list-inside list-disc space-y-0.5 text-xs">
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
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    @class(['has-error' => $errors->has('password')])
                    wire:model="password"
                ></x-synapse-password>
                @error('password')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-box required">
                <label
                    for="password_confirmation">{{ __('synauth::invitations.accept.password_confirmation') }}</label>
                <x-synapse-password
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    @class(['has-error' => $errors->has('password_confirmation')])
                    wire:model="password_confirmation"
                ></x-synapse-password>
                @error('password_confirmation')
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
                        <span
                            class="ph ph-key"
                            aria-hidden="true"
                        ></span>
                        {{ __('synauth::invitations.accept.submit') }}
                    </span>
                    <span wire:loading>
                        <span
                            class="ph ph-spinner-gap syn-spin"
                            aria-hidden="true"
                        ></span>
                        {{ __('synauth::invitations.accept.submitting') }}
                    </span>
                </button>
            </div>
        </form>
    @else
        <div class="mb-6 text-center">
            <div class="mb-4">
                <span
                    class="ph ph-warning text-danger text-6xl"
                    aria-hidden="true"
                ></span>
            </div>
            <h2 class="mb-2 text-2xl font-bold">{{ __('synauth::invitations.accept.' . $state . '_title') }}</h2>
            <p class="mb-6 text-sm">{{ __('synauth::invitations.accept.' . $state . '_text') }}</p>

            <div class="flex flex-wrap justify-center gap-3">
                <a
                    class="btn secondary"
                    href="{{ route('auth.login') }}"
                    wire:navigate
                >
                    <span
                        class="ph ph-arrow-left"
                        aria-hidden="true"
                    ></span>
                    {{ __('synauth::invitations.accept.back_to_login') }}
                </a>
                @if (config('synapps.auth.features.password_reset', true))
                    <a
                        class="btn primary"
                        href="{{ route('auth.password.request') }}"
                        wire:navigate
                    >
                        <span
                            class="ph ph-key"
                            aria-hidden="true"
                        ></span>
                        {{ __('synauth::invitations.accept.reset_password') }}
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>
