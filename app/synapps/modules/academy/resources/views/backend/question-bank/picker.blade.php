<section id="question-bank" aria-labelledby="question-bank-heading" class="space-y-4 border-t border-slate-200 pt-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="question-bank-heading" class="text-xl font-semibold">Add from Question Bank</h2>
            <p class="mt-1 text-sm">Each added question can be edited independently in this draft.</p>
        </div>
        <a class="fs-text-link" href="{{ route('backend.academy.question-bank.index') }}">Open Question Bank</a>
    </div>

    <form method="GET" action="{{ route($stage, $assessmentParams) }}#question-bank" class="fs-refine" role="search" aria-label="Find reusable questions">
        <label class="academy-field block flex-1">Search questions
            <input type="search" name="bank_q" maxlength="100" value="{{ $bankFilters['bank_q'] ?? '' }}" class="{{ $input }}">
        </label>
        <label class="academy-field block">Category
            <input name="bank_category" maxlength="80" value="{{ $bankFilters['bank_category'] ?? '' }}" class="{{ $input }}">
        </label>
        <button type="submit" class="fs-button fs-button-outline">Search</button>
        @if (filled($bankFilters['bank_q'] ?? null) || filled($bankFilters['bank_category'] ?? null))
            <a class="fs-text-link self-center" href="{{ route($stage, $assessmentParams) }}#question-bank">Reset</a>
        @endif
    </form>

    <ul class="divide-y divide-slate-200 rounded-lg border border-slate-300">
        @forelse ($bankQuestions as $item)
            <li class="flex flex-wrap items-center justify-between gap-3 p-3">
                <div class="min-w-0 flex-1">
                    <p>{{ $item->prompt }}</p>
                    <p class="mt-1 text-sm">{{ $item->category ?? 'Uncategorized' }} · {{ $item->visibility === 'shared' ? 'Shared' : 'Private' }}</p>
                </div>
                <form method="POST" action="{{ route($stage.'.bank-import', $assessmentParams) }}">
                    @csrf
                    <input type="hidden" name="version_id" value="{{ $version->id }}">
                    <input type="hidden" name="bank_item_id" value="{{ $item->id }}">
                    <button class="fs-button fs-button-outline" type="submit">Add question</button>
                </form>
            </li>
        @empty
            <li class="p-4">No available questions match these filters.</li>
        @endforelse
    </ul>

    @if ($bankQuestions->hasPages()){{ $bankQuestions->fragment('question-bank')->links() }}@endif
</section>
