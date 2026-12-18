<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\UserService;

class ApiUserForm extends Component
{
    public ?int $userId = null;

    public ?User $user = null;

    public string $name = '';

    public string $email = '';

    public string $username = '';

    /** @var array<int, int> */
    public array $roles = [];

    public int $status = User::STATUS_ACTIVE;

    public string $tokenName = '';

    public bool $isEditMode = false;

    public ?string $generatedToken = null;

    public string $newTokenName = '';

    public string $allowedIps = '';

    public string $newTokenAllowedIps = '';

    public ?int $editingTokenId = null;

    public string $editingTokenIps = '';

    public ?string $generatedSigningSecret = null;

    public ?int $generatedSigningSecretTokenId = null;

    public string $newClientTokenName = '';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email'.($this->userId ? ','.$this->userId : ''),
            ],
            'roles' => [
                'required',
                'array',
                'min:1',
                function ($attribute, $value, $fail) {
                    $actor = Auth::user();
                    $actorRoleHighestLevel = $actor->highestRole()->level ?? 99;
                    $selectedRoleHighestLevel = Role::whereIn('id', $value)->min('level');
                    if ($actorRoleHighestLevel > $selectedRoleHighestLevel) {
                        $fail(__('synauth::api_users.validation.roles_invalid_level'));
                    }
                },
            ],
            'roles.*' => 'exists:roles,id',
            'status' => 'required|integer|in:'.User::STATUS_INACTIVE.','.User::STATUS_ACTIVE,
        ];

        if (! $this->isEditMode) {
            $rules['tokenName'] = 'required|string|max:255';
            $rules['allowedIps'] = ['nullable', 'string'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => __('synauth::api_users.validation.name_required'),
            'email.required' => __('synauth::api_users.validation.email_required'),
            'email.email' => __('synauth::api_users.validation.email_invalid'),
            'email.unique' => __('synauth::api_users.validation.email_unique'),
            'roles.required' => __('synauth::api_users.validation.roles_required'),
            'roles.min' => __('synauth::api_users.validation.roles_min'),
            'tokenName.required' => __('synauth::api_users.validation.token_name_required'),
        ];
    }

    public function mount(UserService $userService, ?int $userId = null): void
    {
        $actor = Auth::user();

        if (! $userId && ! $actor->can('auth.api_users.create')) {
            session()->flash('error', __('synauth::api_users.messages.no_permission_create'));
            $this->redirectRoute(backend_route('auth.api_users.index', nameOnly: true), navigate: true);

            return;
        }

        if ($userId) {
            $this->userId = $userId;
            $this->user = User::with('roles')->apiUsers()->findOrFail($userId);
            $this->isEditMode = true;

            if (! $actor->can('auth.api_users.update')) {
                session()->flash('error', __('synauth::api_users.messages.no_permission_update'));
                $this->redirectRoute(backend_route('auth.api_users.index', nameOnly: true), navigate: true);

                return;
            }

            $this->name = $this->user->name;
            $this->email = $this->user->email;
            $this->username = $this->user->username ?? '';
            $this->roles = $this->user->roles->pluck('id')->toArray();
            $this->status = $this->user->status;
        } else {
            $this->status = User::STATUS_ACTIVE;
        }
    }

    /**
     * Parse a multiline string of IPs/CIDRs into an array, validating each entry.
     *
     * @return array{valid: bool, ips: list<string>, errors: string[]}
     */
    private function parseAndValidateIps(string $input): array
    {
        if (trim($input) === '') {
            return ['valid' => true, 'ips' => [], 'errors' => []];
        }

        /** @var list<string> $lines */
        $lines = array_filter(array_map('trim', explode("\n", $input)));
        $errors = [];

        foreach ($lines as $line) {
            if (str_contains($line, '/')) {
                // CIDR validation
                [$ip, $mask] = explode('/', $line, 2);
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || ! is_numeric($mask) || (int) $mask < 0 || (int) $mask > 32) {
                    $errors[] = __('synauth::api_users.validation.invalid_ip', ['ip' => $line]);
                }
            } elseif (! filter_var($line, FILTER_VALIDATE_IP)) {
                $errors[] = __('synauth::api_users.validation.invalid_ip', ['ip' => $line]);
            }
        }

        return ['valid' => empty($errors), 'ips' => $lines, 'errors' => $errors];
    }

    public function save(UserService $userService): void
    {
        $this->validate();

        try {
            $data = [
                'name' => $this->name,
                'email' => $this->email,
                'roles' => $this->roles,
                'status' => $this->status,
            ];

            if (! empty($this->username)) {
                $data['username'] = $this->username;
            }

            if ($this->isEditMode) {
                $userService->updateApiUser($this->user, $data);

                session()->flash('success', __('synauth::api_users.messages.api_user_updated', ['name' => $this->name]));
                $this->redirectRoute(backend_route('auth.api_users.index', nameOnly: true), navigate: true);
            } else {
                // Validate and parse allowed IPs for create mode
                $ipResult = $this->parseAndValidateIps($this->allowedIps);
                if (! $ipResult['valid']) {
                    foreach ($ipResult['errors'] as $error) {
                        $this->addError('allowedIps', $error);
                    }

                    return;
                }

                $data['token_name'] = $this->tokenName;
                $data['allowed_ips'] = ! empty($ipResult['ips']) ? $ipResult['ips'] : null;
                $result = $userService->createApiUser($data);

                $this->user = $result['user'];
                $this->userId = $this->user->id;
                $this->isEditMode = true;
                $this->generatedToken = $result['plain_text_token'];

                $this->dispatch('open-modal-token-display');
            }
        } catch (Exception $e) {
            session()->flash('error', __('synauth::api_users.messages.save_failed').': '.$e->getMessage());
        }
    }

    public function generateNewToken(UserService $userService): void
    {
        $this->validate([
            'newTokenName' => 'required|string|max:255',
        ]);

        // Validate and parse allowed IPs
        $ipResult = $this->parseAndValidateIps($this->newTokenAllowedIps);
        if (! $ipResult['valid']) {
            foreach ($ipResult['errors'] as $error) {
                $this->addError('newTokenAllowedIps', $error);
            }

            return;
        }

        try {
            $allowedIps = ! empty($ipResult['ips']) ? $ipResult['ips'] : null;
            $result = $userService->generatePermanentToken($this->user, $this->newTokenName, $allowedIps);
            $this->generatedToken = $result['plain_text_token'];
            $this->newTokenName = '';
            $this->newTokenAllowedIps = '';

            $this->dispatch('open-modal-token-display');
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function revokeToken(int $tokenId, UserService $userService): void
    {
        try {
            $token = ApiToken::where('tokenable_id', $this->user->id)
                ->where('tokenable_type', User::class)
                ->findOrFail($tokenId);

            $userService->revokeToken($token);

            $this->dispatch('synapse-confirmed');
            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::api_users.token.revoked'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function editTokenIps(int $tokenId): void
    {
        $token = ApiToken::where('tokenable_id', $this->user->id)
            ->where('tokenable_type', User::class)
            ->findOrFail($tokenId);

        $this->editingTokenId = $tokenId;
        $this->editingTokenIps = $token->allowed_ips ? implode("\n", $token->allowed_ips) : '';
    }

    public function updateTokenIps(UserService $userService): void
    {
        $ipResult = $this->parseAndValidateIps($this->editingTokenIps);
        if (! $ipResult['valid']) {
            foreach ($ipResult['errors'] as $error) {
                $this->addError('editingTokenIps', $error);
            }

            return;
        }

        try {
            $token = ApiToken::where('tokenable_id', $this->user->id)
                ->where('tokenable_type', User::class)
                ->findOrFail($this->editingTokenId);

            $allowedIps = ! empty($ipResult['ips']) ? $ipResult['ips'] : null;
            $userService->updateTokenIps($token, $allowedIps);

            $this->editingTokenId = null;
            $this->editingTokenIps = '';

            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::api_users.token.ips_updated'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function cancelEditTokenIps(): void
    {
        $this->editingTokenId = null;
        $this->editingTokenIps = '';
        $this->resetErrorBag('editingTokenIps');
    }

    public function closeTokenModal(): void
    {
        $this->generatedToken = null;
        $this->dispatch('close-modal-token-display');
    }

    public function generateClientToken(UserService $userService): void
    {
        $this->validate([
            'newClientTokenName' => 'required|string|max:255',
        ]);

        try {
            $result = $userService->generateClientToken($this->user, $this->newClientTokenName);
            $this->generatedToken = $result['plain_text_token'];
            $this->newClientTokenName = '';

            $this->dispatch('open-modal-token-display');
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function revokeClientToken(int $tokenId, UserService $userService): void
    {
        try {
            $token = ApiToken::where('tokenable_id', $this->user->id)
                ->where('tokenable_type', User::class)
                ->where('type', ApiToken::TYPE_CLIENT)
                ->findOrFail($tokenId);

            $userService->revokeToken($token);

            $this->dispatch('synapse-confirmed');
            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::api_users.client_token.revoked'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Generate a new signing secret for the given token.
     * The plaintext is shown once via a one-time display block.
     */
    public function generateSigningSecret(int $tokenId): void
    {
        $actor = Auth::user();

        if (! $actor->can('auth.api_users.update')) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::api_users.messages.no_permission_update'),
            ]);

            return;
        }

        try {
            $token = ApiToken::where('tokenable_id', $this->user->id)
                ->where('tokenable_type', User::class)
                ->findOrFail($tokenId);

            $this->generatedSigningSecret = $token->generateSigningSecret();
            $this->generatedSigningSecretTokenId = $tokenId;

            $this->dispatch('open-modal-signing-secret-display');
            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::api_users.signing_secret.secret_generated'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Rotate (regenerate) the signing secret for the given token.
     * The previous secret is overwritten; clients using it will fail verification.
     */
    public function rotateSigningSecret(int $tokenId): void
    {
        $actor = Auth::user();

        if (! $actor->can('auth.api_users.update')) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::api_users.messages.no_permission_update'),
            ]);

            return;
        }

        try {
            $token = ApiToken::where('tokenable_id', $this->user->id)
                ->where('tokenable_type', User::class)
                ->findOrFail($tokenId);

            $this->generatedSigningSecret = $token->generateSigningSecret();
            $this->generatedSigningSecretTokenId = $tokenId;

            $this->dispatch('synapse-confirmed');
            $this->dispatch('open-modal-signing-secret-display');
            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::api_users.signing_secret.secret_rotated'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Remove the signing secret from the given token.
     * Signed requests using this token will be rejected until a new secret is generated.
     */
    public function clearSigningSecret(int $tokenId): void
    {
        $actor = Auth::user();

        if (! $actor->can('auth.api_users.update')) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::api_users.messages.no_permission_update'),
            ]);

            return;
        }

        try {
            $token = ApiToken::where('tokenable_id', $this->user->id)
                ->where('tokenable_type', User::class)
                ->findOrFail($tokenId);

            $token->forceFill(['signing_secret' => null])->save();

            SynAuth::logActivity(
                (int) Auth::id(),
                'api_user.signing_secret_cleared',
                "Cleared HMAC signing secret for token '{$token->name}' of API user: {$this->user->name} ({$this->user->email})",
                'auth.api_users'
            );

            $this->dispatch('synapse-confirmed');
            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::api_users.signing_secret.secret_cleared'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Dismiss the one-time signing secret display, clearing it from component state.
     */
    public function dismissGeneratedSigningSecret(): void
    {
        $this->generatedSigningSecret = null;
        $this->generatedSigningSecretTokenId = null;
        $this->dispatch('close-modal-signing-secret-display');
    }

    public function cancel(): void
    {
        $this->redirectRoute(backend_route('auth.api_users.index', nameOnly: true), navigate: true);
    }

    public function render(UserService $userService): View
    {
        $actor = Auth::user();
        $actor->loadMissing('roles');
        $availableRoles = $userService->getAvailableRolesForUser($actor);

        $statusOptions = [
            ['value' => (string) User::STATUS_ACTIVE, 'label' => __('synauth::api_users.status.active')],
            ['value' => (string) User::STATUS_INACTIVE, 'label' => __('synauth::api_users.status.inactive')],
        ];

        $tokens = [];
        $clientTokens = [];
        if ($this->isEditMode && $this->user) {
            $tokens = $userService->getApiUserTokens($this->user);
            $clientTokens = $userService->getApiUserClientTokens($this->user);
        }

        synav()->setActiveMenu('auth.api_users');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('auth::menu.be.api_users'),
            icon: 'ph ph-robot',
            url: backend_route('auth.api_users.index'),
        )->add(
            label: $this->isEditMode ? __('synauth::api_users.edit_api_user') : __('synauth::api_users.create_api_user'),
        );

        return view('synauth::livewire.backend.api-user-form', [
            'availableRoles' => $availableRoles,
            'statusOptions' => $statusOptions,
            'tokens' => $tokens,
            'clientTokens' => $clientTokens,
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title($this->isEditMode ? __('synauth::api_users.edit_api_user') : __('synauth::api_users.create_api_user')));
    }
}
