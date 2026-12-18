<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Strong Password Validation Rule
 *
 * Always enforces base complexity (min 8, mixed case, numbers, symbols).
 * When `synapps.auth.password.stronger_validation` is enabled, also rejects
 * passwords that embed a word from configured user fields (e.g. name,
 * email, username) or a commonly used/generic password.
 */
class StrongPasswordRule implements DataAwareRule, ValidationRule, ValidatorAwareRule
{
    /**
     * Default list of commonly used/generic passwords, used when
     * `synapps.auth.password.common_words` is not configured.
     */
    public const DEFAULT_COMMON_WORDS = [
        'password', 'password1', 'password123', '12345678', '123456789',
        'qwerty', 'qwerty123', 'letmein', 'welcome', 'welcome1',
        'admin', 'admin123', 'administrator', 'iloveyou', 'sunshine',
        'monkey', 'dragon', 'football', 'baseball', 'master',
        'login', 'passw0rd', 'trustno1', 'superman', 'batman',
        'starwars', 'princess', 'flower', 'hunter', 'shadow',
        'freedom', 'whatever', 'internet', 'changeme', 'default',
        'guest', 'access', 'system', 'secret', 'letmein1',
    ];

    /**
     * The minimum length of a token (from a checked field or common word)
     * for it to be considered when scanning the password.
     */
    protected const MIN_TOKEN_LENGTH = 4;

    /**
     * The data under validation.
     *
     * @var array<string, mixed>
     */
    protected array $data = [];

    protected ?Validator $validator = null;

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('synauth::validation.password.contains_common_word'));

            return;
        }

        $baseValidator = ValidatorFacade::make(
            [$attribute => $value],
            [$attribute => Password::min(8)->mixedCase()->numbers()->symbols()],
        );

        if ($baseValidator->fails()) {
            foreach ($baseValidator->errors()->get($attribute) as $message) {
                $fail(is_array($message) ? implode(' ', $message) : $message);
            }

            return;
        }

        if (! config('synapps.auth.password.stronger_validation', false)) {
            return;
        }

        if ($this->containsFieldWord($value)) {
            $fail(__('synauth::validation.password.contains_field'));

            return;
        }

        if ($this->containsCommonWord($value)) {
            $fail(__('synauth::validation.password.contains_common_word'));
        }
    }

    /**
     * Set the data under validation.
     *
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;

        return $this;
    }

    /**
     * Determine whether the password contains a word derived from one of
     * the configured "check fields" (from the validation payload, falling
     * back to the authenticated user).
     */
    protected function containsFieldWord(string $password): bool
    {
        $fields = config('synapps.auth.password.check_fields', ['name', 'email', 'username']);
        $user = Auth::user();

        foreach ($fields as $field) {
            $fieldValue = $this->data[$field] ?? null;

            if ($fieldValue === null && $user !== null) {
                $fieldValue = $user->{$field} ?? null;
            }

            if (! is_string($fieldValue) || $fieldValue === '') {
                continue;
            }

            // An address is judged by its local part only. Tokenising the whole of it turns the domain and the
            // TLD into tokens too, so every password containing "test" was refused for a user at any .test
            // address — and "mail", "cloud" or a company name would do the same on a real domain.
            if (str_contains($fieldValue, '@')) {
                $fieldValue = explode('@', $fieldValue, 2)[0];

                if ($fieldValue === '') {
                    continue;
                }
            }

            if ($this->containsToken($password, $fieldValue)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the password contains one of the configured
     * commonly used/generic words.
     */
    protected function containsCommonWord(string $password): bool
    {
        $commonWords = config('synapps.auth.password.common_words', self::DEFAULT_COMMON_WORDS);

        foreach ($commonWords as $word) {
            if (! is_string($word) || strlen($word) < self::MIN_TOKEN_LENGTH) {
                continue;
            }

            if (str_contains(strtolower($password), strtolower($word))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tokenize a field value on non-alphanumeric boundaries and check
     * whether the password contains any resulting token (case-insensitive,
     * ignoring tokens shorter than the minimum token length).
     */
    protected function containsToken(string $password, string $fieldValue): bool
    {
        $tokens = preg_split('/[^a-zA-Z0-9]+/', $fieldValue, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lowerPassword = strtolower($password);

        foreach ($tokens as $token) {
            if (strlen($token) < self::MIN_TOKEN_LENGTH) {
                continue;
            }

            if (str_contains($lowerPassword, strtolower($token))) {
                return true;
            }
        }

        return false;
    }
}
