@props([
    'video' => null,
    'videoId' => null,
    'playlistId' => null,
    'title' => 'Video Pembelajaran YouTube',
])
@php
    $id = $videoId ?? $video?->youtube_video_id;
    $listId = $playlistId ?? $video?->youtube_playlist_id;
    $caption = $video?->title ?? $title;
    $durationSec = (int) ($video?->duration_seconds ?? 0);
    $durationFormatted = $durationSec > 0 ? sprintf('%d:%02d Menit', floor($durationSec / 60), $durationSec % 60) : null;
    $embedUrl = $id
        ? 'https://www.youtube.com/embed/' . $id . '?rel=0&modestbranding=1' . ($listId ? '&list=' . urlencode($listId) : '')
        : ($listId ? 'https://www.youtube.com/embed/videoseries?list=' . urlencode($listId) : null);
@endphp
@if ($embedUrl)
    <div class="learning-video-embed" data-youtube-id="{{ $id }}" @if($listId) data-youtube-playlist="{{ $listId }}" @endif>
        <div class="learning-video-embed__ratio">
            <iframe
                src="{{ $embedUrl }}"
                title="{{ $caption }}"
                loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
            ></iframe>
        </div>
        <div class="learning-video-embed__caption flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i data-lucide="youtube" class="btn__icon inline text-danger"></i>
                <span>{{ $caption }}</span>
            </div>
            <div class="flex items-center gap-2">
                @if ($listId)
                    <x-badge variant="info">Playlist Terintegrasi</x-badge>
                @endif
                @if ($durationFormatted)
                    <x-badge variant="neutral">{{ $durationFormatted }}</x-badge>
                @endif
            </div>
        </div>
    </div>
@endif

