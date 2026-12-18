<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\ApiAuthService;

class AuthController extends Controller
{
    public function __construct(protected ApiAuthService $apiAuthService) {}

    /**
     * Login user via API.
     */
    public function login(Request $request): JsonResponse
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'credential' => 'required|string',
            'password' => 'required|string',
            'device_name' => 'required|string|max:255',
            'device_id' => 'nullable|string|max:64',
            'device_type' => 'nullable|string|max:50',
            'platform' => 'nullable|string|max:50',
            'os_version' => 'nullable|string|max:255',
            'app_version' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Extract device info
        $deviceInfo = [
            'device_name' => $request->input('device_name'),
            'device_id' => $request->input('device_id'),
            'device_type' => $request->input('device_type'),
            'platform' => $request->input('platform'),
            'os_version' => $request->input('os_version'),
            'app_version' => $request->input('app_version'),
        ];

        // Attempt login
        $result = $this->apiAuthService->login(
            $request->input('credential'),
            $request->input('password'),
            $deviceInfo
        );

        // Determine status code
        $statusCode = $result['success'] ? 200 : ($result['requires_2fa'] ?? false ? 200 : 401);

        if (isset($result['error'])) {
            match ($result['error']) {
                'account_banned', 'account_blocked', 'account_inactive', 'password_change_required', 'ip_blocked' => $statusCode = 403,
                'validation_error' => $statusCode = 422,
                default => null,
            };
        }

        return response()->json($result, $statusCode);
    }

    /**
     * Verify 2FA code and complete login.
     */
    public function verify2FA(Request $request): JsonResponse
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'temp_token' => 'required|string|size:64',
            'otp_code' => 'required|string|size:6',
            'device_name' => 'nullable|string|max:255',
            'device_id' => 'nullable|string|max:64',
            'device_type' => 'nullable|string|max:50',
            'platform' => 'nullable|string|max:50',
            'os_version' => 'nullable|string|max:255',
            'app_version' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Extract device info
        $deviceInfo = [
            'device_name' => $request->input('device_name', 'Unknown Device'),
            'device_id' => $request->input('device_id'),
            'device_type' => $request->input('device_type'),
            'platform' => $request->input('platform'),
            'os_version' => $request->input('os_version'),
            'app_version' => $request->input('app_version'),
        ];

        // Verify 2FA
        $result = $this->apiAuthService->verify2FA(
            $request->input('temp_token'),
            $request->input('otp_code'),
            $deviceInfo
        );

        $statusCode = $result['success'] ? 200 : 401;

        return response()->json($result, $statusCode);
    }

    /**
     * Refresh access token.
     */
    public function refresh(Request $request): JsonResponse
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'refresh_token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Refresh token
        $result = $this->apiAuthService->refresh($request->input('refresh_token'));

        $statusCode = $result['success'] ? 200 : 401;

        return response()->json($result, $statusCode);
    }

    /**
     * Logout user (revoke tokens).
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        // Optional: device_id to logout specific device
        $deviceId = $request->input('device_id');

        $result = $this->apiAuthService->logout($user, $deviceId);

        return response()->json($result, 200);
    }

    /**
     * Revoke all tokens for user.
     */
    public function revokeAll(Request $request): JsonResponse
    {
        $user = $request->user();

        $result = $this->apiAuthService->revokeAllTokens($user);

        return response()->json($result, 200);
    }

    /**
     * Get current authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'avatar_url' => $user->avatar_url,
                    'email_verified_at' => $user->email_verified_at,
                    'two_factor_enabled' => $user->two_factor_enabled,
                    'status' => $user->status,
                    'created_at' => $user->created_at,
                    'roles' => $user->roles->map(fn ($role) => [
                        'id' => $role->id,
                        'name' => $role->name,
                        'slug' => $role->slug,
                        'level' => $role->level,
                    ])->toArray(),
                    'permissions' => $this->getUserPermissions($user),
                ],
            ],
        ], 200);
    }

    /**
     * Get user's permissions (simplified list).
     *
     * @return array<int, string>
     */
    protected function getUserPermissions(User $user): array
    {
        // If dev, return indicator
        if ($user->isDev()) {
            return ['*']; // Wildcard indicating all permissions
        }

        // Get all role permissions for user
        $permissions = [];
        foreach ($user->roles as $role) {
            $rolePermissions = $role->permissions; // Assuming relationship exists
            foreach ($rolePermissions as $permission) {
                $permKey = $permission->module_slug.'.'.$permission->feature_slug;
                if ($permission->sub_feature_slug) {
                    $permKey .= '.'.$permission->sub_feature_slug;
                }

                // Add CRUD actions
                if ($permission->can_create) {
                    $permissions[] = $permKey.'.create';
                }
                if ($permission->can_read) {
                    $permissions[] = $permKey.'.read';
                }
                if ($permission->can_update) {
                    $permissions[] = $permKey.'.update';
                }
                if ($permission->can_delete) {
                    $permissions[] = $permKey.'.delete';
                }
            }
        }

        return array_unique($permissions);
    }
}
