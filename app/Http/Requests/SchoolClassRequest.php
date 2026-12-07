<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'homeroom_teacher_id' => ['nullable', 'exists:users,id'],
            'name' => ['required', 'string', 'max:80'],
            'grade_level' => ['required', 'in:1,2,3,4,5,6,7,8,9,10,11,12'],
            'education_level' => ['nullable', 'in:sd,smp,sma'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}

