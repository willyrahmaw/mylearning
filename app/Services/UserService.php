<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function paginateUsers(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = User::query()->with('role');

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['role'])) {
            $roleSlug = (string) $filters['role'];
            $query->whereHas('role', fn ($q) => $q->where('slug', $roleSlug));
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('is_active', (bool) $filters['status']);
        }

        $requestedSort = $filters['sort'] ?? 'name';
        $sortField = in_array($requestedSort, ['name', 'email', 'created_at', 'last_login_at'], true)
            ? $requestedSort
            : 'name';
        $sortDir = strtolower($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();
    }

    public function createUser(array $data, ?User $actor = null): User
    {
        $role = isset($data['role_id'])
            ? Role::findOrFail($data['role_id'])
            : Role::where('slug', $data['role_slug'] ?? 'student')->firstOrFail();

        $eduLevel = match ($role->slug) {
            'student_sd' => 'sd',
            'student_smp' => 'smp',
            'student_sma' => 'sma',
            default => $data['education_level'] ?? null,
        };

        $user = User::create([
            'role_id' => $role->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password'] ?? 'password123'),
            'phone' => $data['phone'] ?? null,
            'education_level' => $eduLevel,
            'is_active' => $data['is_active'] ?? true,
        ]);

        if ($actor) {
            $this->logActivity($actor, 'user.created', User::class, $user->id, ['name' => $user->name, 'role' => $role->slug]);
        }

        return $user;
    }

    public function updateUser(User $user, array $data, ?User $actor = null): User
    {
        $payload = [
            'name' => $data['name'] ?? $user->name,
            'email' => $data['email'] ?? $user->email,
            'phone' => $data['phone'] ?? $user->phone,
            'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : $user->is_active,
        ];

        if (! empty($data['role_id'])) {
            $payload['role_id'] = (int) $data['role_id'];
            $targetRole = Role::find($payload['role_id']);
            if ($targetRole) {
                $payload['education_level'] = match ($targetRole->slug) {
                    'student_sd' => 'sd',
                    'student_smp' => 'smp',
                    'student_sma' => 'sma',
                    default => $data['education_level'] ?? $user->education_level,
                };
            }
        } elseif (! empty($data['role_slug'])) {
            $role = Role::where('slug', $data['role_slug'])->first();
            if ($role) {
                $payload['role_id'] = $role->id;
                $payload['education_level'] = match ($role->slug) {
                    'student_sd' => 'sd',
                    'student_smp' => 'smp',
                    'student_sma' => 'sma',
                    default => $data['education_level'] ?? $user->education_level,
                };
            }
        }

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        if ($actor) {
            $this->logActivity($actor, 'user.updated', User::class, $user->id, ['name' => $user->name]);
        }

        return $user->fresh('role');
    }

    public function deleteUser(User $user, ?User $actor = null): void
    {
        $id = $user->id;
        $name = $user->name;
        $user->delete();

        if ($actor) {
            $this->logActivity($actor, 'user.deleted', User::class, $id, ['name' => $name]);
        }
    }

    public function logActivity(?User $user, string $action, ?string $subjectType = null, ?int $subjectId = null, array $metadata = [], ?int $courseId = null): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $user?->id,
            'course_id' => $courseId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata' => $metadata,
            'ip_address' => request()?->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);
    }
}
