<?php

declare(strict_types=1);

/**
 * Simple API Testing Script for synapps-auth API
 *
 * Usage:
 * 1. Set your API_BASE_URL below
 * 2. Run: php api-test.php
 *
 * This script will:
 * - Login to get access/refresh tokens
 * - Test protected endpoints
 * - List devices
 * - Test token refresh
 * - Logout
 */

// ========================================
// Configuration
// ========================================

$API_BASE_URL = 'http://synapse.test/api/v1'; // Change to your API URL
$EMAIL = 'theadods@gmail.com';
$PASSWORD = 'server87A~';
$DEVICE_NAME = 'Test Device';
$DEVICE_ID = 'test-device-'.time();

// Colors for terminal output
$COLORS = [
    'reset' => "\033[0m",
    'green' => "\033[32m",
    'red' => "\033[31m",
    'yellow' => "\033[33m",
    'blue' => "\033[34m",
    'cyan' => "\033[36m",
];

// ========================================
// Helper Functions
// ========================================

function makeRequest($method, $url, $data = null, $headers = [])
{
    $ch = curl_init();

    $defaultHeaders = [
        'Content-Type: application/json',
        'Accept: application/json',
    ];

    $allHeaders = array_merge($defaultHeaders, $headers);

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $allHeaders,
        CURLOPT_FOLLOWLOCATION => true,
    ]);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($error) {
        return [
            'success' => false,
            'error' => $error,
            'http_code' => $httpCode,
        ];
    }

    return [
        'success' => $httpCode >= 200 && $httpCode < 300,
        'http_code' => $httpCode,
        'data' => json_decode($response, true),
        'raw' => $response,
    ];
}

function printSection($title)
{
    global $COLORS;
    echo "\n".$COLORS['cyan'].str_repeat('=', 60).$COLORS['reset']."\n";
    echo $COLORS['cyan'].$title.$COLORS['reset']."\n";
    echo $COLORS['cyan'].str_repeat('=', 60).$COLORS['reset']."\n\n";
}

function printSuccess($message)
{
    global $COLORS;
    echo $COLORS['green'].'✓ '.$message.$COLORS['reset']."\n";
}

function printError($message)
{
    global $COLORS;
    echo $COLORS['red'].'✗ '.$message.$COLORS['reset']."\n";
}

function printInfo($message)
{
    global $COLORS;
    echo $COLORS['yellow'].'ℹ '.$message.$COLORS['reset']."\n";
}

function printData($label, $data)
{
    global $COLORS;
    echo $COLORS['blue'].$label.': '.$COLORS['reset'];
    if (is_array($data) || is_object($data)) {
        echo json_encode($data, JSON_PRETTY_PRINT)."\n";
    } else {
        echo $data."\n";
    }
}

// ========================================
// Test Script
// ========================================

printSection('API Authentication Testing Script');

printInfo("API Base URL: {$API_BASE_URL}");
printInfo("Email: {$EMAIL}");
printInfo("Device ID: {$DEVICE_ID}");

// ========================================
// 1. Login
// ========================================

printSection('1. Login');

$loginResponse = makeRequest('POST', "{$API_BASE_URL}/auth/login", [
    'credential' => $EMAIL,
    'password' => $PASSWORD,
    'device_name' => $DEVICE_NAME,
    'device_id' => $DEVICE_ID,
    'platform' => 'Web',
    'device_type' => 'browser',
]);

if (! $loginResponse['success']) {
    printError("Login failed with HTTP {$loginResponse['http_code']}");
    printData('Error', $loginResponse['data'] ?? $loginResponse['error']);
    exit(1);
}

$loginData = $loginResponse['data'];

if (isset($loginData['data']['requires_2fa']) && $loginData['data']['requires_2fa']) {
    printInfo('2FA Required - Please check your email for OTP code');
    printData('Temp Token', $loginData['data']['temp_token']);

    echo "\nEnter OTP Code: ";
    $otpCode = trim(fgets(STDIN));

    // Verify 2FA
    $verify2faResponse = makeRequest('POST', "{$API_BASE_URL}/auth/verify-2fa", [
        'temp_token' => $loginData['data']['temp_token'],
        'otp_code' => $otpCode,
    ]);

    if (! $verify2faResponse['success']) {
        printError('2FA verification failed');
        printData('Error', $verify2faResponse['data']);
        exit(1);
    }

    $loginData = $verify2faResponse['data'];
    printSuccess('2FA verified successfully');
}

if (! isset($loginData['data']['access_token'])) {
    printError('No access token received');
    printData('Response', $loginData);
    exit(1);
}

$accessToken = $loginData['data']['access_token'];
$refreshToken = $loginData['data']['refresh_token'];

printSuccess('Login successful');
printData('Access Token', substr($accessToken, 0, 20).'...');
printData('Refresh Token', substr($refreshToken, 0, 20).'...');
printData('Token Type', $loginData['data']['token_type']);
printData('Expires In', $loginData['data']['expires_in'].' seconds');

// ========================================
// 2. Get Current User
// ========================================

printSection('2. Get Current User (/auth/me)');

$meResponse = makeRequest('GET', "{$API_BASE_URL}/auth/me", null, [
    "Authorization: Bearer {$accessToken}",
]);

if ($meResponse['success']) {
    printSuccess('User data retrieved');
    printData('User', $meResponse['data']['data']['user']);
} else {
    printError("Failed to get user data (HTTP {$meResponse['http_code']})");
    printData('Error', $meResponse['data']);
}

// ========================================
// 3. List Devices
// ========================================

printSection('3. List Devices');

$devicesResponse = makeRequest('GET', "{$API_BASE_URL}/auth/devices", null, [
    "Authorization: Bearer {$accessToken}",
]);

if ($devicesResponse['success']) {
    $devices = $devicesResponse['data']['data']['devices'];
    printSuccess('Devices retrieved: '.count($devices).' device(s)');

    foreach ($devices as $device) {
        echo "\n";
        printData('  Device ID', $device['device_id']);
        printData('  Name', $device['device_name']);
        printData('  Platform', $device['platform'] ?? 'N/A');
        printData('  Last Active', $device['last_active_at']);
    }
} else {
    printError("Failed to get devices (HTTP {$devicesResponse['http_code']})");
    printData('Error', $devicesResponse['data']);
}

// ========================================
// 4. Token Refresh
// ========================================

printSection('4. Token Refresh');

$refreshResponse = makeRequest('POST', "{$API_BASE_URL}/auth/refresh", [
    'refresh_token' => $refreshToken,
]);

if ($refreshResponse['success']) {
    $newAccessToken = $refreshResponse['data']['data']['access_token'];
    $newRefreshToken = $refreshResponse['data']['data']['refresh_token'];

    printSuccess('Token refreshed successfully');
    printData('New Access Token', substr($newAccessToken, 0, 20).'...');
    printData('New Refresh Token', substr($newRefreshToken, 0, 20).'...');

    // Update tokens
    $accessToken = $newAccessToken;
    $refreshToken = $newRefreshToken;
} else {
    printError("Token refresh failed (HTTP {$refreshResponse['http_code']})");
    printData('Error', $refreshResponse['data']);
}

// ========================================
// 5. Test Protected Endpoint Again
// ========================================

printSection('5. Test Protected Endpoint with New Token');

$meResponse2 = makeRequest('GET', "{$API_BASE_URL}/auth/me", null, [
    "Authorization: Bearer {$accessToken}",
]);

if ($meResponse2['success']) {
    printSuccess('New token works correctly');
} else {
    printError("New token failed (HTTP {$meResponse2['http_code']})");
}

// ========================================
// 6. Logout
// ========================================

printSection('6. Logout');

echo 'Do you want to logout? (y/n): ';
$logout = trim(fgets(STDIN));

if (strtolower($logout) === 'y') {
    $logoutResponse = makeRequest('POST', "{$API_BASE_URL}/auth/logout", [], [
        "Authorization: Bearer {$accessToken}",
    ]);

    if ($logoutResponse['success']) {
        printSuccess('Logged out successfully');

        // Try to use token after logout (should fail)
        printInfo('Testing token after logout...');
        $testAfterLogout = makeRequest('GET', "{$API_BASE_URL}/auth/me", null, [
            "Authorization: Bearer {$accessToken}",
        ]);

        if (! $testAfterLogout['success']) {
            printSuccess('Token correctly invalidated (HTTP '.$testAfterLogout['http_code'].')');
        } else {
            printError('Token still works after logout (unexpected)');
        }
    } else {
        printError("Logout failed (HTTP {$logoutResponse['http_code']})");
        printData('Error', $logoutResponse['data']);
    }
} else {
    printInfo('Logout skipped');
}

// ========================================
// Summary
// ========================================

printSection('Testing Complete');
printSuccess('All API endpoints tested');

echo "\n".$COLORS['cyan'].'Next Steps:'.$COLORS['reset']."\n";
echo "- Test with 2FA enabled user\n";
echo "- Test rate limiting (make multiple rapid requests)\n";
echo "- Test permission-protected endpoints\n";
echo "- Test device revocation\n";
echo "- Test expired tokens\n";

echo "\n";
