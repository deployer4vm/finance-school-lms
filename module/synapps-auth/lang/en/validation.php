<?php

declare(strict_types=1);

return [
    'recaptcha_failed' => 'reCAPTCHA verification failed. Please try again.',

    'username' => [
        'invalid' => 'The :attribute must be a valid string.',
        'min_length' => 'The :attribute must be at least :min characters.',
        'max_length' => 'The :attribute must not exceed :max characters.',
        'pattern' => 'The :attribute may only contain letters, numbers, underscores, and dashes.',
    ],

    'password' => [
        'contains_field' => 'The :attribute must not contain your name, email, or username.',
        'contains_common_word' => 'The :attribute is too common. Please choose a stronger password.',
    ],
];
