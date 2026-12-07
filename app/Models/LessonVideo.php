<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonVideo extends Model
{
    protected $fillable = [
        'lesson_id',
        'youtube_url',
        'youtube_video_id',
        'playlist_id',
        'title',
        'thumbnail_url',
        'duration_seconds',
        'sort_order',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function embedUrl(): string
    {
        $base = 'https://www.youtube.com/embed/' . rawurlencode($this->youtube_video_id);
        $params = ['rel' => '0', 'modestbranding' => '1', 'enablejsapi' => '1'];
        if ($this->playlist_id) {
            $params['list'] = $this->playlist_id;
        }

        return $base . '?' . http_build_query($params);
    }
}

