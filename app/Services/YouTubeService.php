<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\LessonVideo;
use InvalidArgumentException;

class YouTubeService
{
    /**
     * Extract YouTube Video ID and optional Playlist ID from any standard YouTube URL.
     */
    public function parseUrl(string $url): array
    {
        $url = trim($url);
        if ($url === '') {
            throw new InvalidArgumentException('URL YouTube tidak boleh kosong.');
        }

        $videoId = null;
        $playlistId = null;

        // Match standard watch?v=, youtu.be/, /embed/, /shorts/
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts)/|.*[?&]v=)|youtu\.be/)([a-zA-Z0-9_-]{11})~i', $url, $matches)) {
            $videoId = $matches[1];
        } elseif (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
            $videoId = $url;
        }

        if (preg_match('/[?&]list=([a-zA-Z0-9_-]+)/i', $url, $listMatches)) {
            $playlistId = $listMatches[1];
        }

        if (! $videoId) {
            throw new InvalidArgumentException('Format URL YouTube tidak valid. Gunakan tautan youtube.com/watch?v=... atau youtu.be/...');
        }

        return [
            'youtube_url' => 'https://www.youtube.com/watch?v=' . $videoId . ($playlistId ? '&list=' . $playlistId : ''),
            'youtube_video_id' => $videoId,
            'playlist_id' => $playlistId,
            'thumbnail_url' => "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg",
            'embed_url' => "https://www.youtube.com/embed/{$videoId}?rel=0&modestbranding=1",
        ];
    }

    /**
     * Sync or attach a YouTube video to a lesson.
     */
    public function syncLessonVideo(Lesson $lesson, ?string $youtubeUrl, ?string $title = null, ?int $durationSeconds = null): ?LessonVideo
    {
        if (! $youtubeUrl || trim($youtubeUrl) === '') {
            $lesson->videos()->delete();

            return null;
        }

        $parsed = $this->parseUrl($youtubeUrl);

        return $lesson->videos()->updateOrCreate(
            ['lesson_id' => $lesson->id, 'sort_order' => 1],
            [
                'youtube_url' => $parsed['youtube_url'],
                'youtube_video_id' => $parsed['youtube_video_id'],
                'playlist_id' => $parsed['playlist_id'],
                'title' => $title ?: ('Video: ' . $lesson->title),
                'thumbnail_url' => $parsed['thumbnail_url'],
                'duration_seconds' => $durationSeconds ?: 600,
            ]
        );
    }

    /**
     * Append a new YouTube video to a lesson without wiping existing videos.
     */
    public function addLessonVideo(Lesson $lesson, string $youtubeUrl, ?string $title = null, ?int $durationSeconds = null): LessonVideo
    {
        $parsed = $this->parseUrl($youtubeUrl);
        $nextOrder = ((int) $lesson->videos()->max('sort_order')) + 1;

        return $lesson->videos()->updateOrCreate(
            ['lesson_id' => $lesson->id, 'youtube_video_id' => $parsed['youtube_video_id']],
            [
                'youtube_url' => $parsed['youtube_url'],
                'playlist_id' => $parsed['playlist_id'],
                'title' => $title ?: ('Video #' . $nextOrder . ': ' . $lesson->title),
                'thumbnail_url' => $parsed['thumbnail_url'],
                'duration_seconds' => $durationSeconds ?: 600,
                'sort_order' => $nextOrder,
            ]
        );
    }
}

