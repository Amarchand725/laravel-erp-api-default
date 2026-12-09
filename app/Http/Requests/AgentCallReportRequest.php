<?php

namespace App\Http\Requests;

use App\Models\AgentAssignedNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class AgentCallReportRequest extends FormRequest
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
            'dialed_from_assigned_number_id' => ['nullable', 'exists:agent_assigned_numbers,id'],
            'no_of_dials' => ['nullable', 'integer'],
            'answered_calls' => ['nullable', 'integer'],
            'interested_leads' => ['nullable', 'integer'],
            'call_duration' => ['nullable', 'string'],
            'report_date' => ['nullable', 'date'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('dialed_from_assigned_number_id')) {
            $this->merge([
                'dialed_from_assigned_number_id' => AgentAssignedNumber::where('uuid', $this->input('dialed_from_assigned_number_id'))->value('id')
            ]);
        }
    }
}