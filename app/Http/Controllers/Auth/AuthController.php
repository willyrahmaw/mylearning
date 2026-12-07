<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\PortalNotification;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function home(Request $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        return $this->redirectByRole($request->user());
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan oleh Administrator.',
            ]);
        }

        $user->update(['last_login_at' => now()]);
        $this->userService->logActivity($user, 'auth.login', null, null, ['role' => $user->roleSlug()]);

        return $this->redirectByRole($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->userService->logActivity($user, 'auth.logout');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sesi aplikasi.');
    }

    public function editProfile(Request $request): View
    {
        return view('auth.profile', [
            'user' => $request->user()->load('role'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? $user->phone,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return back()->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function markNotificationRead(Request $request, string $id)
    {
        $notif = PortalNotification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $notif->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back();
    }

    public function globalSearch(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->input('q', ''));

        if (! $request->expectsJson()) {
            return match ($user->roleSlug()) {
                'admin' => redirect()->route('admin.users.index', ['search' => $q]),
                'teacher' => redirect()->route('teacher.courses.index', ['search' => $q]),
                default => redirect()->route('student.courses.index', ['search' => $q]),
            };
        }

        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $items = [];

        if ($user->isAdmin()) {
            $users = \App\Models\User::with('role')
                ->where(fn ($b) => $b->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                ->limit(4)
                ->get();
            foreach ($users as $u) {
                $items[] = [
                    'category' => 'Pengguna (' . ($u->role?->name ?? '') . ')',
                    'title' => $u->name,
                    'url' => route('admin.users.index', ['search' => $u->name]),
                ];
            }
            $subjects = \App\Models\Subject::where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")->limit(4)->get();
            foreach ($subjects as $s) {
                $items[] = [
                    'category' => 'Mata Pelajaran',
                    'title' => $s->code . ' — ' . $s->name,
                    'url' => route('admin.subjects.index', ['search' => $s->code]),
                ];
            }
        } elseif ($user->isTeacher()) {
            $courses = \App\Models\Course::with('subject')
                ->where('teacher_id', $user->id)
                ->where('title', 'like', "%{$q}%")
                ->limit(4)
                ->get();
            foreach ($courses as $c) {
                $items[] = [
                    'category' => 'Kursus Diampu',
                    'title' => $c->title,
                    'url' => route('teacher.courses.show', $c),
                ];
            }
            $lessons = \App\Models\Lesson::with('chapter.course')
                ->whereHas('chapter.course', fn ($b) => $b->where('teacher_id', $user->id))
                ->where('title', 'like', "%{$q}%")
                ->limit(4)
                ->get();
            foreach ($lessons as $l) {
                if ($l->chapter?->course) {
                    $items[] = [
                        'category' => 'Materi Subbab',
                        'title' => $l->title,
                        'url' => route('teacher.lessons.edit', [$l->chapter->course, $l]),
                    ];
                }
            }
        } else {
            $classIds = $user->enrollments()->where('status', 'active')->pluck('class_id');
            $courses = \App\Models\Course::whereIn('class_id', $classIds)
                ->where('status', 'published')
                ->where('title', 'like', "%{$q}%")
                ->limit(4)
                ->get();
            foreach ($courses as $c) {
                $items[] = [
                    'category' => 'Mata Pelajaran',
                    'title' => $c->title,
                    'url' => route('student.courses.show', $c),
                ];
            }
            $lessons = \App\Models\Lesson::with('chapter.course')
                ->whereHas('chapter.course', fn ($b) => $b->whereIn('class_id', $classIds)->where('status', 'published'))
                ->where('status', 'published')
                ->where('title', 'like', "%{$q}%")
                ->limit(4)
                ->get();
            foreach ($lessons as $l) {
                if ($l->chapter?->course) {
                    $items[] = [
                        'category' => 'Materi Belajar',
                        'title' => $l->title,
                        'url' => route('student.lessons.show', [$l->chapter->course, $l]),
                    ];
                }
            }
        }

        return response()->json(['items' => $items]);
    }

    protected function redirectByRole($user): RedirectResponse
    {
        return match ($user->roleSlug()) {
            'admin' => redirect()->route('admin.dashboard'),
            'teacher' => redirect()->route('teacher.dashboard'),
            default => redirect()->route('student.dashboard'),
        };
    }
}

