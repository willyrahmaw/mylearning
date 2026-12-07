@props([
    'name' => 'attachment',
    'label' => null,
    'hint' => 'Format yang didukung: PDF, DOCX, JPG, PNG (Maks. 10MB)',
    'accept' => '.pdf,.doc,.docx,.jpg,.jpeg,.png',
])
<x-form-group :label="$label" :name="$name" :hint="$hint">
    <div class="form-file">
        <i data-lucide="upload-cloud" class="btn__icon"></i>
        <input type="file" id="{{ $name }}" name="{{ $name }}" accept="{{ $accept }}" class="form-input">
    </div>
</x-form-group>

