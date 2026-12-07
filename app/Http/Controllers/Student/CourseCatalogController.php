<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Setting;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $studentLevel = $user->educationLevel();

        $query = Course::where('status', 'published')
            ->with(['subject', 'teacher', 'schoolClass', 'chapters.lessons'])
            ->withCount(['chapters', 'lessons']);

        // Filter ketat sesuai role / jenjang siswa: Siswa SD hanya melihat SD, SMP hanya SMP, SMA hanya SMA
        if ($studentLevel) {
            $query->where(function ($q) use ($studentLevel) {
                $q->where('education_level', $studentLevel)
                    ->orWhereHas('schoolClass', fn ($sc) => $sc->where('education_level', $studentLevel));
            });
        } elseif ($request->filled('education_level')) {
            $query->where('education_level', (string) $request->input('education_level'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('subject', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }

        $courses = $query->latest()->paginate(9)->withQueryString();

        $enrolledClassIds = Enrollment::where('student_id', $user->id)
            ->where('status', 'active')
            ->pluck('class_id')
            ->toArray();

        // Scope daftar mata pelajaran sesuai jenjang peran siswa
        $subjectsQuery = Subject::query();
        if ($studentLevel) {
            $subjectsQuery->where(function ($q) use ($studentLevel) {
                $q->where('education_level', $studentLevel)
                    ->orWhereNull('education_level')
                    ->orWhereHas('courses', function ($cq) use ($studentLevel) {
                        $cq->where('status', 'published')
                            ->where(function ($sq) use ($studentLevel) {
                                $sq->where('education_level', $studentLevel)
                                    ->orWhereHas('schoolClass', fn ($sc) => $sc->where('education_level', $studentLevel));
                            });
                    });
            });
        }
        $subjects = $subjectsQuery->orderBy('name')->get();
        $allowSelfEnrollment = (bool) Setting::get('allow_self_enrollment', true);

        return view('student.catalog.index', compact('courses', 'enrolledClassIds', 'subjects', 'allowSelfEnrollment', 'studentLevel'));
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        $allowSelfEnrollment = (bool) Setting::get('allow_self_enrollment', true);
        if (! $allowSelfEnrollment) {
            return back()->with('error', 'Pendaftaran mandiri saat ini dinonaktifkan oleh administrator.');
        }

        $user = $request->user();
        $studentLevel = $user->educationLevel();
        $courseLevel = $course->educationLevel();

        // Validasi role & jenjang: Siswa tidak diizinkan mendaftar kursus di luar perannya (SD/SMP/SMA)
        if ($studentLevel && $courseLevel !== $studentLevel) {
            return back()->with('error', 'Anda hanya dapat mendaftar pada kursus jenjang ' . $user->educationLevelLabel() . '.');
        }

        // Check if student already enrolled in course's class
        $existing = Enrollment::where('student_id', $user->id)
            ->where('class_id', $course->class_id)
            ->first();

        if (! $existing) {
            Enrollment::create([
                'student_id' => $user->id,
                'class_id' => $course->class_id,
                'status' => 'active',
                'enrolled_at' => now(),
            ]);
        } elseif ($existing->status !== 'active') {
            $existing->update(['status' => 'active']);
        }

        return redirect()->route('student.courses.show', $course)
            ->with('success', 'Selamat! Anda berhasil terdaftar pada kursus ' . $course->title . '. Mulai pelajari materi sekarang!');
    }
}
