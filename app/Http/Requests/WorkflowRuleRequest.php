<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class WorkflowRuleRequest extends FormRequest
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
            'role_id' => ['required', 'exists:roles,id'],

            'assignment_type' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],

            'statuses' => ['required', 'array'],

            'statuses.*.status_id' => ['required', 'exists:statuses,id'],
            'statuses.*.assign_to_role_id' => ['nullable', 'exists:roles,id'],

            'statuses.*.is_disabled' => ['required', 'boolean'],
            'statuses.*.is_can_view' => ['required', 'boolean'],

            'statuses.*.sort_order' => ['required', 'integer', 'min:1'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('role_id')) {
            $this->merge([
                'role_id' => Role::where('uuid', $this->input('role_id'))->value('id')
            ]);
        }

        if ($this->has('statuses')) {
            $statuses = collect($this->input('statuses'))->map(function ($item) {
                return [
                    'status_id' => Status::where('uuid', $item['status_id'] ?? null)->value('id'),
                    'assign_to_role_id' => isset($item['assign_to_role_id'])
                        ? Role::where('uuid', $item['assign_to_role_id'])->value('id')
                        : null,
                    'sort_order' => $item['sort_order'] ?? null,
                    'is_can_view' => $item['is_can_view'] ?? 0,
                    'is_disabled' => $item['is_disabled'] ?? 0,
                ];
            })->toArray();

            $this->merge([
                'statuses' => $statuses
            ]);
        }
    }
}