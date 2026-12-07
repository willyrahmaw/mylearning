@props([
    'video' => null,
    'videoId' => null,
    'playlistId' => null,
    'title' => 'Video Pembelajaran YouTube',
])
@include('components.youtube-player', [
    'video' => $video,
    'videoId' => $videoId,
    'playlistId' => $playlistId,
    'title' => $title,
])
