<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'life_area_id' => ['nullable', 'exists:life_areas,id'],
            'priority' => ['sometimes', 'in:low,medium,high,urgent'],
            'due_date' => ['nullable', 'date'],
            'recurrence' => ['nullable', 'in:none,daily,weekly,weekday,monthly'],
            'notes' => ['nullable', 'string'],
            'is_done' => ['sometimes', 'boolean'],
        ];
    }
}