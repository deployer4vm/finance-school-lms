<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use SynApps\Modules\Academy\Models\QuestionBankItem;
use SynApps\Modules\Academy\Services\AssessmentQuestionInput;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use VmEngine\SynAuth\Models\User;

class QuestionBankController extends Controller
{
    public function __construct(private CourseEditorialAccess $access) {}

    public function index(Request $request): Response
    {
        $actor = $this->access->actor($request, 'academy.courses.update');
        $isAdministrator = CourseEditorialAccess::isAdministrator($actor);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
        ]);
        $status = $filters['status'] ?? 'active';
        $questions = QuestionBankItem::visibleTo($actor)->matching($filters['q'] ?? null, $filters['category'] ?? null)
            ->where('archived', $status === 'archived')->latest('updated_at')->latest('id')->paginate(20)->withQueryString();
        $categories = QuestionBankItem::visibleTo($actor)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return response()->view('academy::backend.question-bank.index', compact('questions', 'categories', 'filters', 'status', 'actor', 'isAdministrator'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request): Response
    {
        $actor = $this->access->actor($request, 'academy.courses.update');

        return $this->form($actor, null);
    }

    public function edit(Request $request, string $questionId): Response
    {
        $actor = $this->access->actor($request, 'academy.courses.update');

        return $this->form($actor, QuestionBankItem::manageableBy($actor)->findOrFail($questionId));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $this->access->actor($request, 'academy.courses.update');
        $question = QuestionBankItem::create($this->input($request, $actor) + ['owner_id' => $actor->id]);

        return redirect()->route('backend.academy.question-bank.edit', $question->id)->with('status', 'Question saved.');
    }

    public function update(Request $request, string $questionId): RedirectResponse
    {
        $actor = $this->access->actor($request, 'academy.courses.update');
        DB::transaction(function () use ($actor, $request, $questionId): void {
            $question = QuestionBankItem::manageableBy($actor)->lockForUpdate()->findOrFail($questionId);
            $question->update($this->input($request, $actor));
        }, 3);

        return redirect()->route('backend.academy.question-bank.edit', $questionId)->with('status', 'Question saved.');
    }

    private function form(User $actor, ?QuestionBankItem $question): Response
    {
        $isAdministrator = CourseEditorialAccess::isAdministrator($actor);

        return response()->view('academy::backend.question-bank.form', compact('question', 'isAdministrator'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function input(Request $request, User $actor): array
    {
        $visibilities = CourseEditorialAccess::isAdministrator($actor)
            ? [QuestionBankItem::PRIVATE, QuestionBankItem::SHARED]
            : [QuestionBankItem::PRIVATE];

        return AssessmentQuestionInput::validate($request, [
            'category' => ['nullable', 'string', 'max:80'],
            'visibility' => ['sometimes', Rule::in($visibilities)],
            'archived' => ['sometimes', 'boolean'],
        ], withExplanation: true);
    }
}
