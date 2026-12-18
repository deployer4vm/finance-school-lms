@php
    $transition = route('backend.academy.paths.transition', $path->public_id);
    $inReview = $version->editorialStatus() === 'in_review';
    $isArchived = $path->status === 'archived';
    $canTakeAction = $isArchived ? $canPublish : (
        ($canPublish && $version->canPublish()) || ($canEdit && ($inReview || $version->isEditable() || $version->published_at))
    );
@endphp

<section class="fs-panel fs-editor-panel fs-path-form" aria-labelledby="path-publishing-title">
    <h2 id="path-publishing-title">Review and Publishing</h2>

    @if ($path->status === 'archived')
        <p>This path is hidden from the catalog.</p>
    @elseif ($inReview)
        <p>Submitted for review {{ $version->submitted_at?->diffForHumans() }}. This version is locked while it is in review.</p>
    @elseif ($version->editorialStatus() === 'approved')
        <p>This version is approved and ready for an administrator to publish.</p>
    @elseif ($version->isEditable() && $version->requires_review)
        <p>Include at least one required course and save your changes before submitting for review.</p>
    @elseif ($version->published_at)
        <p>Learners who have started the path stay on their enrolled version when a revision is published.</p>
    @endif

    @if ($version->review_note)
        <div class="space-y-1">
            <h3 class="font-semibold">Review feedback</h3>
            <p class="whitespace-pre-wrap break-words">{{ $version->review_note }}</p>
        </div>
    @endif

    @if ($path->status !== 'archived' && $inReview && $canReview)
        <form class="fs-actions" method="POST" action="{{ $transition }}">
            @csrf
            <input type="hidden" name="version_id" value="{{ $version->id }}">
            <input type="hidden" name="review_round" value="{{ $version->review_round }}">
            <button type="submit" name="action" value="approve" class="fs-button fs-button-primary">Approve version</button>
        </form>
        <details @if ($errors->has('review_note')) open @endif>
            <summary>Request changes</summary>
            <form class="fs-path-form" method="POST" action="{{ $transition }}">
                @csrf
                <input type="hidden" name="version_id" value="{{ $version->id }}">
                <input type="hidden" name="review_round" value="{{ $version->review_round }}">
                <fieldset>
                    <label for="path-review-note">Review feedback</label>
                    <textarea id="path-review-note" name="review_note" rows="3" maxlength="2000" required>{{ old('review_note') }}</textarea>
                </fieldset>
                <button type="submit" name="action" value="request_changes" class="fs-button fs-button-outline">Send feedback</button>
            </form>
        </details>
    @elseif ($canTakeAction)
        <form class="fs-actions" method="POST" action="{{ $transition }}">
            @csrf
            <input type="hidden" name="version_id" value="{{ $version->id }}">
            @if ($path->status === 'archived')
                <button type="submit" name="action" value="restore" class="fs-button fs-button-primary">Restore to catalog</button>
            @elseif ($canPublish && $version->canPublish())
                <button type="submit" name="action" value="publish" class="fs-button fs-button-primary">Publish path</button>
            @elseif ($canEdit && $inReview)
                <button type="submit" name="action" value="withdraw" class="fs-button fs-button-outline">Withdraw submission</button>
            @elseif ($canEdit && $version->isEditable())
                <button type="submit" name="action" value="submit" class="fs-button fs-button-primary">Submit for review</button>
            @elseif ($canEdit && $version->published_at)
                <button type="submit" name="action" value="revise" class="fs-button fs-button-outline">Create revision</button>
            @endif
        </form>
    @endif

    @if ($path->status === 'published' && $canPublish)
        <details>
            <summary>Archive path</summary>
            <p>This hides the path from the catalog. Learners can still view their recorded progress.</p>
            <form method="POST" action="{{ $transition }}">
                @csrf
                <input type="hidden" name="version_id" value="{{ $version->id }}">
                <button type="submit" name="action" value="archive" class="fs-button fs-button-outline">Confirm archive</button>
            </form>
        </details>
    @endif
</section>
