@props([
    'icon' => 'inbox',
    'title' => 'Belum Ada Data',
    'description' => 'Data yang Anda cari belum tersedia atau tidak sesuai kriteria pencarian.',
])
<div class="empty-state">
    <div class="empty-state__icon">
        <i data-lucide="{{ $icon }}" class="btn__icon"></i>
    </div>
    <h3 class="empty-state__title">{{ $title }}</h3>
    <p class="empty-state__description">{{ $description }}</p>
    @if (!$slot->isEmpty())
        <div class="mt-2">
            {{ $slot }}
        </div>
    @endif
</div>

