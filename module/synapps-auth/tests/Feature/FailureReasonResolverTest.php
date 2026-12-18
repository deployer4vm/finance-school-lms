<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use VmEngine\SynAuth\Contracts\LoginFailureReasonEnum;
use VmEngine\SynAuth\Enums\LoginFailureReason;
use VmEngine\SynAuth\Services\FailureReasonResolver;

it('resolves a null/empty reason to a dash', function () {
    $resolver = new FailureReasonResolver;

    expect($resolver->resolve(null))->toBe(['label' => '-', 'color' => 'gray']);
    expect($resolver->resolve(''))->toBe(['label' => '-', 'color' => 'gray']);
});

it('resolves a known reason using the default enum', function () {
    $resolver = new FailureReasonResolver;

    $result = $resolver->resolve('account_banned');

    expect($result)->toBe([
        'label' => LoginFailureReason::AccountBanned->label(),
        'color' => 'red',
    ]);
});

it('falls back to a headline label for an unmapped legacy value', function () {
    $resolver = new FailureReasonResolver;

    expect($resolver->resolve('some_legacy_reason'))->toBe([
        'label' => 'Some Legacy Reason',
        'color' => 'gray',
    ]);
});

it('falls back to the base enum when configured with an invalid class', function () {
    Config::set('synapps.auth.login_failure_reason_enum', 'App\\Does\\Not\\Exist');

    $resolver = new FailureReasonResolver;

    expect($resolver->resolve('account_banned')['label'])->toBe(LoginFailureReason::AccountBanned->label());
});

it('uses whichever valid enum class is configured', function () {
    Config::set('synapps.auth.login_failure_reason_enum', TestOnlyFailureReason::class);

    $resolver = new FailureReasonResolver;

    expect($resolver->resolve('custom_reason'))->toBe(['label' => 'Custom Reason Label', 'color' => 'blue']);
    expect($resolver->options())->toBe([['value' => 'custom_reason', 'label' => 'Custom Reason Label']]);
});

enum TestOnlyFailureReason: string implements LoginFailureReasonEnum
{
    case Custom = 'custom_reason';

    public function label(): string
    {
        return 'Custom Reason Label';
    }

    public function color(): string
    {
        return 'blue';
    }
}
