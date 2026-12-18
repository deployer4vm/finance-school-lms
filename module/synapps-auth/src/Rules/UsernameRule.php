<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Username Validation Rule
 *
 * Validates username format based on configuration:
 * - Length (min/max from config)
 * - Pattern (alphanumeric + underscore/dash)
 * - Clear error messages
 */
class UsernameRule implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Get configuration
        $minLength = config('synapps.auth.username.min_length', 3);
        $maxLength = config('synapps.auth.username.max_length', 20);
        $pattern = config('synapps.auth.username.pattern', '^[a-zA-Z0-9_-]+$');

        // Check if value is string
        if (! is_string($value)) {
            $fail(__('synauth::validation.username.invalid'));

            return;
        }

        // Check minimum length
        if (strlen($value) < $minLength) {
            $fail(__('synauth::validation.username.min_length', ['min' => $minLength]));

            return;
        }

        // Check maximum length
        if (strlen($value) > $maxLength) {
            $fail(__('synauth::validation.username.max_length', ['max' => $maxLength]));

            return;
        }

        // Check pattern (alphanumeric + underscore/dash)
        if (! preg_match('/'.stripslashes($pattern).'/', $value)) {
            $fail(__('synauth::validation.username.pattern'));

            return;
        }
    }
}
