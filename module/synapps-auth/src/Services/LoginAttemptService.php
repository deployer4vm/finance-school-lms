<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use VmEngine\SynAuth\Models\LoginAttempt;

class LoginAttemptService
{
    /**
     * Paginate failed login attempts matching the given filters.
     *
     * @return LengthAwarePaginator<int, LoginAttempt>
     */
    public function paginateFailed(
        ?string $search,
        int|string|null $userId,
        ?string $reason,
        ?string $dateFrom,
        ?string $dateTo,
        string $sortField,
        string $sortDirection,
        int $perPage,
        ?string $country = null,
    ): LengthAwarePaginator {
        $query = LoginAttempt::query()->where('successful', false)->with('user:id,name,email');

        if (! empty($search) && strlen($search) >= 2) {
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if (! empty($userId)) {
            $query->where('user_id', $userId);
        }

        if (! empty($reason)) {
            $query->where('failure_reason', $reason);
        }

        if (! empty($country)) {
            $query->where('country_code', $country);
        }

        if (! empty($dateFrom)) {
            $query->whereDate('attempted_at', '>=', $dateFrom);
        }

        if (! empty($dateTo)) {
            $query->whereDate('attempted_at', '<=', $dateTo);
        }

        $sortDirection = $sortDirection === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortField, $sortDirection)
            ->paginate($perPage)
            ->onEachSide(1);
    }
}
