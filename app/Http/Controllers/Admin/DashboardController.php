<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Grade;
use App\Models\Subject;
use App\Services\AnalyticsService;
use App\Services\ContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService,
        protected ContentService $contentService
    ) {}

    public function index(): View
    {
        $data = $this->analyticsService->getAdminDashboardData();

        return view('admin.dashboard', $data);
    }

    public function styleGuide(): View
    {
        Gate::authorize('view-style-guide');

        $sampleBlocks = [
            ['id' => 'sg1', 'type' => 'formula', 'data' => [
                'mode' => 'math',
                'latex' => "\\int_{0}^{\\pi} \\sin(x)\\,dx = \\left[ -\\cos(x) \\right]_{0}^{\\pi} = 2, \\qquad \\sum \\vec{F} = m \\cdot \\vec{a}\\text{ (kg}\\cdot\\text{m/s}^2\\text{)}",
                'caption' => 'Contoh Rendering Matematika (Kalkulus) & Fisika (Satuan SI)',
            ]],
            ['id' => 'sg2', 'type' => 'chemistry', 'data' => [
                'mode' => 'chemistry',
                'latex' => "\\ce{H2SO4(aq) + 2NaOH(aq) -> Na2SO4(aq) + 2H2O(l)} \\qquad \\ce{N2(g) + 3H2(g) <=> 2NH3(g)}",
                'caption' => 'Contoh Rendering Kimia Stoikiometri & Kesetimbangan (mhchem)',
            ]],
            ['id' => 'sg3', 'type' => 'javanese_text', 'data' => [
                'script' => '꧋ꦲꦤꦕꦫꦏ꧈ ꦣꦠꦱꦮꦭ꧈ ꦥꦝꦗꦪꦚ꧈ ꦩꦒꦧꦛꦔ꧉ ꧋ꦧꦼꦕꦶꦏ꧀ꦏꦼꦠꦶꦠꦶꦏ꧀ꦲꦭꦏꦼꦠꦫ꧉',
                'latin' => 'Hana caraka, data sawala, padha jayanya, maga bathanga. Becik ketitik ala ketara.',
                'speech_level' => 'krama_inggil',
                'meaning' => 'Contoh Rendering Aksara Jawa Unicode dengan Noto Sans Javanese (line-height >= 1.9).',
            ]],
        ];

        $sampleRendered = $this->contentService->renderToHtml(['blocks' => $sampleBlocks]);

        return view('admin.style-guide', [
            'sampleRendered' => $sampleRendered,
        ]);
    }

    public function activityLogs(Request $request): View
    {
        $query = ActivityLog::with(['user.role', 'course.subject'])->latest('created_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        return view('admin.monitoring.activity', [
            'logs' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function academicReports(Request $request): View
    {
        $dashboard = $this->analyticsService->getAdminDashboardData();
        $topicAnalytics = $this->analyticsService->getTopicAnalytics();

        $gradesQuery = Grade::with(['student.role', 'course.subject', 'course.schoolClass', 'semester']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $gradesQuery->whereHas('student', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('education_level')) {
            $level = strtolower((string) $request->input('education_level'));
            $gradesQuery->where(function ($q) use ($level) {
                $q->whereHas('course', fn ($cq) => $cq->where('education_level', $level))
                    ->orWhereHas('student', function ($sq) use ($level) {
                        $sq->where('education_level', $level)
                            ->orWhereHas('role', fn ($rq) => $rq->where('slug', "student_{$level}"));
                    });
            });
        }

        if ($request->filled('subject_id')) {
            $gradesQuery->whereHas('course', fn ($q) => $q->where('subject_id', $request->input('subject_id')));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'passed') {
                $gradesQuery->where('final_score', '>=', 75);
            } elseif ($request->input('status') === 'remedial') {
                $gradesQuery->where('final_score', '<', 75);
            }
        }

        $subjects = Subject::where('is_active', true)->orderBy('name')->get();

        return view('admin.reports.academic', [
            'stats' => $dashboard['stats'],
            'subjectPerformance' => $dashboard['subject_performance'],
            'topicAnalytics' => $topicAnalytics,
            'subjects' => $subjects,
            'grades' => $gradesQuery->orderByDesc('final_score')->paginate(12)->withQueryString(),
        ]);
    }
}

