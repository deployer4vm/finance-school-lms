<div>
    <livewire:synauth-otp-verify-action />
    <x-synapse-confirm-dialog />

    <div
        class="card mt-6"
        x-data="synauthPasskeyRegister"
        x-on:synauth-passkey-register.window="register"
    >
        <div class="card-body">
            <h2 class="mb-2 text-xl font-semibold">{{ __('synauth::passkeys.profile.heading') }}</h2>
            <p class="mb-6 text-sm text-gray-600">{{ __('synauth::passkeys.profile.description') }}</p>

            <p
                class="text-sm text-gray-600"
                x-show="unsupported"
                x-cloak
            >
                {{ __('synauth::passkeys.profile.unsupported') }}
            </p>

            {{-- The list stays visible without WebAuthn support: renaming and removing (e.g. a lost phone's
                 passkey) need no browser API. Only adding one does. --}}
            <div class="space-y-3">
                @forelse ($this->passkeys as $passkey)
                    <div
                        class="syn-status-row flex-wrap gap-3"
                        wire:key="passkey-{{ $passkey->id }}"
                    >
                        <div>
                            <p class="font-medium text-gray-900">{{ $passkey->name }}</p>
                            <p class="text-sm text-gray-600">
                                {{ __('synauth::passkeys.added_on', ['date' => $passkey->created_at->toFormattedDateString()]) }}
                                ·
                                {{ $passkey->last_used_at
                                    ? __('synauth::passkeys.last_used', ['date' => $passkey->last_used_at->diffForHumans()])
                                    : __('synauth::passkeys.never_used') }}
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <button
                                class="btn secondary"
                                type="button"
                                wire:click="startRename({{ $passkey->id }})"
                            >
                                {{ __('synauth::passkeys.profile.rename') }}
                            </button>
                            <x-synapse-confirm-button
                                method="remove"
                                :token="$passkey->delete_token"
                                :label="__('synauth::passkeys.profile.remove')"
                                :title="__('synauth::passkeys.profile.remove_title')"
                                :message="__('synauth::passkeys.profile.remove_message', ['name' => $passkey->name])"
                                :component="$this->getId()"
                                :labelled="true"
                            />
                        </div>
                    </div>
                @empty
                    <x-synapse-empty-state
                        icon="ph ph-fingerprint"
                        :title="__('synauth::passkeys.profile.empty_title')"
                        :text="__('synauth::passkeys.profile.empty_text')"
                    />
                @endforelse

                <button
                    class="btn primary"
                    type="button"
                    wire:click="addPasskey"
                    x-show="supported"
                    x-cloak
                >
                    <span
                        class="ph ph-plus"
                        aria-hidden="true"
                    ></span>
                    {{ __('synauth::passkeys.profile.add') }}
                </button>
            </div>
        </div>
    </div>

    <x-synapse-modal
        name="passkey-rename"
        labelledby="modal-passkey-rename-title"
    >
        <form wire:submit="saveRename">
            <x-synapse-modal-header
                modal="passkey-rename"
                :title="__('synauth::passkeys.profile.rename_title')"
            />
            <div class="syn-modal-body">
                <div class="form-box required">
                    <label for="passkey-rename-name">{{ __('synauth::passkeys.profile.name') }}</label>
                    <input
                        class="form-input @error('renameName') has-error @enderror"
                        id="passkey-rename-name"
                        type="text"
                        maxlength="100"
                        wire:model="renameName"
                        required
                    />
                    @error('renameName')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <x-synapse-modal-footer
                modal="passkey-rename"
                action="saveRename"
                :save-label="__('synauth::passkeys.profile.save')"
            />
        </form>
    </x-synapse-modal>

    <script nonce="{{ csp_nonce() }}">
        (() => {
            const register = () => {
                Alpine.data('synauthPasskeyRegister', () => ({
                    supported: false,
                    unsupported: false,

                    init() {
                        this.supported = window.PublicKeyCredential !== undefined &&
                            typeof window.PublicKeyCredential.parseCreationOptionsFromJSON ===
                            'function';
                        this.unsupported = !this.supported;
                    },

                    async register(event) {
                        const options = JSON.parse(event.detail.options);

                        // webauthn-lib emits authenticatorAttachment: null; leave it unset instead.
                        if (options.authenticatorSelection && options.authenticatorSelection
                            .authenticatorAttachment === null) {
                            delete options.authenticatorSelection.authenticatorAttachment;
                        }

                        try {
                            const credential = await navigator.credentials.create({
                                publicKey: window.PublicKeyCredential
                                    .parseCreationOptionsFromJSON(options),
                            });

                            if (credential) {
                                await this.$wire.finishRegistration(JSON.stringify(credential
                                    .toJSON()));
                            }
                        } catch (error) {
                            if (error.name === 'InvalidStateError') {
                                this.$wire.reportDuplicateDevice();
                            } else if (error.name !== 'NotAllowedError' && error.name !==
                                'AbortError') {
                                console.warn('Passkey registration failed', error);
                            }
                        }
                    },
                }));
            };

            document.addEventListener('alpine:init', register);
            if (window.Alpine) {
                register();
            }
        })();
    </script>
</div>
