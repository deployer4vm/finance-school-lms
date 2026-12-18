<?php

declare(strict_types=1);

return [
    'start' => 'Impersonate',
    'stop' => 'Stop impersonating',
    'confirm_title' => 'Impersonate user?',
    'confirm_message' => 'You will act as :name until you stop. Every action is logged under :name with your name attached.',
    'banner' => 'You are acting as :name.',
    'via' => 'via :name',
    'performed_by_support' => 'Performed by support',
    'filter' => [
        'label' => 'Source',
        'all' => 'All',
        'normal' => 'Normal',
        'impersonated' => 'Impersonated',
    ],
    'messages' => [
        'not_allowed' => 'You are not allowed to impersonate this user.',
        'not_impersonating' => 'You are not impersonating anyone.',
        'blocked' => 'This page is not available while impersonating.',
    ],
];
