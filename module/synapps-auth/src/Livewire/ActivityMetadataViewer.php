<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\OtpProtectionService;
use VmEngine\SynAuth\Traits\WithOtpProtection;

/**
 * Shared, OTP-gated viewer for a UserActivity's encrypted before/after
 * metadata. Embedded once per page (backend activity log viewer and the
 * profile activity log), alongside <livewire:synauth-otp-verify-action />.
 */
class ActivityMetadataViewer extends Component
{
    use WithOtpProtection;

    public ?int $activityId = null;

    /** @var array<string, mixed>|null */
    public ?array $before = null;

    /** @var array<string, mixed>|null */
    public ?array $after = null;

    #[On('view-activity-metadata')]
    public function open(int $activityId): void
    {
        $activity = UserActivity::find($activityId);

        if (! $activity || $activity->metadata === null || ! $this->canView($activity)) {
            return;
        }

        $this->activityId = $activityId;
        $service = app(OtpProtectionService::class);

        if ($service->isPurposeVerified('view-activity-metadata', $service->getDefaultRememberMinutes())) {
            $this->reveal($activity);

            return;
        }

        $this->requireOtp('view-activity-metadata');
    }

    #[On('otp-verified')]
    public function handleOtpVerified(string $token, string $purpose): void
    {
        if ($purpose !== 'view-activity-metadata' || $this->activityId === null) {
            return;
        }

        if (! $this->validateOtpToken($token)) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::otp_protect.invalid_code'),
            ]);

            return;
        }

        app(OtpProtectionService::class)->markPurposeVerified('view-activity-metadata');

        $activity = UserActivity::find($this->activityId);

        if ($activity) {
            $this->reveal($activity);
        }
    }

    protected function canView(UserActivity $activity): bool
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->can('auth.activity_log.read') || $activity->user_id === $user->id;
    }

    protected function reveal(UserActivity $activity): void
    {
        $this->before = $activity->metadata['before'] ?? null;
        $this->after = $activity->metadata['after'] ?? null;

        $this->dispatch('open-modal-activity-metadata-viewer');
    }

    /**
     * One row per field present on either side, in first-seen order.
     *
     * @return list<array{key: string, before: array{text: string, block: bool, empty: bool}, after: array{text: string, block: bool, empty: bool}, changed: bool}>
     */
    public function diffRows(): array
    {
        $before = $this->before ?? [];
        $after = $this->after ?? [];
        $hasBoth = $this->before !== null && $this->after !== null;

        $rows = [];
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
            $rows[] = [
                'key' => (string) $key,
                'before' => self::formatValue($before[$key] ?? null),
                'after' => self::formatValue($after[$key] ?? null),
                'changed' => $hasBoth && ($before[$key] ?? null) !== ($after[$key] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * @return array{text: string, block: bool, empty: bool}
     */
    protected static function formatValue(mixed $value): array
    {
        return match (true) {
            $value === null => ['text' => '—', 'block' => false, 'empty' => true],
            is_bool($value) => ['text' => $value ? 'true' : 'false', 'block' => false, 'empty' => false],
            is_scalar($value) => ['text' => (string) $value, 'block' => false, 'empty' => false],
            default => [
                // JSON_PRETTY_PRINT indents by 4; halve it so nested rows fit the modal column.
                'text' => (string) preg_replace_callback(
                    '/^( {4})+/m',
                    fn (array $indent): string => str_repeat(' ', intdiv(strlen($indent[0]), 2)),
                    (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                ),
                'block' => true,
                'empty' => false,
            ],
        };
    }

    public function render(): View
    {
        return view('synauth::livewire.activity-metadata-viewer');
    }
}
