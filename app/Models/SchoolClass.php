<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    protected $table = 'classes';

    protected $fillable = [
        'academic_year_id',
        'homeroom_teacher_id',
        'name',
        'grade_level',
        'education_level',
        'capacity',
    ];

    public function educationLevel(): string
    {
        if (! empty($this->education_level)) {
            return $this->education_level;
        }

        $grade = (int) $this->grade_level;
        if ($grade >= 1 && $grade <= 6) {
            return 'sd';
        }
        if ($grade >= 7 && $grade <= 9) {
            return 'smp';
        }

        return 'sma';
    }

    public function educationLevelLabel(): string
    {
        return match ($this->educationLevel()) {
            'sd' => 'SD',
            'smp' => 'SMP',
            default => 'SMA',
        };
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homeroom_teacher_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'class_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'class_id');
    }

    public function teacherSubjects(): HasMany
    {
        return $this->hasMany(TeacherSubject::class, 'class_id');
    }
}

