@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Learning Path Editor · Finance School')
    <section class="fs-workspace academy-editor">
        <a class="fs-text-link" href="{{ route('backend.academy.paths.index') }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back to learning paths</a>
        <header class="fs-admin-heading">
            <div>
                <h1>{{ $version?->title ?? 'New learning path' }}</h1>
                @if ($version)<p>Version {{ $version->version }} @if ($path->publishedVersion && $path->publishedVersion->id !== $version->id) · Published version {{ $path->publishedVersion->version }} @endif</p>@endif
            </div>
            @if ($version)
                <div class="fs-actions">
                    @include('academy::backend.status', ['status' => $path->status === 'archived' ? 'archived' : $version->editorialStatus()])
                    @if ($path->status === 'published' && $path->publishedVersion)
                        <a class="fs-button fs-button-outline" href="{{ route('academy.paths.show', $path->slug) }}">View public path <i class="ph ph-arrow-up-right" aria-hidden="true"></i></a>
                    @endif
                </div>
            @endif
        </header>

        @if (session('status'))<p role="status" class="rounded-lg bg-green-50 p-4 text-green-800">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
                <p>Periksa isian berikut.</p>
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="fs-editor-grid fs-path-editor-grid">
            <form class="fs-panel fs-editor-panel fs-path-form" method="POST" action="{{ $path ? route('backend.academy.paths.update', $path->public_id) : route('backend.academy.paths.store') }}">
                @csrf
                @if ($path)
                    @method('PUT')
                    <input type="hidden" name="version_id" value="{{ $version->id }}">
                @endif
                <h2>Path Details</h2>
                <fieldset @disabled(!$editable)>
                    <label for="path-title">Title</label>
                    <input id="path-title" name="title" required maxlength="255" value="{{ old('title', $version?->title) }}">
                    @if (!$path)
                        <label for="path-slug">Slug</label>
                        <input id="path-slug" name="slug" required maxlength="160" value="{{ old('slug') }}" pattern="[a-z0-9]+(-[a-z0-9]+)*" aria-describedby="path-slug-help">
                        <p id="path-slug-help">Gunakan huruf kecil, angka, dan tanda hubung pada alamat publik jalur.</p>
                    @endif
                    @include('academy::backend.rich-text', ['id' => 'path-overview', 'name' => 'overview', 'label' => 'Overview', 'value' => old('overview', $version?->overview), 'html' => old('overview_html', $version?->overview_html), 'limit' => 10000, 'rows' => 4])
                    @include('academy::backend.catalog-fields', ['version' => $version])
                    <input type="hidden" name="ordered_progress" value="0">
                    <label class="fs-path-check"><input type="checkbox" name="ordered_progress" value="1" @checked(old('ordered_progress', $version?->ordered_progress))> Require earlier courses in the path player</label>
                </fieldset>

                @if ($path)
                    <section class="fs-path-editor-section" aria-labelledby="path-curriculum-heading">
                        <h2 id="path-curriculum-heading">Course sequence</h2>
                        @if ($editable)<p>Atur urutan dan pilih kelas wajib. Pilih Remove untuk menghapus kelas dari draft saat menyimpan.</p>@endif
                        <ol class="fs-path-edit-steps">
                            @forelse ($version->courses as $course)
                                <li>
                                    <div><strong>{{ $course->title }}</strong><small>Version {{ $course->version }}</small></div>
                                    @if ($editable)
                                        <input type="hidden" name="courses[{{ $loop->index }}][version_id]" value="{{ $course->id }}">
                                        <label for="position-{{ $course->id }}">Order
                                            <input id="position-{{ $course->id }}" name="courses[{{ $loop->index }}][position]" type="number" min="0" max="10000" required value="{{ old('courses.'.$loop->index.'.position', $course->pivot->position) }}">
                                        </label>
                                        <input type="hidden" name="courses[{{ $loop->index }}][mandatory]" value="0">
                                        <label class="fs-path-check"><input type="checkbox" name="courses[{{ $loop->index }}][mandatory]" value="1" @checked(old('courses.'.$loop->index.'.mandatory', $course->pivot->mandatory))> Required</label>
                                        <label class="fs-path-check"><input type="checkbox" name="courses[{{ $loop->index }}][remove]" value="1" @checked(old('courses.'.$loop->index.'.remove'))> Remove</label>
                                    @else
                                        <span>{{ $course->pivot->mandatory ? 'Required' : 'Optional' }}</span>
                                    @endif
                                </li>
                            @empty
                                <li>No courses have been added to this path.</li>
                            @endforelse
                        </ol>
                        @if ($editable && $options->isNotEmpty())
                            <div class="fs-path-add-course">
                                <label for="new-course">Add course</label>
                                <select id="new-course" name="new_course">
                                    <option value="">Select a course</option>
                                    @foreach ($options as $course)
                                        <option value="{{ $course->publishedVersion->id }}" @selected((int) old('new_course') === $course->publishedVersion->id)>{{ $course->publishedVersion->title }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="new_course_mandatory" value="0">
                                <label class="fs-path-check"><input type="checkbox" name="new_course_mandatory" value="1" @checked(old('new_course_mandatory', true))> Required</label>
                            </div>
                        @elseif ($editable && $version->courses->isEmpty())
                            <p>Publish a course you manage before adding it to this path.</p>
                        @endif
                    </section>
                @endif
                @if ($editable)<button class="fs-button fs-button-primary" type="submit">{{ $path ? 'Save draft' : 'Create draft' }}</button>@endif
            </form>

            @if ($path)
                <div class="fs-editor-side">
                    @include('academy::backend.path-publishing')
                    @if ($path->publishedVersion && $canManageAccess)
                        <section class="fs-panel fs-editor-panel fs-path-form" aria-labelledby="path-access-title">
                            <h2 id="path-access-title">Learner Access</h2>
                            <p>Akses jalur mencakup semua kelas dalam versi peserta. Akses dari sumber lain dikelola terpisah.</p>
                            @if ($path->status === 'published')
                                <form class="fs-path-form" method="POST" action="{{ route('backend.academy.paths.access', $path->public_id) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="grant">
                                    <fieldset>
                                        <label for="grant-email">Learner email</label>
                                        <input id="grant-email" name="email" type="email" required maxlength="255" value="{{ old('action') === 'grant' ? old('email') : '' }}">
                                        <label for="path-through">Access through</label>
                                        <input id="path-through" name="through" type="date" value="{{ old('through') }}" aria-describedby="path-through-help">
                                        <p id="path-through-help">Opsional. Akses berlaku sampai akhir tanggal yang dipilih, waktu Jakarta.</p>
                                    </fieldset>
                                    <button type="submit" class="fs-button fs-button-primary">Grant access</button>
                                </form>
                            @endif
                            <details @if (old('action') === 'revoke') open @endif>
                                <summary>Revoke access</summary>
                                <form class="fs-path-form" method="POST" action="{{ route('backend.academy.paths.access', $path->public_id) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="revoke">
                                    <fieldset>
                                        <label for="revoke-email">Learner email</label>
                                        <input id="revoke-email" name="email" type="email" required maxlength="255" value="{{ old('action') === 'revoke' ? old('email') : '' }}">
                                    </fieldset>
                                    <button type="submit" class="fs-button fs-button-outline">Confirm revoke</button>
                                </form>
                            </details>
                        </section>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endcomponent
