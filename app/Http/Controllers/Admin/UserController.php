<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function index(Request $request): View
    {
        $users = $this->userService->paginateUsers($request->all(), 12);
        $roles = Role::orderBy('id')->get();

        $stats = [
            'total' => User::count(),
            'teachers' => User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))->count(),
            'students' => User::whereHas('role', fn ($q) => $q->where('slug', 'like', 'student%'))->count(),
            'admins' => User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->count(),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $roles,
            'stats' => $stats,
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->userService->createUser($request->validated(), $request->user());

        return back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->userService->updateUser($user, $request->validated(), $request->user());

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $this->userService->deleteUser($user, $request->user());

        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }
}

