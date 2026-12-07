@props([
    'id' => 'drawer-default',
    'title' => 'Panel Detail',
])
<x-modal :id="$id" :title="$title">
    {{ $slot }}
</x-modal>

