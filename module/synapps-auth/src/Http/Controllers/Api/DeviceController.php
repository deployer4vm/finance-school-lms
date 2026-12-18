<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use VmEngine\SynAuth\Services\ApiAuthService;

class DeviceController extends Controller
{
    public function __construct(protected ApiAuthService $apiAuthService) {}

    /**
     * List all devices for authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $result = $this->apiAuthService->getDevices($user);

        return response()->json($result, 200);
    }

    /**
     * Revoke a specific device and all its tokens.
     */
    public function revoke(Request $request, string $deviceId): JsonResponse
    {
        $user = $request->user();

        $result = $this->apiAuthService->revokeDevice($user, $deviceId);

        $statusCode = $result['success'] ? 200 : 404;

        return response()->json($result, $statusCode);
    }
}
