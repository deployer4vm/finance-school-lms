<div class="fs-form-field fs-rte" data-rich-text data-editor-source="{{ asset('build/tinymce/tinymce/tinymce.min.js') }}">
    <label for="{{ $id }}">{{ $label }}</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows ?? 5 }}" maxlength="{{ $limit }}" data-rich-text-plain>{{ $value }}</textarea>
    <input type="hidden" name="{{ $name }}_html" value="{{ $html }}" data-rich-text-html disabled>
    <textarea id="{{ $id }}-editor" data-rich-text-editor hidden></textarea>
    @if (isset($help))
        <p class="fs-form-hint">{{ $help }}</p>
    @endif
</div>
