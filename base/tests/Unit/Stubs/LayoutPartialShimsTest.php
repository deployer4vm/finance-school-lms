<?php

declare(strict_types=1);

$stub = fn (string $path): string => (string) file_get_contents(__DIR__.'/../../../stubs/'.$path);

it('renders the loader once in the application theme backend layout', function () use ($stub) {
    expect(substr_count($stub('themes/application/layouts/app.blade.php'), '<x-synapse-loader />'))->toBe(1);
});

// The default theme's designer turned the global navigation loader off on purpose
// (its theme partial is a comment). The layout must not render it either way.
it('ships the default theme with the global loader disabled', function () use ($stub) {
    expect($stub('themes/default/layouts/app.blade.php'))->not->toContain('<x-synapse-loader')
        ->and($stub('themes/default/layouts/partials/loader.blade.php'))->not->toContain('<x-synapse-loader');
});
