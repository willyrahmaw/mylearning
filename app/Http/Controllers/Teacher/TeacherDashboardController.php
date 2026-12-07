<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherDashboardController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        $data = $this->analyticsService->getTeacherDashboardData($request->user());

        return view('teacher.dashboard', $data);
    }

    public function analytics(Request $request): View
    {
        $teacher = $request->user();
        $dashboard = $this->analyticsService->getTeacherDashboardData($teacher);
        $topicAnalytics = $this->analyticsService->getTopicAnalytics($teacher);

        return view('teacher.analytics.index', [
            'stats' => $dashboard['stats'],
            'courses' => $dashboard['courses'],
            'atRiskStudents' => $dashboard['at_risk_students'],
            'topicAnalytics' => $topicAnalytics,
        ]);
    }
}

