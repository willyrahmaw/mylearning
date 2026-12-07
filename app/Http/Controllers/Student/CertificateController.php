<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\LessonProgress;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $enrolledClassIds = Enrollment::where('student_id', $user->id)
            ->where('status', 'active')
            ->pluck('class_id')
            ->toArray();

        $courses = Course::whereIn('class_id', $enrolledClassIds)
            ->with(['subject', 'teacher', 'schoolClass', 'chapters.lessons'])
            ->withCount('lessons')
            ->get();

        $certificates = $courses->map(function ($course) use ($user) {
            $lessonIds = $course->chapters->flatMap->lessons->pluck('id');
            $totalLessons = $lessonIds->count();

            $completedLessons = $totalLessons > 0
                ? LessonProgress::where('student_id', $user->id)
                    ->whereIn('lesson_id', $lessonIds)
                    ->where('status', 'completed')
                    ->count()
                : 0;

            $progressPercent = $totalLessons > 0 ? (int) round(($completedLessons / $totalLessons) * 100) : 0;

            $grade = Grade::where('student_id', $user->id)
                ->where('course_id', $course->id)
                ->first();

            // Syarat kelulusan & hak cetak sertifikat: Wajib mencapai 100% ketuntasan seluruh materi
            $isEligible = ($totalLessons > 0) && ($completedLessons >= $totalLessons);

            $certNumber = 'CERT-' . date('Y') . '-' . strtoupper(substr(md5($user->id . '-' . $course->id . '-mylearning'), 0, 8));

            return [
                'course' => $course,
                'progress' => $progressPercent,
                'completed_lessons' => $completedLessons,
                'total_lessons' => $totalLessons,
                'grade' => $grade,
                'is_eligible' => $isEligible,
                'cert_number' => $certNumber,
                'issued_at' => $grade?->updated_at ?? now()->subDays(2),
            ];
        });

        $platformName = Setting::get('platform_name', 'Digital Learning Platform');

        return view('student.certificates.index', compact('certificates', 'platformName'));
    }

    public function show(Request $request, Course $course): View|RedirectResponse
    {
        $user = $request->user();

        $course->load(['subject', 'teacher', 'schoolClass', 'chapters.lessons']);

        $lessonIds = $course->chapters->flatMap->lessons->pluck('id');
        $totalLessons = $lessonIds->count();

        $completedLessons = $totalLessons > 0
            ? LessonProgress::where('student_id', $user->id)
                ->whereIn('lesson_id', $lessonIds)
                ->where('status', 'completed')
                ->count()
            : 0;

        $progressPercent = $totalLessons > 0 ? (int) round(($completedLessons / $totalLessons) * 100) : 0;

        // Validasi ketat: Sertifikat hanya dapat diakses dan dicetak jika progres materi sudah 100%
        if ($totalLessons === 0 || $completedLessons < $totalLessons) {
            return redirect()->route('student.certificates.index')
                ->with('error', 'Sertifikat belum dapat dicetak. Anda harus menyelesaikan seluruh materi pembelajaran (100%) pada kursus "' . $course->title . '" terlebih dahulu. Progres belajar saat ini baru mencapai ' . $progressPercent . '%.');
        }

        $grade = Grade::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        $certNumber = 'CERT-' . date('Y') . '-' . strtoupper(substr(md5($user->id . '-' . $course->id . '-mylearning'), 0, 8));
        $issuedDate = $grade?->updated_at ?? now();
        $platformName = Setting::get('platform_name', 'Digital Learning Platform');

        return view('student.certificates.show', compact('course', 'user', 'grade', 'certNumber', 'issuedDate', 'platformName', 'progressPercent'));
    }
}
