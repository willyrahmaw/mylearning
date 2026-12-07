<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAnswer extends Model
{
    protected $fillable = [
        'quiz_attempt_id',
        'question_id',
        'selected_option_ids',
        'answer_text',
        'answer_numeric',
        'answer_json',
        'answer_html',
        'is_correct',
        'points_awarded',
        'teacher_feedback',
        'is_flagged',
    ];

    protected function casts(): array
    {
        return [
            'selected_option_ids' => 'array',
            'answer_json' => 'array',
            'answer_numeric' => 'decimal:6',
            'is_correct' => 'boolean',
            'points_awarded' => 'decimal:2',
            'is_flagged' => 'boolean',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}

