<?php

namespace App\Http\Requests;

use App\Models\EquipmentModel;
use App\Models\ESignTemplate;
use App\Models\Lease;
use App\Models\Meeting;
use App\Models\MerchantServiceProvider;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusAndMeetingRequest extends FormRequest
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
        $statusId = $this->input('status_id');
        
        // Resolve actual status name
        $statusName = null;
        if ($statusId) {
            $statusModel =  Status::where('id', $statusId)->first();
            $statusName = strtolower($statusModel->name);
        }
        
        // 🔸 Common rules (always required)
        $rules = [
            'status_id'   => ['required', 'exists:statuses,id'],
            'template_id'   => ['nullable', 'exists:e_sign_templates,id'],
            'equipment_model_id'   => ['nullable', 'exists:equipment_models,id'],
            'lease_id'   => ['nullable', 'exists:leases,id'],
            'merchant_service_provider_id'   => ['nullable', 'exists:merchant_service_providers,id'],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['exists:users,id'],
            'meeting_id'   => ['nullable', 'exists:meetings,id'],
            'description' => ['nullable', 'string'],
        ];

        // 🔹 Add meeting-specific validation if status is “meeting”
        if ($statusName === 'meeting') {
            $rules = array_merge($rules, [
                'time_zone'   => ['required', 'string'],
                'start_date_time' => ['required', 'date', 'date_format:Y-m-d\TH:i'],
                'end_date_time'   => ['required', 'date', 'date_format:Y-m-d\TH:i', 'after_or_equal:start_date_time'],
            ]);
        } else {
            // Non-meeting: status log requires a date
            $rules['date'] = ['required', 'date'];
        }

        return $rules;
    }

    public function prepareForValidation()
    {
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }

        if ($this->has('meeting_id')) {
            $this->merge([
                'meeting_id' => Meeting::where('uuid', $this->input('meeting_id'))->value('id')
            ]);
        }

        if ($this->has('lease_id')) {
            $this->merge([
                'lease_id' => Lease::where('uuid', $this->input('lease_id'))->value('id')
            ]);
        }

        if ($this->has('merchant_service_provider_id')) {
            $this->merge([
                'merchant_service_provider_id' => MerchantServiceProvider::where('uuid', $this->input('merchant_service_provider_id'))->value('id')
            ]);
        }

        if ($this->has('equipment_model_id')) {
            $this->merge([
                'equipment_model_id' => EquipmentModel::where('uuid', $this->input('equipment_model_id'))->value('id')
            ]);
        }
        
        if ($this->has('template_id')) {
            $this->merge([
                'template_id' => ESignTemplate::where('uuid', $this->input('template_id'))->value('id')
            ]);
        }
        
        if ($this->has('assignees')) {
            $ids = User::whereIn('uuid', (array) $this->input('assignees'))
                ->pluck('id')
                ->toArray();

            $this->merge([
                'assignees' => $ids
            ]);
        }
    }
}