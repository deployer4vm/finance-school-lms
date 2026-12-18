@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Institutions · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading"><div><h1>Institutions</h1><p>Manage pilot institutions, members, and training seats.</p></div></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel space-y-3">
            <h2>Institution Directory</h2>
            <ul class="space-y-2">
                @forelse($institutions as $institution)
                    <li><a class="fs-text-link" href="{{ route('backend.academy.institutions.index', ['edit' => $institution->slug]) }}">{{ $institution->name }}</a> · {{ $institution->members_count }} {{ Str::plural('member', $institution->members_count) }}</li>
                @empty
                    <li>No institutions yet.</li>
                @endforelse
            </ul>
            {{ $institutions->links() }}
        </div>
        @if($canEdit)
            <details class="fs-panel fs-editor-panel space-y-3" @if(!$selected || $errors->has('manager_email')) open @endif>
                <summary>New institution</summary>
                <form action="{{ route('backend.academy.institutions.store') }}" method="POST" class="grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label>Institution name<input required maxlength="160" class="mt-1 w-full rounded border px-2 py-1" name="name" value="{{ old('name') }}"></label>
                    <label>Slug<input required maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" class="mt-1 w-full rounded border px-2 py-1" name="slug" value="{{ old('slug') }}"></label>
                    <label>Manager email<input required maxlength="255" type="email" class="mt-1 w-full rounded border px-2 py-1" name="manager_email" value="{{ old('manager_email') }}"></label>
                    <button class="fs-button fs-button-primary self-end" type="submit">Create institution</button>
                </form>
            </details>
        @endif
        @if($selected)
            <section class="fs-panel fs-editor-panel space-y-4">
                <h2>{{ $selected->name }}</h2>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3>Members</h3>
                    @if($canEdit)
                        <a class="fs-button fs-button-outline" href="{{ route('backend.academy.institutions.roster', $selected->slug) }}">Import roster</a>
                    @endif
                </div>
                <ul class="space-y-2">
                    @foreach($selected->members as $member)
                        <li>{{ $member->name }} · {{ $member->pivot->role === 'manager' ? 'Institution Manager' : 'Learner' }} @if($member->pivot->cohort) · {{ $member->pivot->cohort }} @endif</li>
                    @endforeach
                </ul>
                @if($canEdit)
                    <form method="POST" action="{{ route('backend.academy.institutions.members', $selected->slug) }}" class="grid gap-3 sm:grid-cols-3">
                        @csrf
                        <label>Existing account email<input required type="email" maxlength="255" class="mt-1 w-full rounded border px-2 py-1" name="email"></label>
                        <label>Cohort<input maxlength="120" class="mt-1 w-full rounded border px-2 py-1" name="cohort"></label>
                        <button type="submit" class="fs-button fs-button-outline self-end">Save member</button>
                    </form>
                @endif
            </section>
            <section class="fs-panel fs-editor-panel space-y-4">
                <h3>Course Packages</h3>
                @if($canEdit)
                    <form method="POST" action="{{ route('backend.academy.institutions.packages', $selected->slug) }}" class="grid gap-3 md:grid-cols-4">
                        @csrf
                        <label>Course<select required name="course_id" class="mt-1 w-full rounded border px-2 py-1">
                            <option value="">Select course</option>
                            @foreach($courses as $course)<option value="{{ $course->id }}">{{ $course->publishedVersion->title }}</option>@endforeach
                        </select></label>
                        <label>Seat capacity<input type="number" required min="1" max="10000" class="mt-1 w-full rounded border px-2 py-1" name="capacity"></label>
                        <label>Due date<input type="date" class="mt-1 w-full rounded border px-2 py-1" name="due_date"></label>
                        <button type="submit" class="fs-button fs-button-primary self-end">Save package</button>
                    </form>
                @endif
                @forelse($selected->packages as $package)
                    <details class="fs-panel fs-editor-panel space-y-3">
                        <summary>{{ $package->course->publishedVersion?->title ?? $package->course->slug }} · {{ $package->seats->count() }} / {{ $package->capacity }} seats</summary>
                        @if($package->due_date)<p>Due {{ $package->due_date->format('d M Y') }}</p>@endif
                        @if($canEdit)
                            <form method="POST" action="{{ route('backend.academy.institutions.seats', $selected->slug) }}" class="flex flex-wrap items-end gap-3">
                                @csrf
                                <input type="hidden" name="package_id" value="{{ $package->id }}">
                                <label>Member<select required name="user_id" class="mt-1 block rounded border px-2 py-1">
                                    @foreach($selected->members as $member)<option value="{{ $member->id }}">{{ $member->name }}{{ $package->seats->contains('user_id', $member->id) ? ' · Allocated' : '' }}</option>@endforeach
                                </select></label>
                                <button type="submit" name="action" value="allocate" class="fs-button fs-button-primary">Allocate seat</button>
                                <button type="submit" name="action" value="revoke" class="fs-button fs-button-outline">Revoke seat</button>
                            </form>
                        @endif
                    </details>
                @empty
                    <p>No course packages yet.</p>
                @endforelse
            </section>
        @endif
    </section>
@endcomponent
