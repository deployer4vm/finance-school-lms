@component(theme_service()->resolveThemeLayout('frontend'))
<section class="fs-page fs-learner-sheet"><header class="fs-page-heading space-y-3"><a class="fs-text-link" href="{{ route('academy.learning.index') }}">Back to My Learning</a><h1>My Certificates</h1></header>
@forelse($certificates as $certificate)<article class="fs-panel"><h2>{{ $certificate->course_title }}</h2><p>{{ $certificate->number }} · Version {{ $certificate->course_version }} · {{ $certificate->revoked_at ? 'Revoked' : 'Issued' }}</p><a class="fs-text-link" href="{{ route('academy.certificates.show', $certificate->public_id) }}">View certificate</a></article>@empty<div class="fs-empty"><h2>No certificates yet</h2><p>Selesaikan syarat kelulusan kelas untuk mendapatkan sertifikat.</p></div>@endforelse
{{ $certificates->links() }}</section>
@endcomponent
