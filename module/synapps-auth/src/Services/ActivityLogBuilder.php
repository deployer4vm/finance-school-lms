<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Support\Facades\Auth;
use RuntimeException;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\User;

class ActivityLogBuilder
{
    private ?string $module = null;

    private ?string $feature = null;

    private ?string $action = null;

    private ?int $userId = null;

    private ?string $description = null;

    /** @var array<string, mixed>|null */
    private ?array $before = null;

    /** @var array<string, mixed>|null */
    private ?array $after = null;

    public function module(string $module): self
    {
        $this->module = $module;

        return $this;
    }

    public function feature(string $feature): self
    {
        $this->feature = $feature;

        return $this;
    }

    public function action(string $action): self
    {
        $this->action = $action;

        return $this;
    }

    public function user(int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function description(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function metaBefore(array $data): self
    {
        $this->before = $data;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function metaAfter(array $data): self
    {
        $this->after = $data;

        return $this;
    }

    /**
     * Resolve defaults and write the activity log entry.
     *
     * @throws RuntimeException if action() was never called
     */
    public function log(): void
    {
        if ($this->action === null) {
            throw new RuntimeException('ActivityLogBuilder: action() must be set before log().');
        }

        $authId = Auth::id();
        $userId = $this->userId ?? ($authId === null ? null : (int) $authId);
        $module = $this->module ?? 'auth';
        $feature = $this->feature ?? 'authentication';
        $description = $this->description ?? $this->defaultDescription($userId, $module, $feature);

        SynAuth::logActivity(
            $userId,
            $this->action,
            $description,
            $feature,
            $module,
            $this->before,
            $this->after,
        );
    }

    private function defaultDescription(?int $userId, string $module, string $feature): string
    {
        $actor = $userId !== null ? User::find($userId)?->name : null;

        return ($actor ?? 'System')." performed {$this->action} on {$module}.{$feature}";
    }
}
