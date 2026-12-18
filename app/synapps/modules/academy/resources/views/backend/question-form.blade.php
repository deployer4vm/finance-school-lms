@php
    $questionForm = 'question-'.($question?->id ?? 'new');
    $questionValue = fn ($key, $fallback = null) => old('_form') === $questionForm ? old($key, $fallback) : $fallback;
@endphp
<form method="POST" action="{{ $question ? route($questionsRoute.'.update', [...$assessmentParams, $question->id]) : route($questionsRoute.'.store', $assessmentParams) }}">@csrf<input name="_form" type="hidden" value="{{ $questionForm }}"> @if($question) @method('PUT') @endif<input type="hidden" name="version_id" value="{{ $version->id }}"><fieldset @disabled(!$editable) class="space-y-4">
    <label class="academy-field block">Question<textarea name="prompt" rows="3" maxlength="5000" required class="{{ $input }}">{{ $questionValue('prompt', $question?->prompt) }}</textarea></label>
    @foreach(range(0,3) as $choiceIndex)<label class="academy-field block">Option {{ $choiceIndex + 1 }}<input name="choices[]" required maxlength="1000" value="{{ $questionValue('choices', $question?->choices ?? [])[$choiceIndex] ?? '' }}" class="{{ $input }}"></label>@endforeach
    <div class="grid gap-4 sm:grid-cols-3"><label class="academy-field block">Correct answer<select name="correct_index" required class="{{ $input }}"><option value="">Select the correct answer</option>@foreach(range(0,3) as $choiceIndex)<option value="{{ $choiceIndex }}" @selected($questionValue('correct_index', $question?->correct_index) !== null && (int)$questionValue('correct_index', $question?->correct_index) === $choiceIndex)>Option {{ $choiceIndex + 1 }}</option>@endforeach</select></label><label class="academy-field block">Order<input name="position" type="number" required min="0" max="10000" value="{{ $questionValue('position', $question?->position ?? $assessment->questions->count()) }}" class="{{ $input }}"></label>
        <label class="academy-field block">Points
            <input name="points" type="number" min="1" max="1000" required value="{{ $questionValue('points', $question?->points ?? 1) }}" class="{{ $input }}">
        </label>
    </div>
    @if($module)
        <label class="academy-field block">Answer explanation<textarea name="explanation" rows="3" maxlength="2000" class="{{ $input }}">{{ $questionValue('explanation', $question?->explanation) }}</textarea></label>
    @endif
    @if($editable)<button class="btn bg-brand-500 text-white">{{ $question ? 'Save question' : 'Add question' }}</button>@endif
</fieldset></form>
