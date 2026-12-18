<div
    class="relative overflow-y-auto"
    x-data="{ pageName: 'Fallback Route Form', isHome: false }"
>
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <div class="card mb-6">
        <div class="card-header">
            <h3 class="card-title">
                {{ $route ? __('fallback::labels.edit_route') : __('fallback::labels.add_route') }}
            </h3>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

                <!-- Slug -->
                <div class="form-box required">
                    <label for="slug">{{ __('fallback::labels.slug') }}</label>
                    <div class="input-group">
                        <input
                            class="form-input font-mono @error('slug') has-error @enderror"
                            id="slug"
                            name="slug"
                            type="text"
                            placeholder="e.g. about-us or blog/post-title"
                            wire:model="slug"
                        >
                    </div>
                    @error('slug')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('fallback::labels.slug_help') }}
                    </p>
                </div>

                <!-- Module -->
                <div class="form-box required">
                    <label for="module">{{ __('fallback::labels.module') }}</label>
                    <div class="input-group">
                        <input
                            class="form-input @error('module') has-error @enderror"
                            id="module"
                            name="module"
                            type="text"
                            placeholder="e.g. cms"
                            wire:model="module"
                        >
                    </div>
                    @error('module')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Handler -->
                <div class="form-box required sm:col-span-2">
                    <label for="handler">{{ __('fallback::labels.handler') }}</label>
                    <div class="input-group">
                        <input
                            class="form-input font-mono @error('handler') has-error @enderror"
                            id="handler"
                            name="handler"
                            type="text"
                            placeholder="App\Livewire\CmsPage or cms::page or App\Http\Controllers\CmsController"
                            wire:model="handler"
                        >
                    </div>
                    @error('handler')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Handler Type -->
                <div class="form-box required">
                    <label for="handlerType">{{ __('fallback::labels.handler_type') }}</label>
                    <x-synapse-adv-select
                        wire-model="handlerType"
                        :options="$handlerTypes"
                    />
                    @error('handlerType')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Is Active -->
                <div class="form-box">
                    <label>{{ __('fallback::labels.is_active') }}</label>
                    <label class="flex cursor-pointer items-center gap-3">
                        <input
                            class="sr-only"
                            type="checkbox"
                            wire:model="isActive"
                        >
                        <div class="relative">
                            <div class="syn-toggler-track {{ $isActive ? 'syn-toggler-brand' : 'syn-toggler-off' }}">
                            </div>
                            <div class="syn-toggler-thumb {{ $isActive ? 'translate-x-5' : '' }}">
                            </div>
                        </div>
                        <span class="text-sm text-gray-700 dark:text-gray-300">
                            {{ $isActive ? __('fallback::labels.active') : __('fallback::labels.inactive') }}
                        </span>
                    </label>
                </div>

                <!-- Params JSON -->
                <div class="form-box sm:col-span-2">
                    <label for="params">{{ __('fallback::labels.params') }}</label>
                    <div class="input-group">
                        <textarea
                            class="form-input font-mono @error('params') has-error @enderror"
                            id="params"
                            name="params"
                            rows="4"
                            placeholder='{"page_id": 1, "category": "news"}'
                            wire:model="params"
                        ></textarea>
                    </div>
                    @error('params')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('fallback::labels.params_help') }}
                    </p>
                </div>

            </div>
        </div>
        <div class="card-footer flex justify-end gap-3">
            <a
                class="btn"
                href="{{ backend_route('fallback.index') }}"
                wire:navigate
            >
                {{ __('fallback::labels.cancel') }}
            </a>
            <button
                class="btn primary"
                type="button"
                wire:click="save"
            >
                <span class="ph ph-floppy-disk"></span>
                {{ __('fallback::labels.save') }}
            </button>
        </div>
    </div>
</div>
