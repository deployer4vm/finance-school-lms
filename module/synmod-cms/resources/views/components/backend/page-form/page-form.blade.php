<div class="fs-cms-page-editor" x-data="cmsPageSlugForm()">
    <header class="fs-cms-pages-heading">
        <h1>{{ $this->title() }}</h1>
    </header>

    <x-cms::form-layout
        :back="backend_route('cms.page.index')"
        can="cms.page.create|cms.page.update"
    >
        {{-- Main Content --}}
        <x-synapse-panel title="Page content">
            <div class="syn-panel-body space-y-4 p-5 sm:p-6">
                <x-cms::locale-tabs :values="$form->translations" />
                <div x-show="isPrimary()">
                    <label
                        class="form-label required"
                        for="title"
                    >Title</label>
                    <input
                        class="form-input @error('form.title') has-error @enderror"
                        id="title"
                        type="text"
                        aria-required="true"
                        @error('form.title') aria-invalid="true" aria-describedby="page-title-error" @enderror
                        wire:model.blur="form.title"
                        @blur="handleTitleBlur($event.target.value)"
                    />
                    @error('form.title')
                        <p class="form-error" id="page-title-error">{{ $message }}</p>
                    @enderror
                </div>
                <x-cms::translation-input
                    field="title"
                    label="Title"
                    :placeholder="$form->title"
                />

                <div>
                    <label
                        class="form-label required"
                        for="slug"
                    >Slug</label>
                    <div class="input-group">
                        <input
                            class="form-input @error('form.slug') has-error @enderror grow"
                            id="slug"
                            type="text"
                            aria-required="true"
                            aria-describedby="page-slug-hint @error('form.slug') page-slug-error @enderror"
                            @error('form.slug') aria-invalid="true" @enderror
                            wire:model.live="form.slug"
                        />
                        <button
                            class="input-group-item right btn"
                            type="button"
                            title="Fill from title"
                            aria-label="Fill from title"
                            @click="fillSlugFromTitle()"
                        >
                            <span class="ph ph-magic-wand"></span>
                        </button>
                    </div>
                    @error('form.slug')
                        <p class="form-error" id="page-slug-error">{{ $message }}</p>
                    @enderror
                    <p class="form-help" id="page-slug-hint">{{ __('cms::labels.slug_hint') }}</p>
                </div>

                @if (! $parentLocked || $form->parent_id !== null)
                    <div>
                        <label class="form-label" for="parent_id">Parent page</label>
                        <x-synapse-adv-select
                            wire-model="form.parent_id"
                            :live="true"
                            :options="$this->parentOptions"
                            :disabled="$parentLocked"
                        />
                        @if ($parentLocked)
                            <p class="form-help">{{ __('cms::labels.parent_locked') }}</p>
                        @endif
                    </div>
                @endif

                <div x-show="isPrimary()">
                    <label
                        class="form-label"
                        for="excerpt"
                    >Excerpt</label>
                    <textarea
                        class="form-input"
                        id="excerpt"
                        rows="3"
                        wire:model="form.excerpt"
                    ></textarea>
                </div>
                <x-cms::translation-input
                    field="excerpt"
                    type="textarea"
                    label="Excerpt"
                    :placeholder="Str::limit($form->excerpt, 120)"
                />

                <div x-show="isPrimary()">
                    <label
                        class="form-label"
                        for="body"
                    >Content</label>
                    <x-cms::rte
                        name="form.body"
                        :value="$form->body"
                        height="280"
                    />
                    @error('form.body')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
                <x-cms::translation-input
                    field="body"
                    type="rte"
                    label="Content"
                    :height="280"
                    :values="$form->translations"
                />
            </div>
        </x-synapse-panel>

        {{-- SEO --}}
        <x-synapse-panel
            :title="__('cms::labels.seo')"
            collapsible
            collapsed
        >
            <div class="syn-panel-body space-y-4 p-5 sm:p-6">
                <x-cms::locale-tabs :values="$form->translations" />
                <div x-show="isPrimary()">
                    <label
                        class="form-label"
                        for="meta_title"
                    >Meta title</label>
                    <input
                        class="form-input @error('form.meta_title') has-error @enderror"
                        id="meta_title"
                        type="text"
                        wire:model="form.meta_title"
                    />
                    @error('form.meta_title')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
                <x-cms::translation-input
                    field="meta_title"
                    label="Meta title"
                    :placeholder="$form->meta_title"
                />
                <div x-show="isPrimary()">
                    <label
                        class="form-label"
                        for="meta_description"
                    >Meta description</label>
                    <textarea
                        class="form-input @error('form.meta_description') has-error @enderror"
                        id="meta_description"
                        rows="3"
                        wire:model="form.meta_description"
                    ></textarea>
                    @error('form.meta_description')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
                <x-cms::translation-input
                    field="meta_description"
                    type="textarea"
                    label="Meta description"
                    :placeholder="Str::limit($form->meta_description, 120)"
                />
                <div>
                    <label class="form-label">OG image</label>
                    <livewire:fm::file-picker
                        wire:model="form.og_image"
                        accept="image/*"
                        pickerKey="page-og"
                        wire:key="page-fm-og"
                    />
                    @error('form.og_image')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-synapse-panel>

        <x-slot:sidebar>
            {{-- Publishing --}}
            <x-synapse-panel title="Publishing">
                <div class="syn-panel-body grid gap-4 p-5 @md:grid-cols-2 sm:p-6">
                    <div>
                        <label
                            class="form-label required"
                            for="status"
                        >Status</label>
                        <x-synapse-adv-select
                            wire-model="form.status"
                            :live="true"
                            :options="[
                                ['value' => 'draft', 'label' => 'Draft'],
                                ['value' => 'published', 'label' => 'Published'],
                                ['value' => 'scheduled', 'label' => 'Scheduled'],
                            ]"
                        />
                    </div>
                    @if ($form->status === 'scheduled')
                        <div>
                            <label
                                class="form-label"
                                for="published_at"
                            >Publish date</label>
                            <x-synapse-datepicker
                                id="published_at"
                                wire:model="form.published_at"
                                :flatpickr="json_encode(['enableTime' => true, 'time_24hr' => true, 'dateFormat' => 'Y-m-d H:i'])"
                            />
                        </div>
                    @endif
                    <div>
                        <label
                            class="form-label"
                            for="sort_order"
                        >Sort order</label>
                        <input
                            class="form-input"
                            id="sort_order"
                            type="number"
                            min="0"
                            wire:model="form.sort_order"
                        />
                    </div>
                    <div>
                        <label class="form-label">Cover image</label>
                        <livewire:fm::file-picker
                            wire:model="form.cover_image"
                            accept="image/*"
                            pickerKey="page-cover"
                            wire:key="page-fm-cover"
                        />
                    </div>
                </div>
            </x-synapse-panel>

            {{-- Access --}}
            @include('cms::components.backend.partials._access-panel', [
                'withInherit' => $this->form->parent_id !== null,
                'withManagers' => true,
                'inheritedValue' => $this->inheritedVisibility,
            ])

            {{-- Page Settings --}}
            <x-synapse-panel title="Page settings">
                <div class="syn-panel-body space-y-3 p-5 sm:p-6">
                    <div class="flex items-center gap-3">
                        <x-synapse-toggler
                            id="show_title"
                            wire:model="form.show_title"
                            :inline="true"
                            :checked="$form->show_title"
                            activeColor="green"
                        />
                        <span class="text-sm">Show page title</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <x-synapse-toggler
                            id="show_breadcrumb"
                            wire:model="form.show_breadcrumb"
                            :inline="true"
                            :checked="$form->show_breadcrumb"
                            activeColor="green"
                        />
                        <span class="text-sm">Show breadcrumb</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <x-synapse-toggler
                            id="show_excerpt"
                            wire:model="form.show_excerpt"
                            :inline="true"
                            :checked="$form->show_excerpt"
                            activeColor="green"
                        />
                        <span class="text-sm">Show excerpt on detail page</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <x-synapse-toggler
                            id="show_in_sitemap"
                            wire:model="form.show_in_sitemap"
                            :inline="true"
                            :checked="$form->show_in_sitemap"
                            activeColor="green"
                        />
                        <span class="text-sm">Show in sitemap</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <x-synapse-toggler
                            id="show_submenu"
                            wire:model="form.show_submenu"
                            :inline="true"
                            :checked="$form->show_submenu"
                            activeColor="green"
                        />
                        <span class="text-sm">Show child pages as a submenu</span>
                    </div>
                    <div>
                        <label
                            class="form-label"
                            for="children_display"
                        >Child page display</label>
                        <x-synapse-adv-select
                            wire-model="form.children_display"
                            :options="$this->childrenDisplayOptions"
                        />
                        @error('form.children_display')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-synapse-panel>
        </x-slot:sidebar>

        <x-slot:after>
            @include('cms::components.backend.partials._custom-rendering-card', [
                'fields' => [
                    [
                        'id' => 'custom_view',
                        'model' => 'form.custom_view',
                        'label' => 'custom_view',
                        'help' => 'custom_view_page_help',
                        'placeholder' => 'home::templates.inner-page',
                    ],
                    [
                        'id' => 'custom_layout',
                        'model' => 'form.custom_layout',
                        'label' => 'custom_layout',
                        'help' => 'custom_layout_page_help',
                        'placeholder' => 'home::layouts.my-layout',
                    ],
                ],
            ])

            {{-- Custom field definitions (dev only) --}}
            @isDev
                <div class="card">
                    <div class="card-body flex items-start gap-3">
                        <x-synapse-toggler
                            id="allow_child_create"
                            wire:model="form.allow_child_create"
                            :inline="true"
                            :checked="$form->allow_child_create"
                            activeColor="green"
                        />
                        <div>
                            <span class="text-sm">{{ __('cms::labels.allow_child_create') }}</span>
                            <p class="form-help">{{ __('cms::labels.allow_child_create_help') }}</p>
                        </div>
                    </div>
                </div>
                @if ($form->parent_id === null)
                    @include('cms::components.backend.partials._field-schema-manager')
                    @include('cms::components.backend.partials._media-gallery-toggle', ['help' => __('cms::labels.media_gallery_enable_page_help')])
                @endif
            @endisDev

            {{-- Custom field values --}}
            <x-cms::custom-field-inputs :schema="$form->inputFieldSchema()" />

            {{-- Custom Variables --}}
            <livewire:cms::backend.custom-var-manager
                wire:model="form.customVars"
                :allow-add="$form->customVarAllowAdd"
                wire:key="cvm-page-{{ $pageId ?? 'new' }}"
            />
        </x-slot:after>
    </x-cms::form-layout>

    @if ($this->mediaGalleriesAvailable)
        <div class="mb-20">
            @if ($pageId)
                <livewire:cms::backend.media-gallery-manager
                    :owner="$form->page"
                    wire:key="mgm-page-{{ $pageId }}"
                />
            @else
                <p class="form-help mt-6">{{ __('cms::labels.media_galleries_save_first') }}</p>
            @endif
        </div>
    @endif
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            Alpine.data('cmsPageSlugForm', () => ({
                generateSlug(v) {
                    return v.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-')
                        .replace(
                            /-+/g, '-').trim();
                },
                handleTitleBlur(value) {
                    if (!this.$wire.form.slug) {
                        this.$wire.set('form.slug', this.generateSlug(value));
                    }
                    if (!this.$wire.form.meta_title) {
                        this.$wire.set('form.meta_title', value);
                    }
                },
                fillSlugFromTitle() {
                    this.$wire.set('form.slug', this.generateSlug(this.$wire.form.title));
                },
            }));
        };
        document.addEventListener('alpine:init', register);
        if (window.Alpine) {
            register();
        }
    })();
</script>
