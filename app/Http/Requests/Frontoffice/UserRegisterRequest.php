<?php

namespace App\Http\Requests\Frontoffice;

use App\Models\Status;
use App\Enum\GenderEnum;
use Illuminate\Validation\Rule;
use App\Enum\DevicePlatformEnum;
use App\Models\Lead;
use App\Models\Team;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Foundation\Http\FormRequest;

class UserRegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */

    public function rules(): array
    {
        $user = $this->route('user');
        $flag = $this->input('flag');   // get flag from request

        // -----------------------
        // CASE 1: lead_customer
        // -----------------------
        if ($flag === 'lead_customer') {
            return [
                'name'     => ['required', 'string', 'min:3'],
                'email'    => [
                    'required',
                    'email',
                    Rule::unique('users', 'email')->ignore($user),
                ],
                'password' => [
                    Rule::requiredIf(is_null($user)),
                    'string',
                    'min:6'
                ],
                'lead_id'     => ['required', 'exists:leads,id'],
            ];
        }

        // -----------------------
        // CASE 2: ALL OTHER FLAGS (default rules)
        // -----------------------
        return [
            'name'          => ['required', 'string', 'min:3'],
            'sudo_name'          => ['nullable', 'string', 'min:3'],
            'email'         => ['required', 'email', Rule::unique('users', 'email')->ignore($user)],
            'username'      => ['required', 'string', 'min:3', Rule::unique('users', 'username')->ignore($user)],
            'phone'         => [
                                'nullable',
                                'string',
                                Rule::unique('users', 'phone')->ignore($user)
                            ],
            'gender'        => ['required', Rule::in(GenderEnum::cases())],
            'dob'           => ['nullable', 'date', 'before:today'],
            'avatar_id'     => ['nullable', 'image'],
            'password'      => [Rule::requiredIf(is_null($user)), 'string', 'min:6'],
            'role'          => ['required', 'exists:roles,name'],
            'status_id'     => ['required', 'exists:statuses,id'],
            'team_id'     => ['nullable', 'exists:teams,id'],

            'device'        => ['sometimes', 'array'],
            'device.udid'   => ['required_with:device', 'string'],
            'device.platform' => [
                'required_with:device',
                'string',
                new Enum(DevicePlatformEnum::class),
            ],
            'device.token'  => ['required_with:device', 'string'],
            'assigned_numbers' => ['nullable', 'array'],
            'assigned_numbers.*' => ['nullable', 'string', 'max:15'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }

        if ($this->has('lead_id')) {
            $this->merge([
                'lead_id' => Lead::where('uuid', $this->input('lead_id'))->value('id')
            ]);
        }
        
        if ($this->has('team_id')) {
            $this->merge([
                'team_id' => Team::where('uuid', $this->input('team_id'))->value('id')
            ]);
        }
    }
}