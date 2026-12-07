<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user();
        $courseIds = Course::where('teacher_id', $teacher->id)->pluck('id');

        $assignments = Assignment::whereIn('course_id', $courseIds)
            ->with(['course.subject', 'course.schoolClass'])
            ->withCount('submissions')
            ->orderBy('due_at')
            ->get();

        $quizzes = Quiz::whereIn('course_id', $courseIds)
            ->with(['course.subject', 'course.schoolClass'])
            ->withCount('quizQuestions')
            ->orderBy('starts_at')
            ->get();

        $events = collect();

        foreach ($assignments as $a) {
            $events->push([
                'type' => 'assignment',
                'title' => $a->title,
                'course' => $a->course?->title ?? 'Kursus',
                'class' => $a->course?->schoolClass?->name ?? 'Semua Kelas',
                'date' => $a->due_at,
                'count_label' => $a->submissions_count . ' pengumpulan',
                'url' => route('teacher.assignments.show', $a),
            ]);
        }

        foreach ($quizzes as $q) {
            $events->push([
                'type' => 'quiz',
                'title' => $q->title,
                'course' => $q->course?->title ?? 'Kursus',
                'class' => $q->course?->schoolClass?->name ?? 'Semua Kelas',
                'date' => $q->starts_at ?? now()->addDays(3),
                'count_label' => $q->quiz_questions_count . ' soal ujian',
                'url' => route('teacher.quizzes.show', $q),
            ]);
        }

        $events = $events->sortBy('date');

        return view('teacher.calendar.index', compact('events'));
    }
}
