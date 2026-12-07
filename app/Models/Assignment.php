<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    protected $fillable = [
        'course_id',
        'chapter_id',
        'created_by',
        'title',
        'instructions_json',
        'instructions_html',
        'attachment_path',
        'submission_types',
        'allowed_extensions',
        'max_score',
        'due_at',
        'allow_late_submission',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'instructions_json' => 'array',
            'submission_types' => 'array',
            'allowed_extensions' => 'array',
            'max_score' => 'decimal:2',
            'due_at' => 'datetime',
            'allow_late_submission' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}

