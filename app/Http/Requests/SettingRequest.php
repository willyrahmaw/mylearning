<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'platform_name' => ['required', 'string', 'max:100'],
            'platform_tagline' => ['required', 'string', 'max:255'],
            'support_email' => ['required', 'email', 'max:150'],
            'support_whatsapp' => ['nullable', 'string', 'max:30'],
            'welcome_banner_text' => ['nullable', 'string', 'max:500'],
            'allow_self_enrollment' => ['nullable'],
        ];
    }
}

