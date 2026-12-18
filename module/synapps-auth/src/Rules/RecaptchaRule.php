<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use VmEngine\SynAuth\Services\RecaptchaService;

class RecaptchaRule implements ValidationRule
{
    public function __construct(
        protected RecaptchaService $recaptchaService,
        protected string $page
    ) {}

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Skip if not enabled for this page
        if (! $this->recaptchaService->isEnabledForPage($this->page)) {
            return;
        }

        // Validate token
        $result = $this->recaptchaService->verify($value);

        if (! $result['success']) {
            $fail(__('synauth::validation.recaptcha_failed'));
        }
    }
}
