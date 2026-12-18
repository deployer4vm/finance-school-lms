<?php

declare(strict_types=1);

use VmEngine\SynAuth\Services\OtpProtectionService;

test('a purpose is not verified until markPurposeVerified is called', function () {
    $service = app(OtpProtectionService::class);

    expect($service->isPurposeVerified('view-activity-metadata', 15))->toBeFalse();

    $service->markPurposeVerified('view-activity-metadata');

    expect($service->isPurposeVerified('view-activity-metadata', 15))->toBeTrue();
});

test('a purpose falls out of the remember window once minutes is 0 or elapsed', function () {
    $service = app(OtpProtectionService::class);

    $service->markPurposeVerified('view-activity-metadata');

    expect($service->isPurposeVerified('view-activity-metadata', 0))->toBeFalse();
});

test('different purposes have independent verification state', function () {
    $service = app(OtpProtectionService::class);

    $service->markPurposeVerified('view-activity-metadata');

    expect($service->isPurposeVerified('some-other-purpose', 15))->toBeFalse();
});
