<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'life_area_id' => ['nullable', 'exists:life_areas,id'],
            'target_date' => ['nullable', 'date'],
            'milestones' => ['nullable', 'array'],
            'milestones.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}