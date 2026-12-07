@props([
    'html' => null,
    'json' => null,
    'fullWidth' => false,
])
@php
    $rendered = $html;
    if (!$rendered && $json) {
        $rendered = app(\App\Services\ContentService::class)->renderToHtml(is_array($json) ? $json : []);
    }
@endphp
<div {{ $attributes->merge(['class' => 'learning-content ' . ($fullWidth ? 'learning-content--full' : '')]) }}>
    {!! $rendered !!}
    {{ $slot }}
</div>

