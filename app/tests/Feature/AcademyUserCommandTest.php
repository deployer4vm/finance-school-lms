<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

it('provisions the canonical role with a hashed password, login policy, and audit event', function (string $input, string $role, bool $backend) {
    $this->artisan('academy:user', ['email' => '  Person@Example.test ', '--role' => $input, '--name' => 'New User'])
        ->expectsQuestion('Password (minimal 12 karakter)', 'A-demo-strong-password!')
        ->expectsQuestion('Confirm password', 'A-demo-strong-password!')
        ->assertSuccessful();

    $user = User::where('email', 'person@example.test')->sole();
    expect($user->getRoles())->toBe([$role]);
    expect($user->canAccessBackend())->toBe($backend);
    expect($user->two_factor_enabled)->toBe($backend);
    expect($user->email_verified_at)->toBeNull();
    expect(Hash::check('A-demo-strong-password!', $user->password))->toBeTrue();
    $audit = UserActivity::where('user_id', $user->id)->sole();
    expect($audit->action)->toBe('academy.user.created');
    expect($audit->metadata)->toBe(['source' => 'console', 'role' => $role]);
})->with([
    'web developer' => ['webdev', 'dev', true],
    'super administrator' => ['super', 'super-admin', true],
    'platform administrator' => ['admin', 'admin', true],
    'teacher' => ['teacher', 'instructor', true],
    'author' => ['AUTHOR', 'instructor', true],
    'student' => ['student', 'user', false],
    'reviewer' => ['reviewer', 'reviewer', true],
    'finance operator' => ['finance', 'finance', true],
]);

it('provisions one account for each of the core roles in defaults mode', function () {
    $accounts = [
        ['WebDev', 'developer@example.test', 'dev'],
        ['Super Admin', 'super@example.test', 'super-admin'],
        ['Platform Admin', 'admin@example.test', 'admin'],
        ['Instructor', 'teacher@example.test', 'instructor'],
        ['Student', 'student@example.test', 'user'],
    ];
    $command = $this->artisan('academy:user', ['--defaults' => true]);
    foreach ($accounts as [$label, $email]) {
        $command->expectsQuestion("Email {$label} (kosongkan untuk melewati)", $email)
            ->expectsQuestion('Password (minimal 12 karakter)', 'A-demo-strong-password!')
            ->expectsQuestion('Confirm password', 'A-demo-strong-password!');
    }
    $command->assertSuccessful()->run();

    $this->assertDatabaseCount('users', 5);
    foreach ($accounts as [$label, $email, $role]) {
        $user = User::where('email', $email)->sole();
        expect($user->name)->toBe($label);
        expect($user->getRoles())->toBe([$role]);
    }
});

it('skips default roles when the email prompt is left blank', function () {
    $this->artisan('academy:user', ['--defaults' => true])
        ->expectsQuestion('Email WebDev (kosongkan untuk melewati)', '')
        ->expectsQuestion('Email Super Admin (kosongkan untuk melewati)', '')
        ->expectsQuestion('Email Platform Admin (kosongkan untuk melewati)', '')
        ->expectsQuestion('Email Instructor (kosongkan untuk melewati)', '')
        ->expectsQuestion('Email Student (kosongkan untuk melewati)', 'student@example.test')
        ->expectsQuestion('Password (minimal 12 karakter)', 'A-demo-strong-password!')
        ->expectsQuestion('Confirm password', 'A-demo-strong-password!')
        ->assertSuccessful();

    expect(User::sole()->getRoles())->toBe(['user']);
});

it('leaves existing users and their access unchanged on a case insensitive match', function () {
    $existing = User::factory()->create(['email' => 'Existing@Example.test']);

    $this->artisan('academy:user', ['email' => 'existing@example.test', '--name' => 'Another Name', '--role' => 'webdev'])
        ->assertFailed();

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('user_activities', 0);
    expect($existing->fresh()->getRoles())->toBe([]);
    expect($existing->fresh()->password)->toBe($existing->password);
});

it('does not commit any accounts if a later account in the default batch has invalid input', function (string $secondEmail, bool $askPassword) {
    $command = $this->artisan('academy:user', ['--defaults' => true])
        ->expectsQuestion('Email WebDev (kosongkan untuk melewati)', 'developer@example.test')
        ->expectsQuestion('Password (minimal 12 karakter)', 'A-demo-strong-password!')
        ->expectsQuestion('Confirm password', 'A-demo-strong-password!')
        ->expectsQuestion('Email Super Admin (kosongkan untuk melewati)', $secondEmail);
    if ($askPassword) {
        $command->expectsQuestion('Password (minimal 12 karakter)', 'A-demo-strong-password!')
            ->expectsQuestion('Confirm password', 'Does-not-match!');
    }
    $command->assertFailed()->run();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('roles', 0);
    $this->assertDatabaseCount('user_activities', 0);
})->with([
    'duplicate' => ['Developer@example.test', false],
    'invalid password confirmation' => ['admin@example.test', true],
]);

it('refuses invalid role and option combinations before writing any accounts', function (array $options) {
    $this->artisan('academy:user', $options)->assertFailed();

    $this->assertDatabaseCount('users', 0);
})->with([
    'unknown role' => [['email' => 'new@example.test', '--role' => 'owner']],
    'defaults combined with a role' => [['--defaults' => true, '--role' => 'dev']],
    'non interactive' => [['--defaults' => true, '--no-interaction' => true]],
]);
