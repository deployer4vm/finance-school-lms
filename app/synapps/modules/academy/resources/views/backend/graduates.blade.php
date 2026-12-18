@component(theme_service()->resolveThemeLayout('app'))
<div class="academy-editor fs-workspace">
<a class="fs-text-link" href="{{ route('backend.academy.courses.curriculum', $course->public_id) }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back to curriculum</a>
<header class="fs-admin-heading"><div><h1>Completion and certificates</h1><p>Sertifikat memerlukan semua materi wajib selesai dan, bila tersedia, evaluasi lulus. Kebijakan manual memerlukan reviewer independen yang ditugaskan.</p></div></header>
@include('theme::partials.form-feedback')
@forelse($enrollments as $enrollment)
@php($certificate = $certificates->get($enrollment->id))
<article class="fs-panel fs-editor-panel space-y-3"><h2>{{ $enrollment->user->name }}</h2><p>{{ $enrollment->version->title }} · Version {{ $enrollment->version->version }} · {{ $eligibility[$enrollment->id] ? 'Requirements met' : 'Requirements incomplete' }}</p>
@if($certificate)<p>{{ $certificate->number }} · {{ $certificate->revoked_at ? 'Revoked' : 'Issued' }}</p><a class="underline" href="{{ route('academy.certificates.verify', $certificate->verification_token) }}">Public verification</a>
@if(!$certificate->revoked_at && \SynApps\Modules\Academy\Services\CourseEditorialAccess::isAdministrator($actor) && $actor->can('academy.certificates.update'))<details><summary class="cursor-pointer text-red-700">Revoke certificate</summary><form method="POST" action="{{ route('backend.academy.courses.certificates.revoke', [$course->public_id, $enrollment->id]) }}" class="mt-3 space-y-3">@csrf<label class="academy-field block">Reason (required)<textarea name="reason" required maxlength="2000" class="mt-2 w-full rounded-lg border border-slate-300 bg-transparent p-3"></textarea></label><button class="btn border border-red-700 text-red-700">Confirm revocation</button></form></details>@endif
@elseif($eligibility[$enrollment->id] && ($enrollment->version->completion_rules['certificate_policy'] ?? '') === 'manual_review' && $actor->can('academy.certificates.create'))<form method="POST" action="{{ route('backend.academy.courses.certificates.issue', [$course->public_id, $enrollment->id]) }}">@csrf<button class="btn bg-brand-500 text-white">Approve completion and issue certificate</button></form>
@else<p>Sertifikat mengikuti kebijakan kelas dan pemeriksaan kelulusan.</p>@endif
</article>
@empty<p class="fs-panel fs-editor-panel">Belum ada peserta yang terdaftar.</p>@endforelse
{{ $enrollments->links() }}</div>
@endcomponent
