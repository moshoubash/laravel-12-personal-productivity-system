<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHabitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'life_area_id' => ['nullable', 'exists:life_areas,id'],
            'color' => ['nullable', 'string', 'max:7'],
            'icon' => ['nullable', 'string', 'max:40'],
            'frequency' => ['nullable', 'in:daily,weekly'],
            'target_days' => ['nullable', 'array'],
        ];
    }
}