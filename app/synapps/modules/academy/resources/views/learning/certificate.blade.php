<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Sertifikat {{ $certificate->number }}</title>@themeHeaders('frontend') @themeStyles('frontend') @themeScripts('frontend') @livewireStyles</head>
<body class="certificate-page fe-body fs-public">
    <nav class="certificate-actions mx-auto flex max-w-5xl flex-wrap gap-4 px-6 py-6" aria-label="Certificate actions"><a class="underline" href="{{ route('academy.certificates.index') }}">Back to My Certificates</a>@if(!$certificate->revoked_at)<button type="button" data-print-certificate class="btn bg-brand-500 text-white">Print or save PDF</button>@endif<a class="underline" href="{{ route('academy.certificates.verify', $certificate->verification_token) }}">Public verification</a><p class="w-full text-sm">Gunakan menu cetak browser untuk memilih kertas atau menyimpan sebagai PDF.</p></nav>
    <main class="academy-certificate mx-auto max-w-5xl space-y-8 border border-slate-300 bg-white p-8 text-center text-slate-900 sm:p-12">
        <p class="text-xl font-semibold">{{ $certificate->issuer_name }}</p><h1 class="text-3xl font-semibold sm:text-4xl">Sertifikat Kelulusan</h1>
        @if($certificate->revoked_at)<p class="text-2xl font-semibold text-red-700">REVOKED — certificate is invalid</p>@endif
        <div class="space-y-3"><p>Diberikan kepada</p><p class="break-words text-3xl font-semibold">{{ $certificate->student_name }}</p><p>Atas terpenuhinya persyaratan kelulusan kelas</p><h2 class="break-words text-2xl font-semibold">{{ $certificate->course_title }}</h2><p>Versi kelas {{ $certificate->course_version }}</p></div>
        <div class="space-y-2"><p>Terbit {{ $certificate->issued_at->format('d M Y') }}</p><p class="break-words font-medium">{{ $certificate->number }}</p><p class="break-all text-xs">Verifikasi: {{ route('academy.certificates.verify', $certificate->verification_token) }}</p></div>
    </main>
    @livewireScripts
</body></html>
