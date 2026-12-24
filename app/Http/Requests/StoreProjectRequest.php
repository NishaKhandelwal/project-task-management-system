<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];

        // Administrators must select a project owner.
        if ($this->user()?->role === 'admin') {
            $rules['user_id'] = [
                'sometimes',
                'required',
                'integer',
                'exists:users,id',
            ];
        }

        return $rules;
    }
}
