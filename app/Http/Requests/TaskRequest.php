<?php

namespace App\Http\Requests;

use App\Models\Lead;
use App\Models\Service;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status_id' => ['required', 'exists:statuses,id'],
            'service_id' => ['required', 'exists:services,id'],
            'lead_id' => ['required', 'exists:leads,id'],
            'parent_id' => ['nullable', 'exists:tasks,id'],
            'responsible_id' => ['nullable', 'exists:users,id'],
            'assignees' => ['nullable', 'array'],
            'assignees.*.user_id' => [
                'required',
                'exists:users,id'
            ],
            'assignees.*.role' => ['required', 'string'],
            'observers' => ['nullable', 'array'],
            'observers.*.user_id' => [
                'required',
                'exists:users,id'
            ],
            'observers.*.role' => ['required', 'string'],
            // 'reference_code' => ['required', 'string', 'max:255', Rule::unique('tasks')->ignore($this->route('task'))],
            'title' => ['required', 'string', 'max:255'],
            'priority' => ['nullable', 'string', 'max:15'],
            'deadline' => ['nullable', 'date', 'after:now'],
            'description' => ['nullable', 'string', 'max:255'],
            'save_as_template' => ['nullable', 'boolean'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }

        if ($this->has('parent_id')) {
            $this->merge([
                'parent_id' => Task::where('uuid', $this->input('parent_id'))->value('id')
            ]);
        }
        
        if ($this->has('lead_id')) {
            $this->merge([
                'lead_id' => Lead::where('uuid', $this->input('lead_id'))->value('id')
            ]);
        }
        
        if ($this->has('service_id')) {
            $this->merge([
                'service_id' => Service::where('uuid', $this->input('service_id'))->value('id')
            ]);
        }
        
        if ($this->has('responsible_id')) {
            $this->merge([
                'responsible_id' => User::where('uuid', $this->input('responsible_id'))->value('id')
            ]);
        }

        if ($this->has('assignees')) {
            $assignees = collect($this->input('assignees'))->map(function ($assignee) {
                return [
                    'user_id'   => User::where('uuid', $assignee['id'] ?? null)->value('id'),
                    'role' => strtolower($assignee['role'] ?? ''),
                ];
            })->values()->all();

            $this->merge(['assignees' => $assignees]);
        }

        if ($this->has('observers')) {
            $observers = collect($this->input('observers'))->map(function ($observer) {
                return [
                    'user_id'   => User::where('uuid', $observer['id'] ?? null)->value('id'),
                    'role' => strtolower($observer['role'] ?? ''),
                ];
            })->values()->all();

            $this->merge(['observers' => $observers]);
        }
    }
}