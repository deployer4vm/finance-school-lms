@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Resources · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading"><div><h1>Resources</h1><p>Manage guides, e-books, live sessions, and campaigns.</p></div></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel space-y-3">
            <h2>Resource Catalog</h2>
            <ul class="space-y-2">
                @forelse($resources as $item)
                    <li class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span><a class="fs-text-link" href="{{ route('backend.academy.resources.index', ['edit' => $item->slug]) }}#resource-editor">{{ $item->title }}</a> · {{ \SynApps\Modules\Academy\Models\AcademyResource::KINDS[$item->kind] }} · {{ Str::headline($item->status) }}</span>
                        @if ($item->kind === 'live')
                            <a class="fs-text-link" href="{{ route('backend.academy.resources.roster', $item->slug) }}">Roster</a>
                        @endif
                    </li>
                @empty
                    <li>No resources yet.</li>
                @endforelse
            </ul>
            {{ $resources->links() }}
        </div>
        @if($canEdit || $resource)
            <div class="fs-panel fs-editor-panel space-y-4" id="resource-editor">
                <header class="fs-admin-heading">
                    <h2>{{ $resource ? 'Edit resource' : 'New resource' }}</h2>
                    @if($resource && $canEdit)<a class="fs-text-link" href="{{ route('backend.academy.resources.index') }}#resource-editor">New resource</a>@endif
                </header>
                <form action="{{ $resource ? route('backend.academy.resources.update', $resource->slug) : route('backend.academy.resources.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if($resource) @method('PUT') @endif
                    <fieldset @disabled(!$canEdit) class="fs-form-stack">
                        <div class="fs-form-columns fs-form-pair">
                            <label>Title<input class="mt-1 w-full rounded border px-2 py-1" required maxlength="160" name="title" value="{{ old('title', $resource?->title) }}"></label>
                            <label>Slug<input class="mt-1 w-full rounded border px-2 py-1" required maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" name="slug" @readonly($resource) value="{{ old('slug', $resource?->slug) }}"></label>
                            <label>Type<select class="mt-1 w-full rounded border px-2 py-1" name="kind">
                                @foreach(\SynApps\Modules\Academy\Models\AcademyResource::KINDS as $key => $label)
                                    <option value="{{ $key }}" @selected(old('kind', $resource?->kind) === $key)>{{ $label }}</option>
                                @endforeach
                            </select></label>
                            <label>Status<select name="status" class="mt-1 w-full rounded border px-2 py-1">
                                @foreach(\SynApps\Modules\Academy\Models\AcademyResource::STATUSES as $status)
                                    <option value="{{ $status }}" @selected(old('status', $resource?->status) === $status)>{{ Str::headline($status) }}</option>
                                @endforeach
                            </select></label>
                        </div>
                        <label class="block">Summary<textarea class="mt-1 w-full rounded border px-2 py-1" rows="2" name="summary" maxlength="1000">{{ old('summary', $resource?->summary) }}</textarea></label>
                        @include('academy::backend.rich-text', ['id' => 'resource-content', 'name' => 'content', 'label' => 'Content', 'value' => old('content', $resource?->content), 'html' => old('content_html', $resource?->content_html), 'limit' => 20000, 'rows' => 6])
                        <label class="block">Access<select class="mt-1 w-full rounded border px-2 py-1" name="access_course_id">
                            <option value="">No course required</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}" @selected((string) old('access_course_id', $resource?->access_course_id) === (string) $course->id)>{{ $course->publishedVersion->title }}</option>
                            @endforeach
                            @if($resource?->access_course_id && !$courses->contains('id', $resource->access_course_id))
                                <option selected value="{{ $resource->access_course_id }}">Previous course · Unavailable</option>
                            @endif
                        </select></label>
                        <label class="block">PDF attachment (up to 20 MB)<input class="mt-1 block max-w-full" type="file" name="attachment" accept="application/pdf"></label>
                        @if($resource?->attachment_path)<p>PDF attached. Upload a file to replace it.</p>@endif
                        <fieldset class="fs-form-section space-y-3">
                            <legend>E-book Settings</legend>
                            <div class="fs-form-columns fs-form-pair">
                                <label>Page count<input class="mt-1 w-full rounded border px-2 py-1" name="ebook_page_count" type="number" min="1"
                                        max="{{ \SynApps\Modules\Academy\Models\AcademyResource::MAX_EBOOK_PAGES }}" value="{{ old('ebook_page_count', $resource?->ebook_page_count) }}"></label>
                                <label>Download link<select class="mt-1 w-full rounded border px-2 py-1" name="download_enabled">
                                    <option value="1" @selected((string) old('download_enabled', $resource?->download_enabled ?? true) === '1')>Show download link</option>
                                    <option value="0" @selected((string) old('download_enabled', $resource?->download_enabled ?? true) !== '1')>Hide download link</option>
                                </select></label>
                            </div>
                            <label class="block">Preview PDF (up to 10 MB)
                                <input class="mt-1 block max-w-full" type="file" name="ebook_preview" accept="application/pdf">
                            </label>
                            <p class="text-sm">Upload the excerpt readers can open before purchase. Replacing the full PDF clears its preview unless you upload a new excerpt.</p>
                            @if ($resource?->ebook_preview_path)
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="remove_ebook_preview" value="1" @checked(old('remove_ebook_preview'))>
                                    Remove current preview
                                </label>
                            @endif
                            @if ($canEditPrice)
                                <div class="fs-form-columns fs-form-pair">
                                    <label>Price (IDR)<input class="mt-1 w-full rounded border px-2 py-1" name="ebook_price" type="number" min="1" max="1000000000"
                                            value="{{ old('ebook_price', $resource?->ebook_price_minor === null ? null : intdiv($resource->ebook_price_minor, 100)) }}" aria-describedby="ebook-price-hint"></label>
                                    <label>E-book sales<select class="mt-1 w-full rounded border px-2 py-1" name="ebook_sales_open">
                                        <option value="1" @selected((string) old('ebook_sales_open', $resource?->ebook_sales_open ?? true) === '1')>Open</option>
                                        <option value="0" @selected((string) old('ebook_sales_open', $resource?->ebook_sales_open ?? true) !== '1')>Paused</option>
                                    </select></label>
                                </div>
                                <p id="ebook-price-hint" class="text-sm">Set a price for a standalone purchase. Leave this field empty to use the Access setting.</p>
                            @endif
                        </fieldset>
                        <fieldset class="fs-form-section space-y-3">
                            <legend>Live Session Settings</legend>
                            <label class="block">Room access<select class="mt-1 w-full rounded border px-2 py-1" name="host_required">
                                <option value="0" @selected((int) old('host_required', $resource?->host_required ?? false) === 0)>Open at scheduled time</option>
                                <option value="1" @selected((int) old('host_required', $resource?->host_required ?? false) === 1)>Host opens the room</option>
                            </select></label>
                            <label class="block">Join URL<input class="mt-1 w-full rounded border px-2 py-1" type="url" name="join_url" maxlength="2048" value="{{ old('join_url', $resource?->join_url) }}"></label>
                            <div class="fs-form-columns fs-form-pair">
                                <label>Starts at<input class="mt-1 w-full rounded border px-2 py-1" type="datetime-local" name="starts_at" value="{{ old('starts_at', $resource?->starts_at?->format('Y-m-d\TH:i')) }}"></label>
                                <label>Ends at<input class="mt-1 w-full rounded border px-2 py-1" type="datetime-local" name="ends_at" value="{{ old('ends_at', $resource?->ends_at?->format('Y-m-d\TH:i')) }}"></label>
                            </div>
                            <p class="text-sm">Time zone · {{ config('app.timezone') }}</p>
                        </fieldset>
                        @if($canEdit)<div class="fs-form-actions"><button class="fs-button fs-button-primary" type="submit">Save resource</button></div>@endif
                    </fieldset>
                </form>
            </div>
        @endif
    </section>
@endcomponent
