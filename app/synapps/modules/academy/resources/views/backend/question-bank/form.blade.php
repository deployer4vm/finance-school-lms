@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', ($question ? 'Edit question' : 'New question').' · Finance School')
    @php($input = 'mt-2 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2')

    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div>
                <a class="fs-text-link" href="{{ route('backend.academy.question-bank.index') }}">Back to Question Bank</a>
                <h1>{{ $question ? 'Edit question' : 'New question' }}</h1>
            </div>
        </header>

        <div class="fs-panel max-w-3xl space-y-4 p-5 sm:p-6">
            @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
            @if ($errors->any())
                <div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <form class="space-y-5" method="POST" action="{{ $question ? route('backend.academy.question-bank.update', $question->id) : route('backend.academy.question-bank.store') }}">
                @csrf
                @if ($question)@method('PUT')@endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="academy-field block">Category (optional)
                        <input maxlength="80" name="category" value="{{ old('category', $question?->category) }}" class="{{ $input }}">
                    </label>
                    @if ($isAdministrator)
                        <label class="academy-field block">Visibility
                            <select name="visibility" class="{{ $input }}">
                                <option value="private" @selected(old('visibility', $question?->visibility) !== 'shared')>Private</option>
                                <option value="shared" @selected(old('visibility', $question?->visibility) === 'shared')>Shared</option>
                            </select>
                            <span class="mt-1 block text-sm">Instructors can add shared questions to their assessments.</span>
                        </label>
                    @endif
                </div>

                <label class="academy-field block">Question
                    <textarea name="prompt" rows="3" required maxlength="5000" class="{{ $input }}">{{ old('prompt', $question?->prompt) }}</textarea>
                </label>

                <fieldset class="grid gap-4 sm:grid-cols-2">
                    <legend class="mb-2 font-semibold">Answer options</legend>
                    @for ($index = 0; $index < 4; $index++)
                        <label class="academy-field block">Option {{ $index + 1 }}
                            <input name="choices[]" required maxlength="1000" value="{{ old('choices.'.$index, $question?->choices[$index] ?? '') }}" class="{{ $input }}">
                        </label>
                    @endfor
                </fieldset>

                <label class="academy-field block">Correct answer
                    <select name="correct_index" required class="{{ $input }}">
                        <option value="">Select the correct option</option>
                        @for ($index = 0; $index < 4; $index++)
                            <option value="{{ $index }}" @selected((string) old('correct_index', $question?->correct_index) === (string) $index)>Option {{ $index + 1 }}</option>
                        @endfor
                    </select>
                </label>

                <label class="academy-field block">Explanation (optional)
                    <textarea name="explanation" rows="3" maxlength="2000" class="{{ $input }}">{{ old('explanation', $question?->explanation) }}</textarea>
                </label>

                @if ($question)
                    <input type="hidden" name="archived" value="0">
                    <label class="academy-field flex items-center gap-2">
                        <input type="checkbox" name="archived" value="1" @checked(old('archived', $question->archived))>
                        Archive question
                    </label>
                    <p class="text-sm">Archiving hides this question from future selections. Existing copies remain available in their assessments.</p>
                @endif

                <button class="fs-button fs-button-primary" type="submit">Save question</button>
            </form>
        </div>
    </section>
@endcomponent
