<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isAdmin() || $this->user()->isTeacher());
    }

    public function rules(): array
    {
        return [
            'question_type' => ['required', 'in:multiple_choice,multiple_answer,true_false,short_answer,numeric,essay'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'topic_tag' => ['nullable', 'string', 'max:120'],
            'question_text' => ['nullable', 'string'],
            'question_json' => ['nullable'],
            'explanation_text' => ['nullable', 'string'],
            'explanation_json' => ['nullable'],
            'default_points' => ['required', 'numeric', 'min:1', 'max:100'],
            'numeric_answer' => ['nullable', 'numeric'],
            'numeric_tolerance' => ['nullable', 'numeric', 'min:0'],
            'accepted_answers' => ['nullable', 'string'],
            'options' => ['nullable', 'array'],
        ];
    }
}

