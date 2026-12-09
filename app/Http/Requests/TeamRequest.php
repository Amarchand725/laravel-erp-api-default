<?php

namespace App\Http\Requests;

use App\Enum\TeamRoleEnum;
use App\Models\Role;
use App\Models\User;
use App\Models\Status;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;

class TeamRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', Rule::unique('teams')->ignore($this->route('team'))],
            'status_id' => ['required', 'exists:statuses,id'],
            'members' => ['nullable', 'array'],
            // 'members.*.user_id' => ['required', 'exists:users,id'],
            'members.*.user_id' => [
                'required',
                'exists:users,id',
                Rule::unique('team_user', 'user_id')
                    ->where(function ($query) {
                        return $query->where('team_id', '!=', $this->route('team')?->id);
                    }),
            ],
            'members.*.role' => ['required', 'string', Rule::in(TeamRoleEnum::values())],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }

        if ($this->has('members')) {
            $members = collect($this->input('members'))->map(function ($member) {
                return [
                    'user_id'   => User::where('uuid', $member['id'] ?? null)->value('id'),
                    'role' => strtolower($member['role'] ?? ''),
                ];
            })->values()->all();

            $this->merge(['members' => $members]);
        }
    }
}