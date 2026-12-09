<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;

class IssueAssignUserRequest extends FormRequest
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
            'assignee_id' => ['required', 'exists:users,id'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('assignee_id')) {
            $this->merge([
                'assignee_id' => User::where('uuid', $this->input('assignee_id'))->value('id')
            ]);
        }
    }
}