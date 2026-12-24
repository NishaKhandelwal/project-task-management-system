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
        // A status-only update (assignee); the API enforces who may do it.
        if (($this->isMethod('PUT') || $this->isMethod('PATCH')) && ! $this->has('title')) {
            return ['status' => ['required', Rule::in(['Pending', 'In Progress', 'Completed'])]];
        }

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

        $rules['assignee_id'] = ['nullable', 'integer', Rule::exists('users', 'id')];

        return $rules;
    }
}
