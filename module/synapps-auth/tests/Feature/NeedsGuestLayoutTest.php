<?php

declare(strict_types=1);

use VmEngine\Synapse\Services\ThemeService;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;

/** Bind a ThemeService whose resolveThemeLayout() returns the given view name, or throws. */
function fakeGuestLayoutResolver(string|RuntimeException $result): void
{
    $theme = Mockery::mock(ThemeService::class);
    $expectation = $theme->shouldReceive('resolveThemeLayout')->with('guest');

    $result instanceof RuntimeException ? $expectation->andThrow($result) : $expectation->andReturn($result);

    app()->instance('synapse.theme', $theme);
}

function guestLayoutView(): string
{
    return (new class
    {
        use NeedsGuestLayout;
    })->layoutView();
}

it('uses the theme guest layout when the theme ships one', function () {
    view()->addNamespace('fake-theme', __DIR__.'/../../resources/views/layouts');
    fakeGuestLayoutResolver('fake-theme::guest');

    expect(guestLayoutView())->toBe('fake-theme::guest');
});

it('falls back to its own guest layout when no theme provides one (synapse 4 throws)', function () {
    fakeGuestLayoutResolver(new RuntimeException('No theme ships the guest layout.'));

    expect(guestLayoutView())->toBe('synauth::layouts.guest');
});

it('falls back to its own guest layout when the resolved view does not exist (synapse 3)', function () {
    fakeGuestLayoutResolver('synapps::layouts.guest-that-was-removed');

    expect(guestLayoutView())->toBe('synauth::layouts.guest');
});
