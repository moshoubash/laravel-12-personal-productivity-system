<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'openrouter_api_key' => ['nullable', 'string', 'max:200'],
            'default_model' => ['nullable', 'string', 'max:120'],
        ];
    }
}