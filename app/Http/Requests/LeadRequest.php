<?php

namespace App\Http\Requests;

use App\Models\Brand;
use App\Models\Country;
use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use App\Models\Lease;
use App\Models\Manufacturer;
use App\Models\MerchantServiceProvider;
use App\Models\Source;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeadRequest extends FormRequest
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
        $liveTransferStatusId = Status::where('name', 'Live Transfer')->value('id');
        return [
            'source_id' => ['required', 'exists:sources,id'],
            'brand_id' => ['required', 'exists:brands,id'],
            'country_id' => ['required', 'exists:countries,id'],
            'status_id' => ['required', 'exists:statuses,id'],
            'assignees' => [
                Rule::requiredIf(fn () => (int) $this->status_id === (int) $liveTransferStatusId),
                'array',
                'min:1',
            ],

            'assignees.*' => ['nullable', 'exists:users,id'],
            'follow_up_date_time' => ['nullable', 'date', 'date_format:Y-m-d\TH:i'],
            'dba_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [ 'required', 'email'],
            'phone' => [ 'nullable', 'string'],
            'address' => ['nullable', 'required'],
            'description' => [ 'nullable'],
            'initiate_deal' => [ 'nullable', 'boolean'],

            'dba' => ['sometimes','array'],
            'dba.submission_date' => ['nullable', 'date'],
            'dba.phone' => ['nullable', 'string'],
            'dba.monthly_lease' => ['nullable', 'string'],
            'dba.is_bundled' => ['nullable', 'boolean'],
            'dba.processing_offered' => ['nullable', 'string'],
            'dba.monthly_volume' => ['nullable', 'string'],
            'dba.highest_ticket' => ['nullable', 'string'],
            'dba.average_ticket' => ['nullable', 'string'],
            'dba.additional_note' => ['nullable', 'string'],
            'dba.fns_number_for_ebt' => ['nullable', 'string'],
            'dba.address' => ['nullable', 'string', 'max:255'],    
            'dba.ein' => ['nullable', 'string'],
            'dba.ssn' => ['nullable', 'string'],
            'dba.terms_accepted' => ['nullable', 'string'],

            // ---------------- LEGAL ADDRESS ----------------
            'legal_information' => ['sometimes','array'],
            'legal_information.name' => ['nullable', 'string', 'max:255'],
            'legal_information.phone' => ['nullable', 'string', 'max:255'],
            'legal_information.address' => ['nullable', 'string', 'max:255'],
            'legal_information.email' => ['nullable', 'string', 'max:255'],

            'merchant' => ['sometimes','array'],
            'merchant.federal_tax_id' => ['nullable'],
            'merchant.business_years' => ['nullable'],
            'merchant.business_months' => ['nullable', 'integer', 'between:1,12'],
            'merchant.business_category' => ['nullable', 'string', 'max:100'],
            'merchant.avg_month_sales' => ['nullable', 'numeric'],
            
            // ---------------- BANK ACCOUNT ----------------
            'bank_account' => ['sometimes','array'],
            'bank_account.bank_name' => ['nullable', 'string', 'max:191'],
            'bank_account.routing_number' => ['nullable', 'string', 'max:100'],
            'bank_account.account_number' => ['nullable', 'string', 'max:100'],

            'equipment' => ['sometimes','array'],
            'equipment.*.equipment_type_id' => ['nullable', 'exists:equipment_types,id'],
            'equipment.*.manufacturer_id' => ['nullable', 'exists:manufacturers,id'],
            'equipment.*.equipment_model_id' => ['nullable', 'exists:equipment_models,id'],
            'equipment.*.lease_id' => ['nullable', 'exists:leases,id'],
            'equipment.*.merchant_service_provider_id' => ['nullable', 'exists:merchant_service_providers,id'],

            'offer_services' => ['sometimes','array'],
            'offer_services.*.service_content' => ['nullable', 'string'],

            'attachments' => ['sometimes','array'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }

        if ($this->has('source_id')) {
            $this->merge([
                'source_id' => Source::where('uuid', $this->input('source_id'))->value('id')
            ]);
        }

        if ($this->has('brand_id')) {
            $this->merge([
                'brand_id' => Brand::where('uuid', $this->input('brand_id'))->value('id')
            ]);
        }
        
        if ($this->has('country_id')) {
            $this->merge([
                'country_id' => Country::where('uuid', $this->input('country_id'))->value('id')
            ]);
        }

        if ($this->has('assignee_id')) {
            $this->merge([
                'assignee_id' => User::where('uuid', $this->input('assignee_id'))->value('id')
            ]);
        }

        if ($this->has('assignees')) {
            $assignees = collect($this->input('assignees'))->map(function ($assigneeUuid) {
                return User::where('uuid', $assigneeUuid)->value('id');
            })->filter()->values()->all(); // filter() removes nulls if UUID not found

            $this->merge(['assignees' => $assignees]);
        }

        if ($this->filled('equipment')) {
            $equipment = collect($this->input('equipment'))->map(function ($attr) {
                if (!empty($attr['equipment_type_id'])) {
                    $attr['equipment_type_id'] = EquipmentType::where('uuid', $attr['equipment_type_id'])->value('id');
                }
                if (!empty($attr['manufacturer_id'])) {
                    $attr['manufacturer_id'] = Manufacturer::where('uuid', $attr['manufacturer_id'])->value('id');
                }
                if (!empty($attr['equipment_model_id'])) {
                    $attr['equipment_model_id'] = EquipmentModel::where('uuid', $attr['equipment_model_id'])->value('id');
                }
                if (!empty($attr['lease_id'])) {
                    $attr['lease_id'] = Lease::where('uuid', $attr['lease_id'])->value('id');
                }
                if (!empty($attr['merchant_service_provider_id'])) {
                    $attr['merchant_service_provider_id'] = MerchantServiceProvider::where('uuid', $attr['merchant_service_provider_id'])->value('id');
                }
                return $attr;   
            })->toArray();
            
            $this->merge(['equipment' => $equipment]);
        }

        $this->merge([
            'dba' => $this->input('dba', []),
            'legal_information' => $this->input('legal_information', []),
            'merchant' => $this->input('merchant', []),
            'bank_account' => $this->input('bank_account', []),
        ]);
    }
}