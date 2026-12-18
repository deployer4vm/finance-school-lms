<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use VmEngine\SynAuth\Models\User;

class QuestionBankItem extends Model
{
    public const PRIVATE = 'private';

    public const SHARED = 'shared';

    protected $table = 'academy_question_bank_items';

    protected $fillable = [
        'owner_id', 'source_question_id', 'category', 'visibility', 'archived',
        'prompt', 'choices', 'correct_index', 'explanation',
    ];

    protected $hidden = ['correct_index', 'explanation'];

    protected function casts(): array
    {
        return ['choices' => 'array', 'correct_index' => 'integer', 'archived' => 'boolean'];
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! CourseEditorialAccess::isAdministrator($user)) {
            $query->where(fn (Builder $visible) => $visible->where('owner_id', $user->id)
                ->orWhere(fn (Builder $shared) => $shared->where('visibility', self::SHARED)->where('archived', false)));
        }
    }

    #[Scope]
    protected function manageableBy(Builder $query, User $user): void
    {
        if (! CourseEditorialAccess::isAdministrator($user)) {
            $query->where('owner_id', $user->id)->where('visibility', self::PRIVATE);
        }
    }

    #[Scope]
    protected function matching(Builder $query, ?string $search, ?string $category): void
    {
        $query->when(filled($search), fn (Builder $matches) => $matches
            ->where(fn (Builder $terms) => $terms->where('prompt', 'like', '%'.$search.'%')
                ->orWhere('category', 'like', '%'.$search.'%')))
            ->when(filled($category), fn (Builder $categories) => $categories->where('category', $category));
    }
}
