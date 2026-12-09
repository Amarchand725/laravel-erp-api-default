<?php

namespace App\Http\Requests;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class TaskCommentRequest extends FormRequest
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
            'task_id' => ['required', 'exists:tasks,id'],
            'parent_id' => ['nullable', 'exists:task_comments,id'],
            'comment' => ['nullable'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['nullable', 'exists:attachments,uuid'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('task_id')) {
            $this->merge([
                'task_id' => Task::where('uuid', $this->input('task_id'))->value('id')
            ]);
        }
        if ($this->has('parent_id')) {
            $this->merge([
                'parent_id' => TaskComment::where('uuid', $this->input('parent_id'))->value('id')
            ]);
        }
    }
}