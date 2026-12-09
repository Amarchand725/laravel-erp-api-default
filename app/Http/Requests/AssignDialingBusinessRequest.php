<?php

namespace App\Http\Requests;

use App\Models\ImportBusiness;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AssignDialingBusinessRequest extends FormRequest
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
            'import_businesses' => ['sometimes','array'],
            'import_businesses.*' => ['required', 'exists:import_businesses,id'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('assignee_id')) {
            $this->merge([
                'assignee_id' => User::where('uuid', $this->input('assignee_id'))->value('id')
            ]);
        }

        if ($this->has('import_businesses')) {
            $import_businesses = collect($this->input('import_businesses'))->map(function ($assigneeUuid) {
                return ImportBusiness::where('uuid', $assigneeUuid)->value('id');
            })->filter()->values()->all(); // filter() removes nulls if UUID not found

            $this->merge(['import_businesses' => $import_businesses]);
        }
    }
}