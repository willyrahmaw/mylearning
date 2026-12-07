<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isAdmin() || $this->user()->isTeacher());
    }

    public function rules(): array
    {
        return [
            'course_id' => ['required', 'exists:courses,id'],
            'chapter_id' => ['nullable', 'exists:chapters,id'],
            'title' => ['required', 'string', 'max:255'],
            'instructions_text' => ['nullable', 'string'],
            'instructions_json' => ['nullable'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:100'],
            'due_at' => ['required', 'date'],
            'submission_types' => ['nullable', 'array'],
            'allowed_extensions' => ['nullable', 'array'],
            'allow_late_submission' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }
}

