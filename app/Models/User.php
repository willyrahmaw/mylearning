<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'avatar_path',
        'phone',
        'education_level',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function roleSlug(): string
    {
        return $this->role?->slug ?? 'student';
    }

    public function isAdmin(): bool
    {
        return $this->roleSlug() === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->roleSlug() === 'teacher';
    }

    public function isStudent(): bool
    {
        return in_array($this->roleSlug(), ['student', 'student_sd', 'student_smp', 'student_sma'], true);
    }

    public function isStudentSd(): bool
    {
        return $this->roleSlug() === 'student_sd' || ($this->isStudent() && $this->educationLevel() === 'sd');
    }

    public function isStudentSmp(): bool
    {
        return $this->roleSlug() === 'student_smp' || ($this->isStudent() && $this->educationLevel() === 'smp');
    }

    public function isStudentSma(): bool
    {
        return $this->roleSlug() === 'student_sma' || ($this->isStudent() && ($this->educationLevel() === 'sma' || empty($this->educationLevel())));
    }

    public function educationLevel(): ?string
    {
        if ($this->roleSlug() === 'student_sd') {
            return 'sd';
        }
        if ($this->roleSlug() === 'student_smp') {
            return 'smp';
        }
        if ($this->roleSlug() === 'student_sma') {
            return 'sma';
        }

        if (! empty($this->education_level)) {
            return $this->education_level;
        }

        return null;
    }

    public function educationLevelLabel(): string
    {
        return match ($this->educationLevel()) {
            'sd' => 'Sekolah Dasar (SD)',
            'smp' => 'Sekolah Menengah Pertama (SMP)',
            'sma' => 'Sekolah Menengah Atas (SMA)',
            default => 'Siswa',
        };
    }

    public function portalTitle(): string
    {
        return match ($this->educationLevel()) {
            'sd' => 'LMS Sekolah Dasar (SD)',
            'smp' => 'LMS Sekolah Menengah Pertama (SMP)',
            'sma' => 'LMS Sekolah Menengah Atas (SMA)',
            default => 'LMS Portal Belajar Siswa',
        };
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->role ? $this->role->permissions()->where('slug', $permissionSlug)->exists() : false;
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    public function teacherSubjects(): HasMany
    {
        return $this->hasMany(TeacherSubject::class, 'teacher_id');
    }

    public function taughtCourses(): HasMany
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class, 'student_id');
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class, 'student_id');
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'student_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'student_id');
    }

    public function portalNotifications(): HasMany
    {
        return $this->hasMany(PortalNotification::class, 'user_id')->latest();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = isset($parts[0]) ? mb_substr($parts[0], 0, 1) : 'U';
        $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';

        return mb_strtoupper($first . $second);
    }

    /**
     * Get subject IDs assigned to this teacher (via teacher_subjects or courses).
     */
    public function assignedSubjectIds(): \Illuminate\Support\Collection
    {
        if (! $this->isTeacher()) {
            return Subject::where('is_active', true)->pluck('id');
        }

        $ids = $this->teacherSubjects()->pluck('subject_id')
            ->merge($this->taughtCourses()->pluck('subject_id'))
            ->unique()
            ->values();

        return $ids->isNotEmpty()
            ? $ids
            : Subject::where('is_active', true)->pluck('id');
    }

    /**
     * Get Subject models scoped to this teacher's role/assignment.
     */
    public function assignedSubjects(): \Illuminate\Database\Eloquent\Collection
    {
        $query = Subject::where('is_active', true)->orderBy('code');

        if ($this->isTeacher()) {
            $ids = $this->teacherSubjects()->pluck('subject_id')
                ->merge($this->taughtCourses()->pluck('subject_id'))
                ->unique()
                ->values();

            if ($ids->isNotEmpty()) {
                $query->whereIn('id', $ids);
            }
        }

        return $query->get();
    }

    /**
     * Get the allowed subject_type keys for this user (e.g. ['mathematics'] for Math teacher).
     */
    public function allowedSubjectTypes(): array
    {
        if ($this->isAdmin()) {
            return ['mathematics', 'physics', 'chemistry', 'javanese'];
        }

        $types = $this->assignedSubjects()
            ->pluck('subject_type')
            ->filter(fn ($t) => in_array($t, ['mathematics', 'physics', 'chemistry', 'javanese'], true))
            ->unique()
            ->values()
            ->all();

        return ! empty($types) ? $types : ['mathematics', 'physics', 'chemistry', 'javanese'];
    }

    public function primarySubjectType(): string
    {
        $types = $this->allowedSubjectTypes();

        return $types[0] ?? 'general';
    }
}
