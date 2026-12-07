<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    protected $fillable = [
        'subject_id',
        'class_id',
        'teacher_id',
        'semester_id',
        'title',
        'slug',
        'description',
        'learning_objectives',
        'status',
        'education_level',
    ];

    protected function casts(): array
    {
        return [
            'learning_objectives' => 'array',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('sort_order');
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Chapter::class)->orderBy('lessons.sort_order');
    }

    public function educationLevel(): string
    {
        if (! empty($this->education_level)) {
            return $this->education_level;
        }

        return $this->schoolClass?->educationLevel() ?? 'sma';
    }

    public function educationLevelLabel(): string
    {
        return match ($this->educationLevel()) {
            'sd' => 'SD',
            'smp' => 'SMP',
            default => 'SMA',
        };
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}

