<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonVideo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LessonService
{
    public function __construct(
        protected ContentService $contentService,
        protected YouTubeService $youTubeService
    ) {}

    public function saveLesson(Chapter $chapter, array $data, User $actor, ?Lesson $lesson = null): Lesson
    {
        return DB::transaction(function () use ($chapter, $data, $actor, $lesson) {
            $course = $chapter->course()->with('subject')->firstOrFail();
            $subjectContext = $course->subject?->subject_type ?? 'general';

            $nextOrder = $lesson?->sort_order ?? (($chapter->lessons()->max('sort_order') ?? 0) + 1);

            $lessonPayload = [
                'chapter_id' => $chapter->id,
                'title' => trim($data['title']),
                'slug' => Str::slug($data['title']),
                'learning_objectives' => $data['learning_objectives'] ?? null,
                'estimated_duration_minutes' => (int) ($data['estimated_duration_minutes'] ?? 30),
                'sort_order' => (int) ($data['sort_order'] ?? $nextOrder),
                'status' => $data['status'] ?? 'published',
            ];

            if ($lesson) {
                $lesson->update($lessonPayload);
            } else {
                $lesson = Lesson::create($lessonPayload);
            }

            if (array_key_exists('content_json', $data) || array_key_exists('content_text', $data)) {
                $rawContent = ! empty($data['content_json']) ? $data['content_json'] : ($data['content_text'] ?? '');
                $compiled = $this->contentService->compile($rawContent, $subjectContext);

                $currentVersion = $lesson->content?->version ?? 0;

                $lesson->content()->updateOrCreate(
                    ['lesson_id' => $lesson->id],
                    [
                        'content_json' => $compiled['json'],
                        'rendered_html' => $compiled['html'],
                        'plain_text' => $compiled['plain_text'],
                        'version' => $currentVersion + 1,
                        'updated_by' => $actor->id,
                    ]
                );
            }

            if (! empty($data['youtube_url']) && trim((string) $data['youtube_url']) !== '') {
                $this->youTubeService->addLessonVideo(
                    $lesson,
                    (string) $data['youtube_url'],
                    $data['youtube_title'] ?? null,
                    isset($data['youtube_duration']) ? (int) $data['youtube_duration'] : null
                );
            }

            if (! empty($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
                $this->storeAttachment($lesson, $data['attachment'], $data['attachment_title'] ?? null);
            }

            return $lesson->fresh(['content', 'videos', 'attachments', 'chapter.course.subject']);
        });
    }

    public function storeAttachment(Lesson $lesson, UploadedFile $file, ?string $title = null): LessonAttachment
    {
        $path = $file->store('lessons/' . $lesson->id, 'public');

        return $lesson->attachments()->create([
            'title' => $title ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
        ]);
    }

    public function deleteAttachment(LessonAttachment $attachment): void
    {
        if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        $attachment->delete();
    }

    public function deleteVideo(LessonVideo $video): void
    {
        $video->delete();
    }

    public function toggleStatus(Lesson $lesson): Lesson
    {
        $lesson->update([
            'status' => $lesson->status === 'published' ? 'draft' : 'published',
        ]);

        return $lesson->fresh();
    }

    public function duplicateLesson(Lesson $original, User $actor): Lesson
    {
        return DB::transaction(function () use ($original, $actor) {
            $original->load(['content', 'videos', 'chapter']);
            $nextOrder = ((int) $original->chapter->lessons()->max('sort_order')) + 1;
            $newTitle = $original->title . ' (Salinan)';

            $copy = Lesson::create([
                'chapter_id' => $original->chapter_id,
                'title' => $newTitle,
                'slug' => Str::slug($newTitle) . '-' . substr(md5((string) microtime(true)), 0, 4),
                'learning_objectives' => $original->learning_objectives,
                'estimated_duration_minutes' => $original->estimated_duration_minutes,
                'sort_order' => $nextOrder,
                'status' => 'draft',
            ]);

            if ($original->content) {
                $copy->content()->create([
                    'content_json' => $original->content->content_json,
                    'rendered_html' => $original->content->rendered_html,
                    'plain_text' => $original->content->plain_text,
                    'version' => 1,
                    'updated_by' => $actor->id,
                ]);
            }

            foreach ($original->videos as $vid) {
                $copy->videos()->create([
                    'youtube_url' => $vid->youtube_url,
                    'youtube_video_id' => $vid->youtube_video_id,
                    'playlist_id' => $vid->playlist_id,
                    'title' => $vid->title,
                    'thumbnail_url' => $vid->thumbnail_url,
                    'duration_seconds' => $vid->duration_seconds,
                    'sort_order' => $vid->sort_order,
                ]);
            }

            return $copy->fresh(['content', 'videos']);
        });
    }

    public function reorderLesson(Lesson $lesson, string $direction): void
    {
        DB::transaction(function () use ($lesson, $direction) {
            $siblings = Lesson::where('chapter_id', $lesson->chapter_id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            $currentIndex = $siblings->search(fn (Lesson $item) => $item->id === $lesson->id);
            if ($currentIndex === false) {
                return;
            }

            $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if (! isset($siblings[$targetIndex])) {
                return;
            }

            $swapWith = $siblings[$targetIndex];
            $siblings[$currentIndex] = $swapWith;
            $siblings[$targetIndex] = $lesson;

            foreach ($siblings as $idx => $item) {
                $item->update(['sort_order' => $idx + 1]);
            }
        });
    }

    public function reorderChapter(Chapter $chapter, string $direction): void
    {
        DB::transaction(function () use ($chapter, $direction) {
            $siblings = Chapter::where('course_id', $chapter->course_id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            $currentIndex = $siblings->search(fn (Chapter $item) => $item->id === $chapter->id);
            if ($currentIndex === false) {
                return;
            }

            $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if (! isset($siblings[$targetIndex])) {
                return;
            }

            $swapWith = $siblings[$targetIndex];
            $siblings[$currentIndex] = $swapWith;
            $siblings[$targetIndex] = $chapter;

            foreach ($siblings as $idx => $item) {
                $item->update(['sort_order' => $idx + 1]);
            }
        });
    }
}
