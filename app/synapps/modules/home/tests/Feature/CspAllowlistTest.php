<?php

declare(strict_types=1);

use function Pest\Laravel\get;

it('allows every external host the app loads in the Content-Security-Policy header', function () {
    $csp = (string) get('/en')->assertOk()->headers->get('Content-Security-Policy');

    expect($csp)
        ->toMatch("~style-src [^;]*https://fonts\.googleapis\.com~")
        ->toMatch("~font-src [^;]*https://fonts\.gstatic\.com~")
        ->toMatch("~script-src [^;]*https://www\.gstatic\.com~")
        ->toMatch("~frame-src [^;]*https://recaptcha\.google\.com~")
        ->toMatch("~img-src [^;]*https://picsum\.photos https://fastly\.picsum\.photos~")
        ->toMatch("~media-src [^;]*https://res\.cloudinary\.com~")
        ->and(str_contains($csp, 'example-cdn.test'))->toBeFalse();
});
