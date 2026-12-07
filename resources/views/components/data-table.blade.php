@props([
    'headers' => [],
    'sortable' => [],
    'paginator' => null,
    'emptyTitle' => 'Belum Ada Data',
    'emptyDescription' => 'Tidak ditemukan data yang sesuai dengan filter pencarian.',
])
@php
    $currentSort = request('sort');
    $currentDir = strtolower(request('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
@endphp
<div class="data-table-card" data-table-container>
    @if (isset($filters))
        {{ $filters }}
    @endif

    <div class="hidden p-6" data-table-loading>
        <x-skeleton :lines="4" />
    </div>

    <div class="hidden p-6" data-table-error>
        <x-error-state />
    </div>

    <div class="data-table-wrapper" data-table-content>
        <table class="data-table">
            @if (!empty($headers))
                <thead>
                    <tr>
                        @foreach ($headers as $key => $header)
                            @php
                                $headerLabel = is_array($header) ? ($header['label'] ?? '') : (string) $header;
                                $sortField = is_array($header)
                                    ? ($header['sortable'] ?? null)
                                    : (is_string($key) ? $key : ($sortable[$headerLabel] ?? null));
                                $isSorted = $sortField && $currentSort === $sortField;
                                $nextDir = ($isSorted && $currentDir === 'asc') ? 'desc' : 'asc';
                                $sortIcon = !$isSorted ? 'arrow-up-down' : ($currentDir === 'asc' ? 'arrow-up' : 'arrow-down');
                            @endphp
                            <th>
                                @if ($sortField)
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => $sortField, 'direction' => $nextDir]) }}"
                                       class="inline-flex items-center gap-1 hover:text-primary-600"
                                       data-sort-link>
                                        <span>{{ $headerLabel }}</span>
                                        <i data-lucide="{{ $sortIcon }}" class="btn__icon"></i>
                                    </a>
                                @else
                                    {{ $headerLabel }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if ($paginator)
        <x-pagination :paginator="$paginator" />
    @endif
</div>
