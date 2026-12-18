<?php

declare(strict_types=1);

use VmEngine\SynAuth\Livewire\OtpChallenge;

/**
 * resolveBackUrl() is fed straight from the Referer header (see
 * OtpProtect/Refresh2FA middleware — `otp_protect.back_url` = raw
 * `$request->headers->get('referer')`), so it must reject any URL that
 * isn't genuinely same-origin, not merely one that shares a string prefix
 * with the app root.
 */
function resolveOtpChallengeBackUrl(?string $backUrl): string
{
    $component = new OtpChallenge;
    $method = new ReflectionMethod($component, 'resolveBackUrl');

    return $method->invoke($component, $backUrl);
}

test('a same-origin back URL is used as-is', function () {
    $backUrl = url('/some/real/page');

    expect(resolveOtpChallengeBackUrl($backUrl))->toBe($backUrl);
});

test('a null back URL falls back to the default dashboard', function () {
    expect(resolveOtpChallengeBackUrl(null))->toBe(backend_route(config('synapps.auth.routes.after_login')));
});

test('a back URL pointing at the challenge page itself falls back to the default dashboard', function () {
    $challengeUrl = route('auth.otp-challenge');

    expect(resolveOtpChallengeBackUrl($challengeUrl))->toBe(backend_route(config('synapps.auth.routes.after_login')));
});

test('a subdomain-suffix host bypass is rejected', function () {
    // url('/') has no trailing slash, so a naive str_starts_with($url,
    // url('/')) check would accept this — the app host is merely a
    // substring prefix of the attacker's real host.
    $payload = 'http://'.parse_url(url('/'), PHP_URL_HOST).'.attacker.com/phish';

    expect(resolveOtpChallengeBackUrl($payload))->toBe(backend_route(config('synapps.auth.routes.after_login')));
});

test('a userinfo (@) host bypass is rejected', function () {
    $payload = 'http://'.parse_url(url('/'), PHP_URL_HOST).'@attacker.com/';

    expect(resolveOtpChallengeBackUrl($payload))->toBe(backend_route(config('synapps.auth.routes.after_login')));
});

test('a bare concatenated host bypass is rejected', function () {
    $payload = 'http://'.parse_url(url('/'), PHP_URL_HOST).'attacker.com/';

    expect(resolveOtpChallengeBackUrl($payload))->toBe(backend_route(config('synapps.auth.routes.after_login')));
});

test('an entirely different scheme/host is rejected', function () {
    expect(resolveOtpChallengeBackUrl('https://attacker.com/'))->toBe(backend_route(config('synapps.auth.routes.after_login')));
});
