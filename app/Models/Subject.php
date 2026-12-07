<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = [
        'code',
        'name',
        'slug',
        'subject_type',
        'education_level',
        'editor_preset',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'editor_preset' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function questionBanks(): HasMany
    {
        return $this->hasMany(QuestionBank::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function teacherSubjects(): HasMany
    {
        return $this->hasMany(TeacherSubject::class);
    }

    public function educationLevelLabel(): string
    {
        return match ($this->education_level) {
            'sd' => 'Jenjang SD',
            'smp' => 'Jenjang SMP',
            'sma' => 'Jenjang SMA',
            default => 'Semua Jenjang',
        };
    }

    public function typeLabel(): string
    {
        return match ($this->subject_type) {
            'mathematics' => 'Matematika & Kalkulus',
            'physics' => 'Fisika & Mekanika',
            'chemistry' => 'Kimia & Stoikiometri',
            'javanese' => 'Bahasa & Aksara Jawa',
            default => 'Umum',
        };
    }
}

