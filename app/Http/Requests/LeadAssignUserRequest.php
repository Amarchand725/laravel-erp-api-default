<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;

class LeadAssignUserRequest extends FormRequest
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
            // 'user_id' => ['required', 'exists:users,id'],
            'users' => ['nullable', 'array'],
            'users.*' => ['nullable', 'exists:users,id'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('user_id')) {
            $this->merge([
                'user_id' => User::where('uuid', $this->input('user_id'))->value('id')
            ]);
        }

        if ($this->has('users')) {
            $users = collect($this->input('users'))->map(function ($userUuid) {
                return User::where('uuid', $userUuid)->value('id');
            })->filter()->values()->all(); // filter() removes nulls if UUID not found

            $this->merge(['users' => $users]);
        }
    }
}