<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\AssessmentQuestion;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\QuestionBankItem;
use SynApps\Modules\Academy\Services\AssessmentQuestionInput;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\CourseEditorialWorkflow;
use VmEngine\SynAuth\Models\User;

class AssessmentAuthoringController extends Controller
{
    public function show(Request $request, string $publicId): Response
    {
        $access = app(CourseEditorialAccess::class);
        $actor = $access->actor($request, 'academy.courses.read');
        $course = $access->scope($actor, true)->where('public_id', $publicId)->firstOrFail();
        $version = $course->versions()->orderByDesc('version')->firstOrFail();
        $module = $this->module($version, $request);
        $kind = $this->kind($request, $module);
        $assessment = $this->selection($version, $kind, $module)->with('questions')->first();
        $isPretest = $kind === Assessment::PRETEST;
        $questionModes = Assessment::questionModes($kind);
        $results = $isPretest && $assessment
            ? AssessmentAttempt::where('assessment_id', $assessment->id)->where('status', 'submitted')
                ->selectRaw('COUNT(*) as submissions, AVG(score_basis_points) as average')->first()
            : null;
        $canManageBank = $access->canEdit($actor, $course);
        $editable = $version->isEditable() && $course->status !== 'archived' && $canManageBank;
        $bankQuestions = null;
        $bankFilters = [];
        if ($editable && $assessment) {
            $bankFilters = $request->validate([
                'bank_q' => ['nullable', 'string', 'max:100'],
                'bank_category' => ['nullable', 'string', 'max:80'],
            ]);
            $bankQuestions = QuestionBankItem::visibleTo($actor)->where('archived', false)
                ->matching($bankFilters['bank_q'] ?? null, $bankFilters['bank_category'] ?? null)
                ->whereNotIn('id', $assessment->questions()->whereNotNull('bank_item_id')->reorder()->select('bank_item_id'))
                ->latest('updated_at')->latest('id')->paginate(10, ['id', 'prompt', 'category', 'visibility'], 'bank_page')
                ->withQueryString()->fragment('question-bank');
        }

        return response()->view('academy::backend.assessment', compact(
            'course', 'version', 'module', 'assessment', 'editable', 'isPretest', 'results',
            'canManageBank', 'bankQuestions', 'bankFilters', 'questionModes',
        ))->header('Cache-Control', 'private, no-store');
    }

    private function mutate(Request $request, string $publicId, Closure $callback): RedirectResponse
    {
        $access = app(CourseEditorialAccess::class);
        $actor = $access->actor($request, 'academy.courses.update');
        $input = $request->validate(['version_id' => ['required', 'integer', 'min:1']]);
        [$kind, $moduleId] = DB::transaction(function () use ($access, $actor, $publicId, $input, $callback, $request): array {
            $course = $access->scope($actor)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $workflow = app(CourseEditorialWorkflow::class);
            $version = $workflow->lockVersion($course, (int) $input['version_id']);
            $workflow->editable($version);
            $module = $this->module($version, $request);
            $kind = $this->kind($request, $module);
            $callback($version, $kind, $module, $actor);

            return [$kind, $module?->id];
        });

        [$route, $params, $message] = match ($kind) {
            Assessment::PRETEST => ['pretest', [$publicId], 'Pretest saved.'],
            Assessment::MODULE => ['module-quiz', [$publicId, $moduleId], 'Module quiz saved.'],
            default => ['assessment', [$publicId], 'Assessment saved.'],
        };

        return redirect()->route('backend.academy.courses.'.$route, $params)->with('status', $message);
    }

    public function settings(Request $request, string $publicId): RedirectResponse
    {
        return $this->mutate($request, $publicId, function (CourseVersion $version, string $kind, ?CourseModule $module) use ($request): void {
            $rules = [
                'title' => ['required', 'string', 'max:255'],
                'timer_mode' => ['required', Rule::in(['timed', 'untimed'])],
                'time_limit_minutes' => ['nullable', 'required_if:timer_mode,timed', 'integer', 'min:1', 'max:1440'],
                'question_mode' => ['sometimes', Rule::in(array_keys(Assessment::questionModes($kind)))],
                'questions_per_attempt' => ['exclude_unless:question_mode,random,module_pool', 'required', 'integer', 'between:1,100'],
            ];
            if ($kind !== Assessment::PRETEST) {
                $rules += [
                    'passing_percentage' => ['required', 'integer', 'min:1', 'max:100'],
                    'max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
                    'cooldown_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
                    'score_policy' => ['required', Rule::in([Assessment::BEST, Assessment::LATEST])],
                ];
            }
            if ($module) {
                $rules['required_for_completion'] = ['sometimes', 'boolean'];
            }
            $data = $request->validate($rules);
            $delivery = isset($data['question_mode']) ? [
                'question_mode' => $data['question_mode'],
                'questions_per_attempt' => $data['questions_per_attempt'] ?? null,
            ] : [];
            $version->assessments()->updateOrCreate(['kind' => $kind, 'course_module_id' => $module?->id], [
                'title' => $data['title'],
                'passing_percentage' => $data['passing_percentage'] ?? 1,
                'max_attempts' => $data['max_attempts'] ?? 1,
                'cooldown_minutes' => $data['cooldown_minutes'] ?? 0,
                'time_limit_minutes' => $data['timer_mode'] === 'timed' ? $data['time_limit_minutes'] : null,
                'score_policy' => $data['score_policy'] ?? Assessment::BEST,
                'required_for_completion' => $module !== null && (bool) ($data['required_for_completion'] ?? false),
            ] + $delivery);
        });
    }

    public function question(Request $request, string $publicId): RedirectResponse
    {
        return $this->mutate($request, $publicId, function (CourseVersion $version, string $kind, ?CourseModule $module) use ($request): void {
            $assessment = $this->selection($version, $kind, $module)->firstOrFail();
            $questionId = $request->route('questionId');
            $question = $questionId ? $assessment->questions()->findOrFail($questionId) : null;
            abort_if(! $question && $assessment->questions()->count() >= 100, 422, 'Maksimal 100 soal per evaluasi.');
            $data = AssessmentQuestionInput::validate($request, [
                'position' => ['required', 'integer', 'min:0', 'max:10000'],
                'points' => ['sometimes', 'required', 'integer', 'between:1,1000'],
            ], withExplanation: $module !== null);
            if ($question) {
                $question->update($data);
            } else {
                $assessment->questions()->create($data);
            }
        });
    }

    public function importQuestion(Request $request, string $publicId): RedirectResponse
    {
        return $this->mutate($request, $publicId, function (CourseVersion $version, string $kind, ?CourseModule $module, User $actor) use ($request): void {
            $data = $request->validate(['bank_item_id' => ['required', 'integer', 'min:1']]);
            $assessment = $this->selection($version, $kind, $module)->firstOrFail();
            $item = QuestionBankItem::visibleTo($actor)->where('archived', false)->lockForUpdate()->findOrFail($data['bank_item_id']);
            if ($assessment->questions()->where('bank_item_id', $item->id)->exists()) {
                return;
            }

            abort_if($assessment->questions()->count() >= 100, 422, 'An assessment can contain up to 100 questions.');
            $content = $item->only(AssessmentQuestion::CONTENT_FIELDS);
            $assessment->questions()->create($content + [
                'bank_item_id' => $item->id,
                'position' => min(10000, ((int) $assessment->questions()->reorder()->max('position')) + 1),
            ]);
        });
    }

    public function saveQuestionToBank(Request $request, string $publicId): RedirectResponse
    {
        $access = app(CourseEditorialAccess::class);
        $actor = $access->actor($request, 'academy.courses.update');
        $data = $request->validate(['version_id' => ['required', 'integer', 'min:1']]);
        $course = $access->scope($actor)->where('public_id', $publicId)->firstOrFail();
        $version = $course->versions()->findOrFail($data['version_id']);
        $module = $this->module($version, $request);
        $question = $this->selection($version, $this->kind($request, $module), $module)->firstOrFail()
            ->questions()->findOrFail($request->route('questionId'));
        $item = QuestionBankItem::firstOrCreate(
            ['owner_id' => $actor->id, 'source_question_id' => $question->id],
            $question->only(AssessmentQuestion::CONTENT_FIELDS),
        );

        return redirect()->route('backend.academy.question-bank.edit', $item->id)->with('status', 'Question saved to your bank.');
    }

    public function deleteQuestion(Request $request, string $publicId): RedirectResponse
    {
        return $this->mutate($request, $publicId, fn (CourseVersion $version, string $kind, ?CourseModule $module) => $this
            ->selection($version, $kind, $module)->firstOrFail()->questions()->findOrFail($request->route('questionId'))->delete());
    }

    public function remove(Request $request, string $publicId): RedirectResponse
    {
        return $this->mutate($request, $publicId, function (CourseVersion $version, string $kind, ?CourseModule $module): void {
            $assessment = $this->selection($version, $kind, $module)->firstOrFail();
            $assessment->questions()->delete();
            $assessment->delete();
        });
    }

    private function module(CourseVersion $version, Request $request): ?CourseModule
    {
        $id = $request->route('moduleId');

        return $id === null ? null : $version->modules()->findOrFail($id);
    }

    private function kind(Request $request, ?CourseModule $module): string
    {
        if ($module) {
            return Assessment::MODULE;
        }

        return $request->routeIs('backend.academy.courses.pretest', 'backend.academy.courses.pretest.*')
            ? Assessment::PRETEST : Assessment::FINAL;
    }

    private function selection(CourseVersion $version, string $kind, ?CourseModule $module): HasMany
    {
        return $version->assessments()->where('kind', $kind)->where('course_module_id', $module?->id);
    }
}
