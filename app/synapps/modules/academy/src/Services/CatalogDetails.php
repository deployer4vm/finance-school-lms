<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

final class CatalogDetails
{
    public const LEVELS = [
        'all_levels' => 'All levels',
        'beginner' => 'Beginner',
        'intermediate' => 'Intermediate',
        'advanced' => 'Advanced',
    ];

    public const TEXT_SECTIONS = [
        'learning_outcomes' => 'Learning outcomes',
        'target_audience' => 'Target audience',
        'prerequisites' => 'Prerequisites',
    ];

    public const FIELDS = ['category', 'difficulty', 'estimated_minutes', 'learning_outcomes', 'target_audience', 'prerequisites'];

    /** @return array<string, list<mixed>> */
    public static function filterRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'difficulty' => ['nullable', Rule::in(array_keys(self::LEVELS))],
        ];
    }

    /** @param array{q?: ?string, category?: ?string, difficulty?: ?string} $filters */
    public static function filter(Builder $items, array $filters): Builder
    {
        return $items->whereHas('publishedVersion', function (Builder $version) use ($filters): void {
            $version->when(filled($filters['q'] ?? null), fn (Builder $query) => $query->where('title', 'like', '%'.$filters['q'].'%'))
                ->when(filled($filters['category'] ?? null), fn (Builder $query) => $query->where('category', 'like', '%'.$filters['category'].'%'))
                ->when(filled($filters['difficulty'] ?? null), fn (Builder $query) => $query->where('difficulty', $filters['difficulty']));
        });
    }

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:120'],
            'difficulty' => ['nullable', Rule::in(array_keys(self::LEVELS))],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:60000'],
            'learning_outcomes' => ['nullable', 'string', 'max:4000'],
            'target_audience' => ['nullable', 'string', 'max:4000'],
            'prerequisites' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
