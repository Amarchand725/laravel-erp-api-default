<?php

namespace App\Http\Requests;

use App\Models\Status;
use App\Models\TaskType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TaskTypeRequest extends FormRequest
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
            'parent_id' => ['nullable', 'exists:task_types,id'],
            'name' => ['required', 'string', 'max:255', Rule::unique('task_types')->ignore($this->route('taskType'))],
            'color' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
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
                'parent_id' => TaskType::where('uuid', $this->input('parent_id'))->value('id')
            ]);
        }
    }
}