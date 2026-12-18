<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;

/**
 * The app runs APP_LOCALE=id with APP_FALLBACK_LOCALE=id, so Laravel never falls
 * back to the framework's built-in English messages: without lang/id/validation.php
 * every message renders as its own key. The test suite runs in English, so the
 * locale is pinned here to reproduce what users actually see.
 */
it('renders validation messages as sentences in the app locale, not translation keys', function () {
    app()->setLocale('id');
    app()->setFallbackLocale('id');

    $messages = Validator::make(
        ['email' => 'not-an-email'],
        ['name' => 'required', 'email' => 'email', 'qty' => 'required|integer'],
    )->errors()->all();

    expect($messages)->toHaveCount(3);

    foreach ($messages as $message) {
        expect($message)->not->toStartWith('validation.');
    }
});
