<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = [
        'question_bank_id',
        'subject_id',
        'question_type',
        'difficulty',
        'topic_tag',
        'question_json',
        'question_html',
        'correct_answer_payload',
        'explanation_json',
        'explanation_html',
        'default_points',
    ];

    protected function casts(): array
    {
        return [
            'question_json' => 'array',
            'correct_answer_payload' => 'array',
            'explanation_json' => 'array',
            'default_points' => 'decimal:2',
        ];
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function typeLabel(): string
    {
        return match ($this->question_type) {
            'multiple_choice' => 'Pilihan Ganda',
            'multiple_answer' => 'Pilihan Ganda Kompleks',
            'true_false' => 'Benar / Salah',
            'short_answer' => 'Jawaban Singkat',
            'numeric' => 'Numerik / Hitungan',
            'essay' => 'Uraian / Esai',
            default => $this->question_type,
        };
    }
}

