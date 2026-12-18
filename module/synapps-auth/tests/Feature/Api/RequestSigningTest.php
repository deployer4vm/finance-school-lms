<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Middleware\Api\VerifyRequestSignature;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('generateSigningSecret creates a random secret, stores it encrypted, and returns plaintext', function () {
    $token = ApiToken::factory()->forUser($this->user)->create();

    $plaintext = $token->generateSigningSecret();

    expect($plaintext)->toBeString()->and(strlen($plaintext))->toBe(64);
    expect($token->fresh()->signing_secret)->toBe($plaintext);

    $raw = DB::table('api_tokens')->where('id', $token->id)->value('signing_secret');
    expect($raw)->not->toBe($plaintext)
        ->and($raw)->not->toBeNull();
});

test('hasSigningSecret returns false before generation and true after', function () {
    $token = ApiToken::factory()->forUser($this->user)->create();

    expect($token->hasSigningSecret())->toBeFalse();

    $token->generateSigningSecret();

    expect($token->hasSigningSecret())->toBeTrue()
        ->and($token->fresh()->hasSigningSecret())->toBeTrue();
});

test('signing_secret is hidden from array serialization', function () {
    $token = ApiToken::factory()->forUser($this->user)->create();
    $token->generateSigningSecret();

    $serialized = $token->fresh()->toArray();

    expect($serialized)->not->toHaveKey('signing_secret')
        ->and($serialized)->not->toHaveKey('token');
});

// Helper: sign a request body with the given secret.
function signRequest(string $method, string $path, string $body, string $secret, ?string $timestamp = null): array
{
    $timestamp ??= now()->toIso8601String();
    $bodyHash = hash('sha256', $body);
    $stringToSign = implode("\n", [strtoupper($method), $path, $timestamp, $bodyHash]);
    $signature = base64_encode(hash_hmac('sha256', $stringToSign, $secret, true));

    return [
        'X-Timestamp' => $timestamp,
        'X-Signature' => $signature,
    ];
}

// Helper: convert HTTP header names to Symfony/Laravel server var format (HTTP_*).
function headersToServerVars(array $headers): array
{
    $server = [];
    foreach ($headers as $name => $value) {
        $key = strtoupper(str_replace('-', '_', $name));
        $server['HTTP_'.$key] = $value;
    }

    return $server;
}

// Helper: register a temporary signed route for testing.
function registerSignedRoute(): void
{
    Route::middleware(['api', 'auth:sanctum', 'api.signed'])
        ->post('/test/signed', fn () => response()->json(['ok' => true]))
        ->name('test.signed');
}

test('accepts requests with valid signature', function () {
    registerSignedRoute();

    $token = $this->user->createToken('test-token');
    $apiToken = ApiToken::find($token->accessToken->id);
    $secret = $apiToken->generateSigningSecret();

    $body = json_encode(['amount' => 100, 'to' => 'acc-123']);
    $sigHeaders = signRequest('POST', '/test/signed', $body, $secret);

    $serverVars = headersToServerVars(array_merge($sigHeaders, [
        'Authorization' => 'Bearer '.$token->plainTextToken,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ]));
    $serverVars['CONTENT_LENGTH'] = mb_strlen($body, '8bit');
    $serverVars['CONTENT_TYPE'] = 'application/json';

    $response = $this->call('POST', '/test/signed', [], [], [], $serverVars, $body);

    $response->assertOk()->assertJson(['ok' => true]);
});

test('rejects requests without signature headers', function () {
    registerSignedRoute();

    $token = $this->user->createToken('test-token');
    $apiToken = ApiToken::find($token->accessToken->id);
    $apiToken->generateSigningSecret();

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token->plainTextToken,
        'Accept' => 'application/json',
    ])->postJson('/test/signed', ['x' => 1]);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'error' => 'missing_signature_headers',
        ]);
});

test('rejects requests with invalid signature', function () {
    registerSignedRoute();

    $token = $this->user->createToken('test-token');
    $apiToken = ApiToken::find($token->accessToken->id);
    $apiToken->generateSigningSecret();

    $body = json_encode(['x' => 1]);
    $serverVars = headersToServerVars([
        'Authorization' => 'Bearer '.$token->plainTextToken,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'X-Timestamp' => now()->toIso8601String(),
        'X-Signature' => base64_encode('not-the-right-signature'),
    ]);
    $serverVars['CONTENT_LENGTH'] = mb_strlen($body, '8bit');
    $serverVars['CONTENT_TYPE'] = 'application/json';

    $response = $this->call('POST', '/test/signed', [], [], [], $serverVars, $body);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'error' => 'invalid_signature',
        ]);
});

test('rejects tampered request body', function () {
    registerSignedRoute();

    $token = $this->user->createToken('test-token');
    $apiToken = ApiToken::find($token->accessToken->id);
    $secret = $apiToken->generateSigningSecret();

    $originalBody = json_encode(['amount' => 100]);
    $sigHeaders = signRequest('POST', '/test/signed', $originalBody, $secret);

    $tamperedBody = json_encode(['amount' => 999999]);

    $serverVars = headersToServerVars(array_merge($sigHeaders, [
        'Authorization' => 'Bearer '.$token->plainTextToken,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ]));
    $serverVars['CONTENT_LENGTH'] = mb_strlen($tamperedBody, '8bit');
    $serverVars['CONTENT_TYPE'] = 'application/json';

    $response = $this->call('POST', '/test/signed', [], [], [], $serverVars, $tamperedBody);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'error' => 'invalid_signature',
        ]);
});

test('rejects requests with expired timestamp', function () {
    registerSignedRoute();

    $token = $this->user->createToken('test-token');
    $apiToken = ApiToken::find($token->accessToken->id);
    $secret = $apiToken->generateSigningSecret();

    $body = json_encode(['x' => 1]);
    $staleTimestamp = now()->subMinutes(10)->toIso8601String();
    $sigHeaders = signRequest('POST', '/test/signed', $body, $secret, $staleTimestamp);

    $serverVars = headersToServerVars(array_merge($sigHeaders, [
        'Authorization' => 'Bearer '.$token->plainTextToken,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ]));
    $serverVars['CONTENT_LENGTH'] = mb_strlen($body, '8bit');
    $serverVars['CONTENT_TYPE'] = 'application/json';

    $response = $this->call('POST', '/test/signed', [], [], [], $serverVars, $body);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'error' => 'timestamp_expired',
        ]);
});

test('rejects when token has no signing secret', function () {
    registerSignedRoute();

    $token = $this->user->createToken('test-token');

    $body = json_encode(['x' => 1]);
    $sigHeaders = signRequest('POST', '/test/signed', $body, 'unused-secret');

    $serverVars = headersToServerVars(array_merge($sigHeaders, [
        'Authorization' => 'Bearer '.$token->plainTextToken,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ]));
    $serverVars['CONTENT_LENGTH'] = mb_strlen($body, '8bit');
    $serverVars['CONTENT_TYPE'] = 'application/json';

    $response = $this->call('POST', '/test/signed', [], [], [], $serverVars, $body);

    $response->assertStatus(403)
        ->assertJson([
            'success' => false,
            'error' => 'signing_not_configured',
        ]);
});

test('accepts GET requests with empty body hash', function () {
    // The synapps-fallback catch-all `GET /{path}` intercepts inline test routes,
    // so we exercise the middleware directly with a synthesized Request.
    $token = $this->user->createToken('test-token');
    $apiToken = ApiToken::find($token->accessToken->id);
    $secret = $apiToken->generateSigningSecret();

    $sigHeaders = signRequest('GET', '/test/signed-get', '', $secret);

    $request = Request::create('/test/signed-get', 'GET');
    foreach ($sigHeaders as $name => $value) {
        $request->headers->set($name, $value);
    }
    $request->setUserResolver(fn () => tap($this->user->fresh(), fn ($u) => $u->withAccessToken($apiToken->fresh())));

    $middleware = new VerifyRequestSignature;
    $response = $middleware->handle($request, fn () => response()->json(['ok' => true]));

    expect($response->getStatusCode())->toBe(200);
    expect(json_decode($response->getContent(), true))->toBe(['ok' => true]);
});

test('respects custom tolerance parameter', function () {
    Route::middleware(['api', 'auth:sanctum', 'api.signed:60'])
        ->post('/test/signed-strict', fn () => response()->json(['ok' => true]))
        ->name('test.signed-strict');

    $token = $this->user->createToken('test-token');
    $apiToken = ApiToken::find($token->accessToken->id);
    $secret = $apiToken->generateSigningSecret();

    $body = json_encode(['x' => 1]);
    $timestamp = now()->subMinutes(2)->toIso8601String();
    $sigHeaders = signRequest('POST', '/test/signed-strict', $body, $secret, $timestamp);

    $serverVars = headersToServerVars(array_merge($sigHeaders, [
        'Authorization' => 'Bearer '.$token->plainTextToken,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ]));
    $serverVars['CONTENT_LENGTH'] = mb_strlen($body, '8bit');
    $serverVars['CONTENT_TYPE'] = 'application/json';

    $response = $this->call('POST', '/test/signed-strict', [], [], [], $serverVars, $body);

    $response->assertStatus(401)
        ->assertJson(['error' => 'timestamp_expired']);
});

test('uses constant-time comparison to prevent timing attacks', function () {
    registerSignedRoute();

    $token = $this->user->createToken('test-token');
    $apiToken = ApiToken::find($token->accessToken->id);
    $secret = $apiToken->generateSigningSecret();

    $body = json_encode(['x' => 1]);
    $sigHeaders = signRequest('POST', '/test/signed', $body, $secret);

    $originalSig = $sigHeaders['X-Signature'];
    $firstChar = $originalSig[0];
    $sigHeaders['X-Signature'] = ($firstChar === 'A' ? 'B' : 'A').substr($originalSig, 1);

    $serverVars = headersToServerVars(array_merge($sigHeaders, [
        'Authorization' => 'Bearer '.$token->plainTextToken,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ]));
    $serverVars['CONTENT_LENGTH'] = mb_strlen($body, '8bit');
    $serverVars['CONTENT_TYPE'] = 'application/json';

    $response = $this->call('POST', '/test/signed', [], [], [], $serverVars, $body);

    $response->assertStatus(401)->assertJson(['error' => 'invalid_signature']);

    $source = file_get_contents(__DIR__.'/../../../src/Http/Middleware/Api/VerifyRequestSignature.php');
    expect($source)->toContain('hash_equals(');
});
