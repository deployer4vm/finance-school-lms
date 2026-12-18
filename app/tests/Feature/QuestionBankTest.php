<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentQuestion;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\QuestionBankItem;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function questionBankActor(string $role): User
{
    $user = User::factory()->create()->refresh();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

function questionBankContent(string $prompt): array
{
    return [
        'prompt' => $prompt,
        'choices' => ['Kebutuhan pokok', 'Hiburan', 'Liburan', 'Hadiah'],
        'correct_index' => 0,
        'explanation' => 'Utamakan kebutuhan pokok saat menyusun anggaran.',
    ];
}

it('allows instructors to manage their own bank and browse active questions shared by an administrator', function (): void {
    $instructor = questionBankActor('instructor');
    $other = questionBankActor('instructor');
    $admin = questionBankActor('admin');
    $index = route('backend.academy.question-bank.index');
    $store = route('backend.academy.question-bank.store');

    $this->get($index)->assertRedirect(route('auth.login'));
    $this->actingAs(questionBankActor('user'))->get($index)
        ->assertRedirect(route(config('synapps.auth.routes.after_login_frontend', 'auth.login')));
    $this->actingAs(questionBankActor('reviewer'))->get($index)->assertForbidden();
    $this->actingAs($instructor)->get(route('backend.academy.question-bank.create'))->assertOk()->assertSeeText('New question');
    $this->post($store, questionBankContent('Soal pribadi anggaran') + ['category' => 'Anggaran', 'owner_id' => $other->id])
        ->assertRedirect();
    $personal = QuestionBankItem::sole();
    expect($personal->owner_id)->toBe($instructor->id)->and($personal->visibility)->toBe('private');
    $this->post($store, questionBankContent('Soal tidak boleh dibagikan') + ['visibility' => 'shared'])
        ->assertSessionHasErrors('visibility');

    $otherPrivate = QuestionBankItem::create(questionBankContent('Soal milik instruktur lain') + ['owner_id' => $other->id]);
    $this->actingAs($admin)->post($store, questionBankContent('Soal bersama anggaran') + ['category' => 'Anggaran', 'visibility' => 'shared'])
        ->assertRedirect();
    $shared = QuestionBankItem::where('visibility', 'shared')->sole();
    $edit = route('backend.academy.question-bank.edit', $shared->id);
    $update = route('backend.academy.question-bank.update', $shared->id);

    $this->actingAs($instructor)->get($index.'?q=anggaran&category=Anggaran')->assertOk()
        ->assertSeeText('Soal pribadi anggaran')->assertSeeText('Soal bersama anggaran')
        ->assertDontSeeText($otherPrivate->prompt)->assertDontSeeText($shared->explanation);
    $this->get($edit)->assertNotFound();
    $this->put($update, questionBankContent('Perubahan tanpa izin') + ['archived' => '1'])->assertNotFound();
    $this->get(route('backend.academy.question-bank.edit', $personal->id))->assertOk()->assertSeeText('Edit question');

    $this->actingAs($admin)->put($update, questionBankContent($shared->prompt) + ['archived' => '1'])->assertRedirect($edit);
    $this->get($index.'?status=archived')->assertOk()->assertSeeText($shared->prompt);
    $this->actingAs($instructor)->get($index)->assertOk()->assertDontSeeText($shared->prompt);
});

it('imports independent copies into each evaluation type and ignores duplicate additions', function (): void {
    $owner = questionBankActor('instructor');
    $admin = questionBankActor('admin');
    $outsider = questionBankActor('instructor');
    $course = Course::factory()->create(['status' => 'draft', 'created_by' => $owner->id]);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'workflow_status' => 'draft', 'published_at' => null]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $payload = questionBankContent('Apa prioritas sebelum liburan?');
    $shared = QuestionBankItem::create($payload + ['owner_id' => $admin->id, 'visibility' => 'shared', 'category' => 'Anggaran']);
    $other = QuestionBankItem::create(questionBankContent('Catatan pribadi penulis lain') + ['owner_id' => $outsider->id]);
    $archived = QuestionBankItem::create(questionBankContent('Soal yang diarsipkan') + ['owner_id' => $owner->id, 'archived' => true]);

    $this->actingAs($owner);
    foreach ([
        [Assessment::PRETEST, 'pretest', null],
        [Assessment::MODULE, 'module-quiz', $module->id],
        [Assessment::FINAL, 'assessment', null],
    ] as [$kind, $key, $moduleId]) {
        $assessment = Assessment::factory()->create(['course_version_id' => $version->id, 'kind' => $kind, 'course_module_id' => $moduleId]);
        AssessmentQuestion::factory()->create(['assessment_id' => $assessment->id, 'position' => 10000]);
        $params = $moduleId ? [$course->public_id, $moduleId] : [$course->public_id];
        $show = route('backend.academy.courses.'.$key, $params);
        $import = route('backend.academy.courses.'.$key.'.bank-import', $params);
        $input = ['version_id' => $version->id];

        $this->get($show.'?bank_category=Anggaran')->assertOk()
            ->assertSeeText('Add from Question Bank')->assertSeeText($shared->prompt)
            ->assertDontSeeText($other->prompt)->assertDontSeeText($archived->prompt);
        $this->post($import, $input + ['bank_item_id' => $other->id])->assertNotFound();
        $this->post($import, $input + ['bank_item_id' => $archived->id])->assertNotFound();
        $this->post($import, $input + ['bank_item_id' => $shared->id])->assertRedirect($show);
        $this->post($import, $input + ['bank_item_id' => $shared->id])->assertRedirect($show);
        $copy = $assessment->questions()->where('bank_item_id', $shared->id)->sole();
        expect($assessment->questions()->get()->last()->id)->toBe($copy->id)->and($copy->position)->toBe(10000);
        expect($copy->bank_item_id)->toBe($shared->id)->and($copy->only(AssessmentQuestion::CONTENT_FIELDS))->toEqual($payload);
    }

    $shared->update(['prompt' => 'Soal yang sudah disunting', 'archived' => true]);
    expect(AssessmentQuestion::where('bank_item_id', $shared->id)->count())->toBe(3)
        ->and(AssessmentQuestion::where('bank_item_id', $shared->id)->pluck('prompt')->unique()->all())->toBe([$payload['prompt']]);

    $url = route('backend.academy.courses.pretest.bank-import', $course->public_id);
    $this->actingAs($outsider)->post($url, ['version_id' => $version->id, 'bank_item_id' => $other->id])->assertNotFound();
    $version->update(['workflow_status' => 'published', 'published_at' => now()]);
    $this->actingAs($owner)->post($url, ['version_id' => $version->id, 'bank_item_id' => $shared->id])->assertConflict();
});

it('saves questions from a course into a private bank and retains provenance in course revisions', function (): void {
    $author = questionBankActor('instructor');
    $course = Course::factory()->create(['status' => 'published', 'created_by' => $author->id]);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'workflow_status' => 'published', 'published_at' => now()]);
    $pretest = Assessment::factory()->create(['course_version_id' => $version->id, 'kind' => Assessment::PRETEST]);
    $final = Assessment::factory()->create(['course_version_id' => $version->id, 'kind' => Assessment::FINAL]);
    $payload = questionBankContent('Bagaimana menetapkan prioritas pengeluaran?');
    $source = AssessmentQuestion::factory()->create($payload + ['assessment_id' => $pretest->id]);
    $wrongQuestion = AssessmentQuestion::factory()->create(['assessment_id' => $final->id]);
    $url = route('backend.academy.courses.pretest.questions.bank-copy', [$course->public_id, $source->id]);
    $input = ['version_id' => $version->id];

    $this->actingAs($author)->get(route('backend.academy.courses.pretest', $course->public_id))->assertOk()->assertSeeText('Save to Question Bank');
    $this->post(route('backend.academy.courses.pretest.questions.bank-copy', [$course->public_id, $wrongQuestion->id]), $input)->assertNotFound();
    $this->post($url, $input)->assertRedirect();
    $saved = QuestionBankItem::sole();
    $this->post($url, $input)->assertRedirect(route('backend.academy.question-bank.edit', $saved->id));
    expect($saved->owner_id)->toBe($author->id)->and($saved->source_question_id)->toBe($source->id)
        ->and($saved->visibility)->toBe('private')
        ->and($saved->only(AssessmentQuestion::CONTENT_FIELDS))->toEqual($payload);
    $this->put(route('backend.academy.question-bank.update', $saved->id), questionBankContent('Versi pustaka baru'))->assertRedirect();
    expect($source->fresh()->prompt)->toBe($payload['prompt']);

    $source->update(['bank_item_id' => $saved->id]);
    $this->post(route('backend.academy.courses.revision', $course->public_id), $input)->assertRedirect();
    $copy = $course->latestVersion()->sole()->pretest()->sole()->questions()->sole();
    expect($copy->bank_item_id)->toBe($saved->id)->and($copy->prompt)->toBe($payload['prompt']);
});
