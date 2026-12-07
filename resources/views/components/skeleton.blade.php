@props([
    'lines' => 3,
])
<div class="flex flex-col gap-2">
    @for ($i = 0; $i < $lines; $i++)
        <div class="skeleton"></div>
    @endfor
</div>

