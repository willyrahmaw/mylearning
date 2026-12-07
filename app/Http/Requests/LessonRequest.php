<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isAdmin() || $this->user()->isTeacher());
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'learning_objectives' => ['nullable', 'string'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:draft,published'],
            'content_text' => ['nullable', 'string'],
            'content_json' => ['nullable'],
            'youtube_url' => ['nullable', 'string', 'max:500'],
            'youtube_title' => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'attachment_title' => ['nullable', 'string', 'max:255'],
        ];
    }
}
