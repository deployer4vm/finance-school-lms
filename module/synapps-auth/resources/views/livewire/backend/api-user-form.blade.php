<div
    class="relative overflow-y-auto"
    x-data="{ pageName: '{{ $isEditMode ? __('synauth::api_users.edit_api_user') : __('synauth::api_users.create_api_user') }}', isHome: false }"
>
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <div class="mb-16 grid grid-cols-1 gap-6 sm:grid-cols-2">
        <!-- Left Column: API User Information -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::api_users.form.user_information') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Name -->
                    <div class="form-box required">
                        <label for="name">{{ __('synauth::api_users.form.name') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('name') has-error @enderror"
                                id="name"
                                name="name"
                                type="text"
                                placeholder="{{ __('synauth::api_users.form.name_placeholder') }}"
                                wire:model="name"
                            >
                        </div>
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div class="form-box required">
                        <label for="email">{{ __('synauth::api_users.form.email') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('email') has-error @enderror"
                                id="email"
                                name="email"
                                type="email"
                                placeholder="{{ __('synauth::api_users.form.email_placeholder') }}"
                                wire:model="email"
                            >
                        </div>
                        @error('email')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Username (Optional) -->
                    <div class="form-box">
                        <label for="username">{{ __('synauth::api_users.form.username') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('username') has-error @enderror"
                                id="username"
                                name="username"
                                type="text"
                                placeholder="{{ __('synauth::api_users.form.username_placeholder') }}"
                                wire:model="username"
                            >
                        </div>
                        @error('username')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Token Name (Create mode only) -->
                    @if (!$isEditMode)
                        <div class="form-box required">
                            <label for="tokenName">{{ __('synauth::api_users.form.token_name') }}</label>
                            <div class="input-group">
                                <input
                                    class="form-input @error('tokenName') has-error @enderror"
                                    id="tokenName"
                                    name="tokenName"
                                    type="text"
                                    placeholder="{{ __('synauth::api_users.form.token_name_placeholder') }}"
                                    wire:model="tokenName"
                                >
                            </div>
                            <p class="form-hint">
                                {{ __('synauth::api_users.form.token_name_help') }}
                            </p>
                            @error('tokenName')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Allowed IPs (Create mode) -->
                        <div class="form-box">
                            <label for="allowedIps">{{ __('synauth::api_users.form.allowed_ips') }}</label>
                            <div class="input-group">
                                <textarea
                                    class="form-input @error('allowedIps') has-error @enderror"
                                    id="allowedIps"
                                    name="allowedIps"
                                    rows="3"
                                    placeholder="{{ __('synauth::api_users.form.allowed_ips_placeholder') }}"
                                    wire:model="allowedIps"
                                ></textarea>
                            </div>
                            <p class="form-hint">
                                {{ __('synauth::api_users.form.allowed_ips_help') }}
                            </p>
                            @error('allowedIps')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>
            </div>

        </div>

        <!-- Right Column: Roles & Settings -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::api_users.form.roles_and_settings') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Roles -->
                    <div class="form-box required">
                        <label for="roles">{{ __('synauth::api_users.form.roles') }}</label>
                        <x-synapse-adv-select
                            wire-model="roles"
                            :multiple="true"
                            :options="$availableRoles
                                ->map(fn($role) => ['value' => $role->id, 'label' => $role->name])
                                ->toArray()"
                        />
                        @error('roles')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::api_users.form.roles_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div class="form-box required">
                        <label>{{ __('synauth::api_users.form.status') }}</label>
                        <x-synapse-adv-select
                            wire-model="status"
                            :options="$statusOptions"
                        />
                        @error('status')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::api_users.form.status_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- API User Info Box -->
                    <x-synapse-alert
                        type="info"
                        icon="ph ph-robot"
                        title="API User"
                        :message="__('synauth::api_users.info.api_user_description')"
                        :dismissible="false"
                        class="mt-6"
                    />
                </div>
            </div>
        </div>
    </div>

    @if ($isEditMode)
        <!-- API Tokens (Full Width) -->
        <div class="mb-6 card">
            <div class="card-header">
                <div class="flex items-center justify-between">
                    <h3 class="card-title">{{ __('synauth::api_users.token.section_title') }}</h3>
                </div>
            </div>
            <div class="card-body">
                <!-- Generate New Token -->
                <div class="mb-6">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <div class="flex-1">
                            <input
                                class="form-input @error('newTokenName') has-error @enderror"
                                id="newTokenName"
                                name="newTokenName"
                                type="text"
                                placeholder="{{ __('synauth::api_users.form.token_name_placeholder') }}"
                                wire:model="newTokenName"
                            >
                            @error('newTokenName')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex-1">
                            <textarea
                                class="form-input @error('newTokenAllowedIps') has-error @enderror"
                                id="newTokenAllowedIps"
                                name="newTokenAllowedIps"
                                rows="1"
                                placeholder="{{ __('synauth::api_users.form.allowed_ips_placeholder') }}"
                                wire:model="newTokenAllowedIps"
                            ></textarea>
                            @error('newTokenAllowedIps')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex-shrink-0">
                            <button
                                class="btn primary w-full sm:w-auto"
                                type="button"
                                wire:click="generateNewToken"
                                wire:loading.attr="disabled"
                            >
                                <span class="ph ph-plus mr-1"></span>
                                {{ __('synauth::api_users.token.generate_new') }}
                            </button>
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.form.allowed_ips_help') }}
                    </p>
                </div>

                <!-- Token List -->
                @if (count($tokens) > 0)
                    <div class="overflow-x-auto">
                        <table class="datatable min-w-full">
                            <thead>
                                <tr>
                                    <th>{{ __('synauth::api_users.token.name') }}</th>
                                    <th>{{ __('synauth::api_users.token.allowed_ips') }}</th>
                                    <th>{{ __('synauth::api_users.signing_secret.column_label') }}</th>
                                    <th>{{ __('synauth::api_users.token.created_at') }}</th>
                                    <th>{{ __('synauth::api_users.token.last_used') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tokens as $token)
                                    <tr wire:key="token-{{ $token->id }}">
                                        <td>
                                            <div class="flex items-center gap-2">
                                                <span class="ph ph-key text-primary"></span>
                                                <span class="font-medium">{{ $token->name }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($editingTokenId === $token->id)
                                                <div class="flex items-center gap-2">
                                                    <textarea
                                                        class="form-input text-xs @error('editingTokenIps') has-error @enderror"
                                                        rows="2"
                                                        wire:model="editingTokenIps"
                                                    ></textarea>
                                                    <div class="flex flex-col gap-1">
                                                        <button
                                                            class="btn-icon success btn-xs"
                                                            type="button"
                                                            wire:click="updateTokenIps"
                                                        >
                                                            <span class="ph ph-check"></span>
                                                        </button>
                                                        <button
                                                            class="btn-icon secondary btn-xs"
                                                            type="button"
                                                            wire:click="cancelEditTokenIps"
                                                        >
                                                            <span class="ph ph-x"></span>
                                                        </button>
                                                    </div>
                                                </div>
                                                @error('editingTokenIps')
                                                    <p class="form-error-message">{{ $message }}</p>
                                                @enderror
                                            @else
                                                <button
                                                    class="group flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                                                    type="button"
                                                    wire:click="editTokenIps({{ $token->id }})"
                                                >
                                                    <span
                                                        class="ph ph-note-pencil text-xs opacity-0 transition group-hover:opacity-100"
                                                    ></span>
                                                    @if ($token->allowed_ips && count($token->allowed_ips) > 0)
                                                        {{ implode(', ', $token->allowed_ips) }}
                                                    @else
                                                        {{ __('synauth::api_users.token.all_ips') }}
                                                    @endif
                                                </button>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($token->hasSigningSecret())
                                                <div class="flex items-center gap-1">
                                                    <x-synapse-badge
                                                        color="success"
                                                        size="sm"
                                                    >
                                                        {{ __('synauth::api_users.signing_secret.configured') }}
                                                    </x-synapse-badge>
                                                    <button
                                                        class="btn-icon warning btn-xs has-tooltip group"
                                                        type="button"
                                                        x-data="authTokenActionConfirm('rotateSigningSecret', {{ $token->id }}, '{{ __('synauth::api_users.signing_secret.confirm_rotate_title') }}', '{{ __('synauth::api_users.signing_secret.confirm_rotate_message') }}', '{{ __('synauth::api_users.signing_secret.rotate') }}', '{{ __('synauth::api_users.buttons.cancel') }}', 'warning', 'ph ph-arrow-clockwise')"
                                                        @click="handleClick()"
                                                    >
                                                        <span class="ph ph-arrow-clockwise"></span>
                                                        <span
                                                            class="tooltip">{{ __('synauth::api_users.signing_secret.rotate') }}</span>
                                                    </button>
                                                    <button
                                                        class="btn-icon danger btn-xs has-tooltip group"
                                                        type="button"
                                                        x-data="authTokenActionConfirm('clearSigningSecret', {{ $token->id }}, '{{ __('synauth::api_users.signing_secret.confirm_clear_title') }}', '{{ __('synauth::api_users.signing_secret.confirm_clear_message') }}', '{{ __('synauth::api_users.signing_secret.clear') }}', '{{ __('synauth::api_users.buttons.cancel') }}', 'danger', 'ph ph-trash')"
                                                        @click="handleClick()"
                                                    >
                                                        <span class="ph ph-trash"></span>
                                                        <span
                                                            class="tooltip">{{ __('synauth::api_users.signing_secret.clear') }}</span>
                                                    </button>
                                                </div>
                                            @else
                                                <button
                                                    class="btn secondary xs"
                                                    type="button"
                                                    wire:click="generateSigningSecret({{ $token->id }})"
                                                >
                                                    <span class="ph ph-signature mr-1"></span>
                                                    {{ __('synauth::api_users.signing_secret.generate') }}
                                                </button>
                                            @endif
                                        </td>
                                        <td class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $token->created_at->format('d M Y') }}
                                        </td>
                                        <td class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $token->last_used_at?->diffForHumans() ?? __('synauth::api_users.token.never_used') }}
                                        </td>
                                        <td class="text-right">
                                            <button
                                                class="btn-icon danger btn-xs has-tooltip group"
                                                type="button"
                                                x-data="authTokenActionConfirm('revokeToken', {{ $token->id }}, '{{ __('synauth::api_users.token.revoke_title') }}', '{{ __('synauth::api_users.token.revoke_message', ['name' => $token->name]) }}', '{{ __('synauth::api_users.token.revoke_confirm') }}', '{{ __('synauth::api_users.buttons.cancel') }}', 'danger', 'ph ph-trash')"
                                                @click="handleClick()"
                                            >
                                                <span class="ph ph-trash"></span>
                                                <span
                                                    class="tooltip">{{ __('synauth::api_users.token.revoke') }}</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.token.no_tokens') }}
                    </p>
                @endif
            </div>
        </div>

        <!-- Client Tokens (Login Credentials) — Full Width -->
        <div class="mb-6 card">
            <div class="card-header">
                <h3 class="card-title">{{ __('synauth::api_users.client_token.section_title') }}</h3>
            </div>
            <div class="card-body">
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('synauth::api_users.client_token.section_help') }}
                </p>

                <!-- Generate New Client Token -->
                <div class="mb-4">
                    <div class="flex gap-2">
                        <div class="flex-1">
                            <input
                                class="form-input @error('newClientTokenName') has-error @enderror"
                                id="newClientTokenName"
                                name="newClientTokenName"
                                type="text"
                                placeholder="{{ __('synauth::api_users.client_token.name_placeholder') }}"
                                wire:model="newClientTokenName"
                            >
                        </div>
                        <button
                            class="btn primary flex-shrink-0"
                            type="button"
                            wire:click="generateClientToken"
                            wire:loading.attr="disabled"
                        >
                            <span class="ph ph-shield-check mr-1"></span>
                            {{ __('synauth::api_users.client_token.generate_new') }}
                        </button>
                    </div>
                    @error('newClientTokenName')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Client Token List -->
                @if (count($clientTokens) > 0)
                    <div class="overflow-x-auto">
                        <table class="datatable min-w-full">
                            <thead>
                                <tr>
                                    <th>{{ __('synauth::api_users.client_token.name') }}</th>
                                    <th>{{ __('synauth::api_users.client_token.created_at') }}</th>
                                    <th>{{ __('synauth::api_users.client_token.last_used') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clientTokens as $ctoken)
                                    <tr wire:key="client-token-{{ $ctoken->id }}">
                                        <td>
                                            <div class="flex items-center gap-2">
                                                <span class="ph ph-shield-check text-primary"></span>
                                                <span class="font-medium">{{ $ctoken->name }}</span>
                                            </div>
                                        </td>
                                        <td class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $ctoken->created_at->format('d M Y') }}
                                        </td>
                                        <td class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $ctoken->last_used_at?->diffForHumans() ?? __('synauth::api_users.token.never_used') }}
                                        </td>
                                        <td class="text-right">
                                            <button
                                                class="btn-icon danger btn-xs has-tooltip group"
                                                type="button"
                                                @click="$dispatch('confirm-dialog', {
                                                    title: '{{ __('synauth::api_users.client_token.revoke_title') }}',
                                                    message: '{{ __('synauth::api_users.client_token.revoke_message', ['name' => $ctoken->name]) }}',
                                                    confirmText: '{{ __('synauth::api_users.client_token.revoke_confirm') }}',
                                                    cancelText: '{{ __('synauth::api_users.buttons.cancel') }}',
                                                    confirmColor: 'danger',
                                                    icon: 'ph ph-trash',
                                                    onConfirm: () => { $wire.revokeClientToken({{ $ctoken->id }}); }
                                                })"
                                            >
                                                <span class="ph ph-trash"></span>
                                                <span
                                                    class="tooltip">{{ __('synauth::api_users.client_token.revoke') }}</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.client_token.no_tokens') }}
                    </p>
                @endif
            </div>
        </div>
    @endif

    <!-- Fixed Action Buttons -->
    <div class="card z-9 fixed bottom-0 right-0 m-5 shadow-gray-700">
        <div class="flex gap-2">
            <button
                class="btn primary mr-2"
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span
                    wire:loading.remove
                    wire:target="save"
                >
                    <span class="ph ph-floppy-disk"></span> {{ __('synauth::api_users.buttons.save') }}
                </span>
                <span
                    wire:loading
                    wire:target="save"
                >
                    <span class="ph ph-spinner-gap syn-spin"></span> {{ __('synauth::api_users.buttons.saving') }}
                </span>
            </button>
            <button
                class="btn secondary"
                type="button"
                wire:click="cancel"
                wire:loading.attr="disabled"
            >
                {{ __('synauth::api_users.buttons.cancel') }}
            </button>
        </div>
    </div>

    <!-- Token Display Modal -->
    <x-synapse-modal
        name="token-display"
        maxWidth="lg"
    >
        <div class="p-6">
            <div class="mb-4 flex items-center gap-3">
                <div class="syn-icon-badge syn-icon-badge-success">
                    <span class="ph ph-key text-success text-xl"></span>
                </div>
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        {{ __('synauth::api_users.token_modal.title') }}
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.token_modal.subtitle') }}
                    </p>
                </div>
            </div>

            @if ($generatedToken)
                <div class="mb-4">
                    <div class="syn-secret-reveal">
                        <code class="break-all text-sm text-gray-800 dark:text-gray-200">{{ $generatedToken }}</code>
                        <x-synapse-copy-button
                            class="syn-secret-reveal-copy"
                            :text="$generatedToken"
                            :label="__('synauth::api_users.token_modal.copy')"
                        />
                    </div>
                </div>
            @endif

            <x-synapse-alert
                type="warning"
                icon="ph ph-warning"
                :message="__('synauth::api_users.token_modal.warning')"
                :dismissible="false"
                class="mb-4"
            />

            <div class="flex justify-end">
                <button
                    class="btn primary"
                    type="button"
                    wire:click="closeTokenModal"
                >
                    {{ __('synauth::api_users.token_modal.close') }}
                </button>
            </div>
        </div>
    </x-synapse-modal>

    <!-- Signing Secret Display Modal -->
    <x-synapse-modal
        name="signing-secret-display"
        maxWidth="lg"
    >
        <div class="p-6">
            <div class="mb-4 flex items-center gap-3">
                <div class="syn-icon-badge syn-icon-badge-success">
                    <span class="ph ph-signature text-success text-xl"></span>
                </div>
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        {{ __('synauth::api_users.signing_secret.generated_title') }}
                    </h3>
                </div>
            </div>

            @if ($generatedSigningSecret)
                <div class="mb-4">
                    <div class="syn-secret-reveal">
                        <code
                            class="break-all text-sm text-gray-800 dark:text-gray-200">{{ $generatedSigningSecret }}</code>
                        <x-synapse-copy-button
                            class="syn-secret-reveal-copy"
                            :text="$generatedSigningSecret"
                            :label="__('synauth::api_users.signing_secret.copy')"
                        />
                    </div>
                </div>
            @endif

            <x-synapse-alert
                type="warning"
                icon="ph ph-warning"
                :message="__('synauth::api_users.signing_secret.generated_warning')"
                :dismissible="false"
                class="mb-4"
            />

            <div class="flex justify-end">
                <button
                    class="btn primary"
                    type="button"
                    wire:click="dismissGeneratedSigningSecret"
                >
                    {{ __('synauth::api_users.signing_secret.dismiss') }}
                </button>
            </div>
        </div>
    </x-synapse-modal>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            Alpine.data('authTokenActionConfirm', (method, id, title, message, confirmText, cancelText,
                    confirmColor, icon) =>
                ({
                    handleClick() {
                        this.$dispatch('confirm-dialog', {
                            title,
                            message,
                            confirmText,
                            cancelText,
                            confirmColor,
                            icon,
                            onConfirm: () => {
                                this.$wire[method](id);
                            }
                        });
                    }
                }));
        };
        document.addEventListener('alpine:init', register);
        if (window.Alpine) {
            register();
        }
    })();
</script>
