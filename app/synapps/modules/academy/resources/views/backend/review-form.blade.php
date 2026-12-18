<form method="POST" action="{{ route('backend.academy.courses.transition', $course->public_id) }}" class="fs-review-form">
    @csrf
    <input name="version_id" type="hidden" value="{{ $version->id }}">
    @if ($fromQueue ?? false)<input name="return_to_queue" type="hidden" value="1">@endif
    <label for="review-note">Reviewer note</label>
    <textarea id="review-note" name="note" maxlength="5000" rows="4" aria-describedby="review-note-help">{{ old('note') }}</textarea>
    <p id="review-note-help">Isi catatan saat memilih Request changes.</p>
    <div class="fs-actions">
        <button name="action" value="request_changes" class="fs-button fs-button-outline">Request changes</button>
        <button name="action" value="approve" class="fs-button fs-button-primary"><i class="ph ph-check" aria-hidden="true"></i> Approve</button>
    </div>
</form>
