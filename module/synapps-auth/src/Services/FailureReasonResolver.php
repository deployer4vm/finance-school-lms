<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Support\Str;
use VmEngine\SynAuth\Contracts\LoginFailureReasonEnum;
use VmEngine\SynAuth\Enums\LoginFailureReason;

class FailureReasonResolver
{
    /**
     * Resolve a raw `login_attempts.failure_reason` value into a display
     * label and badge color, using whichever enum class is configured.
     *
     * @return array{label: string, color: string}
     */
    public function resolve(?string $value): array
    {
        if ($value === null || $value === '') {
            return ['label' => '-', 'color' => 'gray'];
        }

        $enumClass = $this->enumClass();
        $case = $enumClass::tryFrom($value);

        if ($case === null) {
            return ['label' => Str::headline($value), 'color' => 'gray'];
        }

        return ['label' => $case->label(), 'color' => $case->color()];
    }

    /**
     * All cases of the configured enum, for populating a filter dropdown.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function options(): array
    {
        return array_map(
            fn (LoginFailureReasonEnum $case) => ['value' => (string) $case->value, 'label' => $case->label()],
            $this->enumClass()::cases()
        );
    }

    /**
     * @return class-string<LoginFailureReasonEnum>
     */
    private function enumClass(): string
    {
        /** @var class-string<LoginFailureReasonEnum> $configured */
        $configured = config('synapps.auth.login_failure_reason_enum', LoginFailureReason::class);

        if (! enum_exists($configured) || ! is_subclass_of($configured, LoginFailureReasonEnum::class)) {
            return LoginFailureReason::class;
        }

        return $configured;
    }
}
