@if ($submission->score !== null)
    <p class="font-semibold">Score {{ $submission->score }} / 100</p>
@endif

@if ($submission->grading_details)
    <dl class="space-y-1 text-sm">
        @foreach ($submission->grading_details as $criterion)
            <div class="flex flex-wrap justify-between gap-x-3">
                <dt>{{ $criterion['label'] }}</dt>
                <dd>{{ $criterion['earned_points'] }} / {{ $criterion['max_points'] }} points</dd>
            </div>
        @endforeach
    </dl>
@endif
