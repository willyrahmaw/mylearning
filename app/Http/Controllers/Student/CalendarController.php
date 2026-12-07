<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $enrolledClassIds = Enrollment::where('student_id', $user->id)
            ->where('status', 'active')
            ->pluck('class_id')
            ->toArray();

        // 1. Assignments (filtered by student enrolled classes via course, deduplicated by course & title)
        $assignments = Assignment::whereHas('course', fn ($q) => $q->whereIn('class_id', $enrolledClassIds))
            ->where('status', 'published')
            ->with(['course.subject', 'course.schoolClass'])
            ->orderBy('due_at')
            ->get()
            ->unique(fn ($a) => $a->course_id . '-' . $a->title);

        $submissionStatus = AssignmentSubmission::where('student_id', $user->id)
            ->pluck('status', 'assignment_id')
            ->toArray();

        // 2. Quizzes (filtered by student enrolled classes via course, deduplicated by course & title)
        $quizzes = Quiz::whereHas('course', fn ($q) => $q->whereIn('class_id', $enrolledClassIds))
            ->where('status', 'published')
            ->with(['course.subject', 'course.schoolClass'])
            ->orderBy('starts_at')
            ->get()
            ->unique(fn ($q) => $q->course_id . '-' . $q->title);

        $quizAttempts = QuizAttempt::where('student_id', $user->id)
            ->pluck('total_score', 'quiz_id')
            ->toArray();

        // Categorize into agenda items
        $events = collect();

        foreach ($assignments as $a) {
            $isSubmitted = isset($submissionStatus[$a->id]);
            $isOverdue = ! $isSubmitted && $a->due_at && $a->due_at->isPast();

            $events->push([
                'id' => 'asg-' . $a->id,
                'type' => 'assignment',
                'title' => $a->title,
                'course' => $a->course?->title ?? 'Kursus',
                'subject' => $a->course?->subject?->name ?? 'Mata Pelajaran',
                'date' => $a->due_at,
                'status' => $isSubmitted ? 'Sudah Dikumpulkan' : ($isOverdue ? 'Terlambat' : 'Menunggu Pengerjaan'),
                'variant' => $isSubmitted ? 'success' : ($isOverdue ? 'danger' : 'warning'),
                'is_completed' => $isSubmitted,
                'url' => route('student.assignments.show', $a),
            ]);
        }

        foreach ($quizzes as $q) {
            $hasAttempted = isset($quizAttempts[$q->id]);

            $events->push([
                'id' => 'quiz-' . $q->id,
                'type' => 'quiz',
                'title' => $q->title,
                'course' => $q->course?->title ?? 'Kursus',
                'subject' => $q->course?->subject?->name ?? 'Mata Pelajaran',
                'date' => $q->starts_at ?? now()->addDays(2),
                'status' => $hasAttempted ? 'Sudah Dikerjakan' : 'Tersedia',
                'variant' => $hasAttempted ? 'success' : 'info',
                'is_completed' => $hasAttempted,
                'url' => route('student.quizzes.show', $q),
            ]);
        }

        $events = $events->sortBy('date')->values();

        // Month calendar navigation & grid calculation
        $monthParam = $request->query('month');
        try {
            $currentMonth = $monthParam ? Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth() : now()->startOfMonth();
        } catch (\Exception $e) {
            $currentMonth = now()->startOfMonth();
        }

        $prevMonth = $currentMonth->copy()->subMonth()->format('Y-m');
        $nextMonth = $currentMonth->copy()->addMonth()->format('Y-m');

        $startOfGrid = $currentMonth->copy()->startOfWeek(Carbon::MONDAY);
        $endOfGrid = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $calendarDays = [];
        $iter = $startOfGrid->copy();

        while ($iter <= $endOfGrid) {
            $dayDateStr = $iter->format('Y-m-d');
            $dayEvents = $events->filter(function ($ev) use ($dayDateStr) {
                return $ev['date'] && $ev['date']->format('Y-m-d') === $dayDateStr;
            });

            $calendarDays[] = [
                'date' => $iter->copy(),
                'dayNumber' => $iter->day,
                'isCurrentMonth' => $iter->month === $currentMonth->month,
                'isToday' => $iter->isToday(),
                'events' => $dayEvents,
            ];

            $iter->addDay();
        }

        // Active type filter for agenda list
        $activeFilter = $request->query('filter', 'all');
        $filteredEvents = match ($activeFilter) {
            'assignment' => $events->where('type', 'assignment'),
            'quiz' => $events->where('type', 'quiz'),
            'pending' => $events->where('is_completed', false),
            default => $events,
        };

        // Statistics
        $totalAgenda = $events->count();
        $completedAgenda = $events->where('is_completed', true)->count();
        $pendingAssignments = $events->where('type', 'assignment')->where('status', 'Menunggu Pengerjaan')->count();
        $activeQuizzes = $events->where('type', 'quiz')->where('status', 'Tersedia')->count();
        $completionPercent = $totalAgenda > 0 ? (int) round(($completedAgenda / $totalAgenda) * 100) : 100;

        return view('student.calendar.index', compact(
            'events',
            'filteredEvents',
            'calendarDays',
            'currentMonth',
            'prevMonth',
            'nextMonth',
            'activeFilter',
            'totalAgenda',
            'completedAgenda',
            'pendingAssignments',
            'activeQuizzes',
            'completionPercent'
        ));
    }
}
