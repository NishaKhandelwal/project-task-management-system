<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $projectRule = Rule::exists('projects', 'id');

        // Regular users can only select their own projects.
        // Admins can select any existing project.
        if ($this->user()->role !== 'admin') {
            $projectRule->where('user_id', $this->user()->id);
        }

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => [
                'required',
                Rule::in(['Pending', 'In Progress', 'Completed']),
            ],
            'due_date' => ['nullable', 'date'],
            'project_id' => [
                'required',
                'integer',
                $projectRule,
            ],
        ];

        if ($this->user()->role === 'admin') {
            $rules['assignee_id'] = [
                'required',
                'integer',
                Rule::exists('users', 'id'),
            ];
        }

        return $rules;
    }
}
