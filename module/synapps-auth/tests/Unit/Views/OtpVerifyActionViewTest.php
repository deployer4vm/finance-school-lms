<?php

declare(strict_types=1);

it('keeps the OTP verify modal CSP-safe', function () {
    // The CSP Alpine build rejects arrow functions in attributes, which broke
    // every page embedding this modal; focus comes from synapseModal + autofocus.
    $view = (string) file_get_contents(__DIR__.'/../../../resources/views/livewire/otp-verify-action.blade.php');

    expect($view)->toContain('autofocus')
        ->and(preg_match('/\s(?:x-[\w:.-]+|@[\w.-]+)="[^"]*=>/', $view))->toBe(0);
});
