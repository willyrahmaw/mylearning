@props([
    'title' => 'Terjadi Gangguan Memuat Data',
    'description' => 'Silakan muat ulang halaman atau periksa kembali parameter permintaan Anda.',
])
<div class="error-state">
    <div class="error-state__icon">
        <i data-lucide="alert-triangle" class="btn__icon"></i>
    </div>
    <h3 class="error-state__title">{{ $title }}</h3>
    <p class="error-state__description">{{ $description }}</p>
    @if (!$slot->isEmpty())
        <div class="mt-2">
            {{ $slot }}
        </div>
    @endif
</div>

