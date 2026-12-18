<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Macroable;
use VmEngine\SynAuth\Events\ProfileUpdated;
use VmEngine\SynAuth\Events\ProfileUpdating;
use VmEngine\SynAuth\Events\UserCreated;
use VmEngine\SynAuth\Events\UserCreating;
use VmEngine\SynAuth\Events\UserDeleted;
use VmEngine\SynAuth\Events\UserDeleting;
use VmEngine\SynAuth\Events\UserUpdated;
use VmEngine\SynAuth\Events\UserUpdating;
use VmEngine\SynAuth\Facades\SynAuthExtension;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\EmailChangeVerification;

class UserService
{
    use Macroable;

    public function __construct(
        private AuthService $authService,
        private TwoFactorService $twoFactorService
    ) {}

    /**
     * Create a new user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        // Dispatch UserCreating event (allows modification of data)
        event(new UserCreating($data));

        // An invited user gets a random password nobody knows until they choose their own (InvitationService)
        $isInvite = (bool) ($data['invite'] ?? false);
        $data['password'] = Hash::make($isInvite ? Str::random(64) : $data['password']);

        // Create user
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'] ?? null,
            'password' => $data['password'],
            'status' => $data['status'] ?? User::STATUS_ACTIVE,
            'two_factor_enabled' => $data['two_factor_enabled'] ?? false,
            'password_change_required' => $isInvite ? false : ($data['password_change_required'] ?? false),
            'password_expiry_enabled' => $data['password_expiry_enabled'] ?? false,
            'password_expiry_days' => $data['password_expiry_days'] ?? null,
            ...$this->extensionAttributes($data),
        ]);

        // Sync roles
        if (isset($data['roles']) && is_array($data['roles'])) {
            $user->roles()->sync($data['roles']);
        }

        // Mark as verified if requested
        if (isset($data['email_verified']) && $data['email_verified']) {
            $user->email_verified_at = now();
            $user->save();
        }

        // Send verification email if enabled and not already verified. Not for an invitation: its link
        // proves the address, and accepting it verifies the email.
        if (! $isInvite && config('synapps.auth.features.email_verification', false) && ! $user->hasVerifiedEmail()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable) {
                // User created successfully; mail failure is non-fatal for admin-triggered creation
            }
        }

        // Log activity
        $this->authService->logActivity(
            Auth::user()?->id,
            'user.created',
            "Created user: {$user->name} ({$user->email})",
            'auth.users',
            before: null,
            after: [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'status' => $user->status,
                'roles' => $data['roles'] ?? [],
            ],
        );

        // Dispatch UserCreated event
        event(new UserCreated($user));

        return $user;
    }

    /**
     * Update an existing user.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        // Dispatch UserUpdating event (allows modification of data)
        event(new UserUpdating($user, $data));

        $oldData = [
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'status' => $user->status,
            'roles' => $user->roles->pluck('id')->toArray(),
        ];

        // Update basic fields
        $user->name = $data['name'] ?? $user->name;
        $user->email = $data['email'] ?? $user->email;
        $user->username = $data['username'] ?? $user->username;
        $user->status = $data['status'] ?? $user->status;
        $user->two_factor_enabled = $data['two_factor_enabled'] ?? $user->two_factor_enabled;
        $user->password_change_required = $data['password_change_required'] ?? $user->password_change_required;
        $user->password_expiry_enabled = $data['password_expiry_enabled'] ?? $user->password_expiry_enabled;

        // null is meaningful (use the global days), so only skip when the key is absent
        if (array_key_exists('password_expiry_days', $data)) {
            $user->password_expiry_days = $data['password_expiry_days'];
        }

        // Update password if provided; an admin-set password cancels a pending invitation
        if (isset($data['password']) && ! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            $user->invited_at = null;
        }

        // Handle email verification
        if (isset($data['email_verified'])) {
            $user->email_verified_at = $data['email_verified'] ? now() : null;
        }

        $user->fill($this->extensionAttributes($data));
        $user->save();

        // Sync roles
        if (isset($data['roles']) && is_array($data['roles'])) {
            $user->roles()->sync($data['roles']);
        }

        // Log activity
        $this->authService->logActivity(
            Auth::user()?->id,
            'user.updated',
            "Updated user: {$user->name} ({$user->email})",
            'auth.users',
            before: array_merge(['id' => $user->id], $oldData),
            after: [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'status' => $user->status,
                'roles' => $user->roles->pluck('id')->toArray(),
            ],
        );

        // Dispatch UserUpdated event
        event(new UserUpdated($user));

        return $user->fresh(['roles']);
    }

    /**
     * Toggle user status between active and inactive.
     */
    public function toggleStatus(User $user, User $actor): bool
    {
        // Check authorization
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        // Prevent deactivating dev users
        if ($user->isDev()) {
            return false;
        }

        // Prevent toggling if banned
        if ($user->isBanned()) {
            return false;
        }

        $newStatus = $user->isActive() ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;

        $user->update([
            'status' => $newStatus,
            'status_changed_at' => now(),
            'status_changed_by' => $actor->id,
            'status_reason' => null,
        ]);

        // Log activity
        $this->authService->logActivity(
            $actor->id,
            $newStatus === User::STATUS_ACTIVE ? 'user.activated' : 'user.deactivated',
            "Toggled user status: {$user->name} → ".($newStatus === User::STATUS_ACTIVE ? 'Active' : 'Inactive'),
            'auth.users',
            before: ['id' => $user->id, 'status' => $newStatus === User::STATUS_ACTIVE ? User::STATUS_INACTIVE : User::STATUS_ACTIVE],
            after: ['id' => $user->id, 'status' => $newStatus],
        );

        return true;
    }

    /**
     * Ban a user.
     */
    public function ban(User $user, User $actor, ?string $reason = null): bool
    {
        // Check authorization
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        // Prevent banning dev users
        if ($user->isDev()) {
            return false;
        }

        $oldStatus = $user->status;
        $oldReason = $user->status_reason;

        $user->update([
            'status' => User::STATUS_BANNED,
            'status_changed_at' => now(),
            'status_changed_by' => $actor->id,
            'status_reason' => $reason,
        ]);

        // Log out the user if currently logged in
        // Note: This would require session management which may vary by implementation
        // For now, just log the ban

        // Log activity
        $this->authService->logActivity(
            $actor->id,
            'user.banned',
            "Banned user: {$user->name}".($reason ? " - Reason: {$reason}" : ''),
            'auth.users',
            before: ['id' => $user->id, 'status' => $oldStatus, 'status_reason' => $oldReason],
            after: ['id' => $user->id, 'status' => User::STATUS_BANNED, 'status_reason' => $reason],
        );

        return true;
    }

    /**
     * Unban a user (restore to active status).
     */
    public function unban(User $user, User $actor): bool
    {
        // Check authorization
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        // Check if user is actually banned
        if (! $user->isBanned()) {
            return false;
        }

        $oldStatus = $user->status;
        $oldReason = $user->status_reason;

        $user->update([
            'status' => User::STATUS_ACTIVE,
            'status_changed_at' => now(),
            'status_changed_by' => $actor->id,
            'status_reason' => null,
        ]);

        // Log activity
        $this->authService->logActivity(
            $actor->id,
            'user.unbanned',
            "Unbanned user: {$user->name}",
            'auth.users',
            before: ['id' => $user->id, 'status' => $oldStatus, 'status_reason' => $oldReason],
            after: ['id' => $user->id, 'status' => User::STATUS_ACTIVE, 'status_reason' => null],
        );

        return true;
    }

    /**
     * Delete a user.
     */
    public function delete(User $user, User $actor): bool
    {
        // Check authorization
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        // Prevent deleting dev users
        if ($user->isDev()) {
            return false;
        }

        // Prevent self-deletion
        if ($user->id === $actor->id) {
            return false;
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $userId = $user->id;

        // Dispatch UserDeleting event
        event(new UserDeleting($user));

        // Soft delete (Laravel's default)
        $user->delete();

        // Dispatch UserDeleted event
        event(new UserDeleted($user));

        // Log activity
        $this->authService->logActivity(
            $actor->id,
            'user.deleted',
            "Deleted user: {$userName} ({$userEmail})",
            'auth.users',
            before: ['id' => $userId, 'name' => $userName, 'email' => $userEmail],
            after: null,
        );

        return true;
    }

    /**
     * Restore a soft-deleted user, de-anonymizing its username/email.
     */
    public function restore(User $user, User $actor): bool
    {
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        if (! $user->trashed()) {
            return false;
        }

        try {
            $user->restore();
        } catch (QueryException) {
            return false;
        }

        $this->authService->logActivity(
            $actor->id,
            'user.restored',
            "Restored user: {$user->name} ({$user->email})",
            'auth.users',
            before: null,
            after: ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
        );

        return true;
    }

    /**
     * Check if actor can modify target user.
     */
    public function canModifyUser(User $actor, User $target): bool
    {
        // Dev users can modify anyone
        if ($actor->isDev()) {
            return true;
        }

        // Get highest role levels
        $actorHighestRole = $actor->highestRole();
        $targetHighestRole = $target->highestRole();

        if (! $actorHighestRole || ! $targetHighestRole) {
            return false;
        }

        // Can only modify users with same or lower role level (higher number = lower privilege)
        return $actorHighestRole->level <= $targetHighestRole->level;
    }

    /**
     * Find every table with a real foreign key to users.id that still has a
     * row referencing the given user, regardless of that FK's ON DELETE
     * behavior (cascade/null/restrict) — a row that would silently cascade
     * or null out still counts as a blocking dependent here.
     *
     * @return list<string> "table.column" for every table/column with a matching row
     */
    public function findDependentTables(User $user): array
    {
        $blocking = [];

        foreach (Schema::getTables() as $tableInfo) {
            $table = $tableInfo['name'];

            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                if ($foreignKey['foreign_table'] !== 'users') {
                    continue;
                }

                foreach ($foreignKey['columns'] as $index => $column) {
                    if (($foreignKey['foreign_columns'][$index] ?? null) !== 'id') {
                        continue;
                    }

                    if (DB::table($table)->where($column, $user->id)->exists()) {
                        $blocking[] = "{$table}.{$column}";
                    }
                }
            }
        }

        return $blocking;
    }

    /**
     * Permanently delete an already soft-deleted user, refusing if any other
     * table still has a row referencing them. Dev-only, mirroring the
     * existing dev-protection pattern used elsewhere in this service.
     *
     * @return array{success: bool, blocking: list<string>}
     */
    public function permanentlyDelete(User $user, User $actor): array
    {
        if (! $actor->isDev() || $user->id === $actor->id) {
            return ['success' => false, 'blocking' => []];
        }

        if (! $user->trashed()) {
            return ['success' => false, 'blocking' => []];
        }

        $blocking = $this->findDependentTables($user);

        if ($blocking !== []) {
            return ['success' => false, 'blocking' => $blocking];
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $userId = $user->id;

        $user->forceDelete();

        $this->authService->logActivity(
            $actor->id,
            'user.permanently_deleted',
            "Permanently deleted user: {$userName} ({$userEmail})",
            'auth.users',
            before: ['id' => $userId, 'name' => $userName, 'email' => $userEmail],
            after: null,
        );

        return ['success' => true, 'blocking' => []];
    }

    /**
     * Get roles that user can assign to others.
     *
     * @return Collection<int, Role>
     */
    public function getAvailableRolesForUser(User $user): Collection
    {
        // Dev users can assign any role
        if ($user->isDev()) {
            return Role::all();
        }

        $highestRole = $user->highestRole();

        if (! $highestRole) {
            return new Collection;
        }

        // Can only assign roles at same level or lower (higher number = lower privilege)
        return Role::where('level', '>=', $highestRole->level)->get();
    }

    /**
     * @return array{users: Collection<int, User>, total: int}
     */
    public function usersWithActivities(int $page = 1, int $perPage = 20, ?string $search = null): array
    {
        $query = User::query()
            ->select(['id', 'name', 'email'])
            ->when($search, function ($q, $search) {
                $q->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->whereHas('activities') // Only users who have activity logs
            ->orderBy('name', 'asc');

        $total = $query->count();
        $users = $query->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return [
            'users' => $users,
            'total' => $total,
        ];
    }

    // ============================================
    // API USER MANAGEMENT METHODS
    // ============================================

    /**
     * Create a new API user with a permanent token.
     *
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: ApiToken, plain_text_token: string}
     */
    public function createApiUser(array $data): array
    {
        // Create user with random password, is_api_user=true, auto-verified
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'] ?? null,
            'password' => Hash::make(Str::random(64)),
            'status' => $data['status'] ?? User::STATUS_ACTIVE,
            'is_api_user' => true,
            'email_verified_at' => now(),
            'two_factor_enabled' => false,
        ]);

        // Sync roles
        if (isset($data['roles']) && is_array($data['roles'])) {
            $user->roles()->sync($data['roles']);
        }

        // Generate permanent token
        $tokenName = $data['token_name'] ?? 'default';
        $allowedIps = $data['allowed_ips'] ?? null;
        $result = $this->generatePermanentToken($user, $tokenName, $allowedIps);

        // Log activity
        $this->authService->logActivity(
            Auth::user()?->id,
            'api_user.created',
            "Created API user: {$user->name} ({$user->email})",
            'auth.api_users',
            before: null,
            after: [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $data['roles'] ?? [],
                'token_name' => $tokenName,
            ],
        );

        /** @var User $freshUser */
        $freshUser = $user->fresh(['roles']);

        return [
            'user' => $freshUser,
            'token' => $result['token'],
            'plain_text_token' => $result['plain_text_token'],
        ];
    }

    /**
     * Update an existing API user.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateApiUser(User $user, array $data): User
    {
        $oldData = [
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'status' => $user->status,
            'roles' => $user->roles->pluck('id')->toArray(),
        ];

        $user->name = $data['name'] ?? $user->name;
        $user->email = $data['email'] ?? $user->email;
        $user->username = $data['username'] ?? $user->username;
        $user->status = $data['status'] ?? $user->status;
        $user->save();

        if (isset($data['roles']) && is_array($data['roles'])) {
            $user->roles()->sync($data['roles']);
        }

        $this->authService->logActivity(
            Auth::user()?->id,
            'api_user.updated',
            "Updated API user: {$user->name} ({$user->email})",
            'auth.api_users',
            before: array_merge(['id' => $user->id], $oldData),
            after: [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'status' => $user->status,
                'roles' => $user->roles->pluck('id')->toArray(),
            ],
        );

        return $user->fresh(['roles']);
    }

    /**
     * Delete an API user and all associated tokens.
     */
    public function deleteApiUser(User $user, User $actor): bool
    {
        if (! $user->isApiUser()) {
            return false;
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $userId = $user->id;

        // Revoke all tokens first
        $user->apiTokens()->delete();

        // Delete the user
        $user->delete();

        $this->authService->logActivity(
            $actor->id,
            'api_user.deleted',
            "Deleted API user: {$userName} ({$userEmail})",
            'auth.api_users',
            before: ['id' => $userId, 'name' => $userName, 'email' => $userEmail],
            after: null,
        );

        return true;
    }

    /**
     * Generate a permanent (non-expiring) token for a user.
     *
     * @param  list<string>|null  $allowedIps
     * @return array{token: ApiToken, plain_text_token: string}
     */
    public function generatePermanentToken(User $user, string $tokenName, ?array $allowedIps = null): array
    {
        $newAccessToken = $user->createToken($tokenName, ['*']);
        $plainTextToken = $newAccessToken->plainTextToken;

        // Update the token type to permanent and remove expiration
        /** @var ApiToken $token */
        $token = $newAccessToken->accessToken;
        $token->update([
            'type' => ApiToken::TYPE_PERMANENT,
            'expires_at' => null,
            'allowed_ips' => ! empty($allowedIps) ? $allowedIps : null,
        ]);

        $this->authService->logActivity(
            Auth::user()?->id,
            'api_user.token_generated',
            "Generated permanent token '{$tokenName}' for API user: {$user->name} ({$user->email})",
            'auth.api_users'
        );

        return [
            'token' => $token,
            'plain_text_token' => $plainTextToken,
        ];
    }

    /**
     * Generate a client (login-credential) token for an API user.
     *
     * Client tokens are used as the X-App-Token header on POST /api/v1/login.
     * They can only be issued to is_api_user accounts. IP validation at login
     * time uses the owning API User's permanent-token allowed_ips, not a list
     * stored on the client token itself.
     *
     * @return array{token: ApiToken, plain_text_token: string}
     *
     * @throws \InvalidArgumentException
     */
    public function generateClientToken(User $apiUser, string $tokenName): array
    {
        if (! $apiUser->is_api_user) {
            throw new \InvalidArgumentException(
                'Client tokens can only be generated for API users.'
            );
        }

        $newAccessToken = $apiUser->createToken($tokenName, ['*']);
        $plainTextToken = $newAccessToken->plainTextToken;

        /** @var ApiToken $token */
        $token = $newAccessToken->accessToken;
        $token->update([
            'type' => ApiToken::TYPE_CLIENT,
            'expires_at' => null,
            'allowed_ips' => null,
        ]);

        $this->authService->logActivity(
            Auth::user()?->id,
            'api_user.client_token_generated',
            "Generated client token '{$tokenName}' for API user: {$apiUser->name} ({$apiUser->email})",
            'auth.api_users'
        );

        return [
            'token' => $token,
            'plain_text_token' => $plainTextToken,
        ];
    }

    /**
     * Revoke a specific API token.
     */
    public function revokeToken(ApiToken $token): bool
    {
        $tokenName = $token->name;
        $user = $token->tokenable;

        $token->delete();

        $this->authService->logActivity(
            Auth::user()?->id,
            'api_user.token_revoked',
            "Revoked token '{$tokenName}' for API user: {$user->name} ({$user->email})",
            'auth.api_users'
        );

        return true;
    }

    /**
     * Update the allowed IPs for a specific token.
     *
     * @param  list<string>|null  $allowedIps
     */
    public function updateTokenIps(ApiToken $token, ?array $allowedIps): ApiToken
    {
        $token->update([
            'allowed_ips' => ! empty($allowedIps) ? $allowedIps : null,
        ]);

        $user = $token->tokenable;

        $this->authService->logActivity(
            Auth::user()?->id,
            'api_user.token_ips_updated',
            "Updated IP whitelist for token '{$token->name}' of API user: {$user->name} ({$user->email})",
            'auth.api_users'
        );

        return $token;
    }

    /**
     * Get all tokens for an API user.
     *
     * @return Collection<int, ApiToken>
     */
    public function getApiUserTokens(User $user): Collection
    {
        return $user->apiTokens()
            ->where('type', ApiToken::TYPE_PERMANENT)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get all client tokens for an API user.
     *
     * @return Collection<int, ApiToken>
     */
    public function getApiUserClientTokens(User $user): Collection
    {
        return $user->apiTokens()
            ->where('type', ApiToken::TYPE_CLIENT)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    // ============================================
    // PROFILE MANAGEMENT METHODS
    // ============================================

    /**
     * Update user profile (name, username, and avatar).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        // Dispatch ProfileUpdating event (allows modification of data)
        event(new ProfileUpdating($user, $data));

        $oldData = [
            'name' => $user->name,
            'username' => $user->username,
            'avatar' => $user->avatar,
        ];

        // Update name
        if (isset($data['name'])) {
            $user->name = $data['name'];
        }

        // Update username
        if (isset($data['username'])) {
            $user->username = $data['username'];
        }

        // Update avatar if provided
        if (isset($data['avatar']) && $data['avatar']) {
            // Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            // Process and resize avatar
            $processedPath = $this->processAvatar($data['avatar']);
            $user->avatar = $processedPath;
        }

        // Save all changes at once
        $user->save();

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'profile.updated',
            'Updated profile',
            'auth.profile',
            before: array_merge(['id' => $user->id], $oldData),
            after: ['id' => $user->id, 'name' => $user->name, 'username' => $user->username, 'avatar' => $user->avatar],
        );

        // Dispatch ProfileUpdated event
        event(new ProfileUpdated($user));

        return $user->fresh();
    }

    /**
     * Update user avatar.
     */
    public function updateAvatar(User $user, UploadedFile $avatarFile): string
    {
        // Delete old avatar if exists
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Process and resize avatar to 512x512
        $processedPath = $this->processAvatar($avatarFile);

        $user->avatar = $processedPath;
        $user->save();

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'avatar.updated',
            'Updated profile avatar',
            'auth.profile'
        );

        return $processedPath;
    }

    /**
     * Process avatar: resize and crop to 512x512.
     */
    private function processAvatar(UploadedFile $avatarFile): string
    {
        $imagePath = $avatarFile->getRealPath();

        if ($imagePath === false) {
            throw new \Exception('Failed to resolve avatar file path');
        }

        $imageInfo = getimagesize($imagePath);

        if ($imageInfo === false) {
            throw new \Exception('Failed to read avatar image dimensions');
        }

        $mimeType = $imageInfo['mime'];

        $sourceImage = match ($mimeType) {
            'image/jpeg' => imagecreatefromjpeg($imagePath),
            'image/png' => imagecreatefrompng($imagePath),
            'image/webp' => imagecreatefromwebp($imagePath),
            default => throw new \Exception('Unsupported image type'),
        };

        if (! $sourceImage) {
            throw new \Exception('Failed to create image resource');
        }

        $destImage = null;

        try {
            $sourceWidth = imagesx($sourceImage);
            $sourceHeight = imagesy($sourceImage);

            $cropSize = min($sourceWidth, $sourceHeight);
            $cropX = (int) (($sourceWidth - $cropSize) / 2);
            $cropY = (int) (($sourceHeight - $cropSize) / 2);

            $targetSize = 512;
            $destImage = imagecreatetruecolor($targetSize, $targetSize);

            if (! $destImage) {
                throw new \Exception('Failed to create destination image resource');
            }

            if ($mimeType === 'image/png' || $mimeType === 'image/webp') {
                imagealphablending($destImage, false);
                imagesavealpha($destImage, true);
                $transparent = imagecolorallocatealpha($destImage, 0, 0, 0, 127);

                if ($transparent === false) {
                    throw new \Exception('Failed to allocate transparent color');
                }

                imagefilledrectangle($destImage, 0, 0, $targetSize, $targetSize, $transparent);
            }

            imagecopyresampled(
                $destImage, $sourceImage,
                0, 0, $cropX, $cropY,
                $targetSize, $targetSize, $cropSize, $cropSize
            );

            $extension = match ($mimeType) {
                'image/jpeg' => '.jpg',
                'image/png' => '.png',
                default => '.webp',
            };

            $storagePath = 'avatars/avatar_'.uniqid().'_'.time().$extension;

            ob_start();
            $saved = match ($mimeType) {
                'image/jpeg' => imagejpeg($destImage, null, 90),
                'image/png' => imagepng($destImage, null, 8),
                default => imagewebp($destImage, null, 90),
            };
            $imageData = ob_get_clean();

            if (! $saved || $imageData === false || $imageData === '') {
                throw new \Exception('Failed to encode processed avatar');
            }

            if (! Storage::disk('public')->put($storagePath, $imageData)) {
                throw new \Exception('Failed to write avatar to storage');
            }
        } finally {
            imagedestroy($sourceImage);
            if ($destImage) {
                imagedestroy($destImage);
            }
        }

        return $storagePath;
    }

    /**
     * Delete user avatar.
     */
    public function deleteAvatar(User $user): bool
    {
        if (! $user->avatar) {
            return false;
        }

        // Delete from storage
        if (Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = null;
        $user->save();

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'avatar.deleted',
            'Deleted profile avatar',
            'auth.profile'
        );

        return true;
    }

    /**
     * Request email change with verification.
     */
    public function requestEmailChange(User $user, string $newEmail): bool
    {
        // Check if email is already in use
        if (User::where('email', $newEmail)->where('id', '!=', $user->id)->exists()) {
            return false;
        }

        // Generate verification token
        $token = Str::random(64);

        // Send verification email to NEW email address before writing DB state,
        // so a mail failure doesn't leave the user in a broken pending-change state.
        try {
            Notification::route('mail', $newEmail)
                ->notify(new EmailChangeVerification($user->id, $user->name, $newEmail, $token));
        } catch (\Throwable) {
            return false;
        }

        // Update user with pending email change (only after mail succeeds)
        $user->update([
            'pending_email' => $newEmail,
            'email_change_token' => hash('sha256', $token),
            'email_change_requested_at' => now(),
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'email.change_requested',
            "Requested email change: {$user->email} → {$newEmail}",
            'auth.profile'
        );

        return true;
    }

    /**
     * Verify and apply email change.
     */
    public function verifyEmailChange(User $user, string $token): bool
    {
        // Verify token
        if (! hash_equals($user->email_change_token ?? '', hash('sha256', $token))) {
            return false;
        }

        // Check if token is expired (24 hours)
        if ($user->email_change_requested_at && $user->email_change_requested_at->addHours(24)->isPast()) {
            return false;
        }

        $oldEmail = $user->email;
        $newEmail = $user->pending_email;

        // Apply email change
        $user->update([
            'email' => $newEmail,
            'pending_email' => null,
            'email_change_token' => null,
            'email_change_requested_at' => null,
            'email_verified_at' => now(), // Mark new email as verified
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'email.changed',
            "Email changed: {$oldEmail} → {$newEmail}",
            'auth.profile'
        );

        return true;
    }

    /**
     * Cancel pending email change.
     */
    public function cancelEmailChange(User $user): bool
    {
        if (! $user->pending_email) {
            return false;
        }

        $pendingEmail = $user->pending_email;

        $user->update([
            'pending_email' => null,
            'email_change_token' => null,
            'email_change_requested_at' => null,
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'email.change_cancelled',
            "Cancelled email change request: {$pendingEmail}",
            'auth.profile'
        );

        return true;
    }

    /**
     * Update user password with OTP verification.
     */
    public function updatePassword(User $user, string $newPassword, string $otp): bool
    {
        // Verify OTP
        if (! $this->twoFactorService->verifyOTP($user->email, $otp)) {
            return false;
        }

        // Update password
        $user->update([
            'password' => Hash::make($newPassword),
            'password_change_required' => false,
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'password.changed',
            'Password changed via profile',
            'auth.profile'
        );

        return true;
    }

    /**
     * Replace a temporary or expired password (no OTP: the user just
     * authenticated with it) and clear the temporary flag.
     */
    public function changeRequiredPassword(User $user, string $newPassword): void
    {
        $wasTemporary = $user->password_change_required;

        $user->update([
            'password' => Hash::make($newPassword),
            'password_change_required' => false,
        ]);

        $this->authService->logActivity(
            $user->id,
            $wasTemporary ? 'password.temporary_changed' : 'password.expired_changed',
            $wasTemporary ? 'Temporary password replaced on first login' : 'Expired password replaced',
            'auth.profile'
        );
    }

    /**
     * Enable two-factor authentication for user.
     */
    public function enableTwoFactor(User $user, string $otp): bool
    {
        // Verify OTP first
        if (! $this->twoFactorService->verifyOTP($user->email, $otp)) {
            return false;
        }

        // Enable 2FA
        $user->update([
            'two_factor_enabled' => true,
            'two_factor_verified_at' => now(),
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            '2fa.enabled',
            'Enabled two-factor authentication',
            'auth.profile'
        );

        return true;
    }

    /**
     * Disable two-factor authentication for user.
     */
    public function disableTwoFactor(User $user, string $otp): bool
    {
        // Dev users cannot disable 2FA
        if ($user->isDev()) {
            return false;
        }

        // Verify OTP first
        if (! $this->twoFactorService->verifyOTP($user->email, $otp)) {
            return false;
        }

        // Disable 2FA
        $user->update([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            '2fa.disabled',
            'Disabled two-factor authentication',
            'auth.profile'
        );

        return true;
    }

    /**
     * Get roles for filter dropdown, filtered by actor's privilege level.
     * Non-dev users only see roles at their level or lower privilege (higher level number).
     *
     * @return \Illuminate\Support\Collection<int, \stdClass&object{id: int, name: string, level: int}>
     */
    public function getFilterableRoles(User $actor): \Illuminate\Support\Collection
    {
        $query = Role::orderBy('level', 'asc');

        // Non-dev actors: only show roles at their level or lower privilege
        if (! $actor->isDev()) {
            $actorHighestRole = $actor->highestRole();
            if ($actorHighestRole) {
                $query->where('level', '>=', $actorHighestRole->level);
            }
        }

        return $query->get()
            ->map(fn (Role $r) => (object) ['id' => $r->id, 'name' => $r->name, 'level' => $r->level]);
    }

    /**
     * Registered extension fields present in $data (SynAuthExtension::registerField()).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function extensionAttributes(array $data): array
    {
        return array_intersect_key($data, SynAuthExtension::getFields()->all());
    }
}
