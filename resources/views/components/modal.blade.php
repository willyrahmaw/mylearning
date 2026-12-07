@props([
    'id' => 'modal-default',
    'title' => 'Dialog',
])
<div id="{{ $id }}" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
    <div class="modal">
        <div class="modal__header">
            <h3 id="{{ $id }}-title" class="modal__title">{{ $title }}</h3>
            <button type="button" class="btn btn--ghost btn--sm" data-modal-close aria-label="Tutup">
                <i data-lucide="x" class="btn__icon"></i>
            </button>
        </div>
        <div class="modal__body">
            {{ $slot }}
        </div>
        @if (isset($footer))
            <div class="modal__footer">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>

