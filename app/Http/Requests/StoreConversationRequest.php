<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'model' => ['nullable', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }
}