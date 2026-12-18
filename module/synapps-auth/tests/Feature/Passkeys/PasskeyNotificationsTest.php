<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\PasskeyAdded;
use VmEngine\SynAuth\Notifications\PasskeyRemoved;

uses(RefreshDatabase::class);

test('the added email names the passkey, where it came from, and links to the Security page', function () {
    $user = User::factory()->create(['name' => 'Rani']);

    $notification = new PasskeyAdded('MacBook Touch ID', '10.0.0.7', 'Firefox');
    $mail = $notification->toMail($user);
    $text = implode("\n", [...$mail->introLines, ...$mail->outroLines]);

    expect($notification->via($user))->toBe(['mail'])
        ->and($mail->greeting)->toBe('Hello Rani,')
        ->and($text)->toContain('MacBook Touch ID')->toContain('10.0.0.7')->toContain('Firefox')
        ->and($text)->toContain("If this wasn't you")
        ->and($mail->actionUrl)->toBe(route('auth.profile.security'));
});

test('the removed email says who removed which passkeys', function (bool $byAdministrator, string $expected) {
    $mail = (new PasskeyRemoved(['Phone', 'YubiKey'], $byAdministrator))->toMail(User::factory()->create());

    expect(implode("\n", $mail->introLines))->toContain($expected)->toContain('Phone, YubiKey');
})->with([
    'by the user' => [false, 'You removed'],
    'by an admin' => [true, 'An administrator removed'],
]);
