<?php

namespace App\Http\Requests;

use App\Models\Dba;
use App\Models\State;
use App\Models\DbaOwner;
use App\Enum\DbaTypeEnum;
use App\Models\Attribute;
use App\Models\Equipment;
use App\Models\Manufacturer;
use App\Models\EquipmentType;
use App\Enum\BankruptTypeEnum;
use App\Models\EquipmentModel;
use App\Models\Lead;
use App\Models\Status;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Foundation\Http\FormRequest;

class DbaRequest extends FormRequest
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
        $step = $this->get('step');
        $dba = $this->route('dba');
        
        // ✅ If it's sales DBA → skip blocking validation
        if ($this->isSalesDba($dba)) {
            return [
                'dba.lead_id' => [
                    'required',
                    'exists:leads,id',
                    Rule::unique('dbas', 'lead_id')->ignore($dba?->id ?? null)
                ],
            ];
        }

        // ✅ Otherwise use full normal validation rules
        return $this->baseRules($step, $dba);
    }

    /**
     * 🔹 Returns full validation rules (used by both normal validation & warnings)
     */
    protected function baseRules($step, $dba): array
    {
        switch ($step) {
            case 'dba':
                return [
                    'dba' => ['required', 'array'],
                    'dba.lead_id' => ['required', 'exists:leads,id'],
                    'dba.state_id' => ['required', 'exists:states,id'],
                    'dba.type' => ['required', Rule::in(DbaTypeEnum::values())],
                    'dba.name' => ['required', 'string', 'max:255'],
                    'dba.email' => ['required', 'email'],
                    'dba.phone' => ['required', 'string'],
                    'dba.fax_phone' => ['nullable', 'string', 'max:255'],
                    'dba.address' => ['required', 'string', 'max:255'],
                    'dba.city' => ['required', 'string', 'max:255'],
                    'dba.status' => ['required', 'boolean'],
                    'dba.zip' => ['required', 'string', 'max:10'],
                    'dba.ein' => ['nullable', 'string'],
                    'dba.ssn' => ['nullable', 'string'],
                    'dba.terms_accepted' => ['nullable', 'boolean'],

                    'dba.submission_date' => ['nullable', 'date'],
                    'dba.monthly_volume' => ['nullable', 'string'],
                    'dba.monthly_lease' => ['nullable', 'string'],
                    'dba.is_bundled' => ['nullable', 'boolean'],
                    'dba.processing_offered' => ['nullable', 'string'],
                    'dba.highest_ticket' => ['nullable', 'string'],
                    'dba.average_ticket' => ['nullable', 'string'],
                    'dba.fns_number_for_ebt' => ['nullable', 'string'],

                    // ---------------- LEGAL ADDRESS ----------------
                    'legal_information' => ['nullable', 'array'],
                    'legal_information.name' => ['nullable', 'string', 'max:255'],
                    'legal_information.email' => ['nullable', 'string', 'max:255'],
                    'legal_information.phone' => ['nullable', 'string', 'max:255'],
                    'legal_information.fax_phone' => ['nullable', 'string', 'max:255'],
                    'legal_information.address' => ['nullable', 'string', 'max:255'],
                    'legal_information.city' => ['nullable', 'string', 'max:255'],
                    'legal_information.state_id' => ['nullable', 'exists:states,id'],
                    'legal_information.zip' => ['nullable', 'string', 'max:10'],
                    'legal_information.ssn' => ['nullable', 'string', 'max:10'],
                ];

            case 'merchant':
                return [
                    'merchant' => ['required', 'array'],
                    'merchant.federal_tax_id' => [
                        'required',
                        Rule::unique('merchants', 'federal_tax_id')->ignore($dba?->id, 'dba_id'),
                    ],
                    'merchant.no_locations' => ['nullable', 'integer', 'min:1'],
                    'merchant.business_years' => ['nullable'],
                    'merchant.business_months' => ['nullable', 'integer', 'between:1,12'],
                    'merchant.ownership_type' => [
                        'nullable',
                        Rule::in(['llc_private', 'partnership', 'corporation', 'sole_proprietorship', 'llc_public'])
                    ],
                    'merchant.business_category' => ['nullable', 'string', 'max:100'],
                    'merchant.avg_month_sales' => ['nullable', 'numeric'],
                    'merchant.business_type' => ['nullable'],
                    'merchant.business_name' => ['nullable', 'string', 'max:191'],
                    'merchant.mid_number' => ['nullable', 'string'],
                    'merchant.business_description' => ['nullable', 'string', 'max:191'],
                    'merchant.return_policy' => ['nullable', 'string', 'max:191'],
                    'merchant.delivery_days' => ['nullable', Rule::in(['0-3', '4-7', '8-14', '15-30', '30+'])],
                    'merchant.website' => ['nullable', 'string', 'max:255'],
                    'merchant.fees_category' => ['nullable', Rule::in(['Tier', 'Pass Through', 'Flat Rate', 'Other'])],

                    // ---------------- BANK ACCOUNT ----------------
                    'bank_account' => ['required', 'array'],
                    'bank_account.bank_name' => ['required', 'string', 'max:191'],
                    'bank_account.title' => ['nullable', 'string', 'max:191'],
                    'bank_account.full_name' => ['nullable', 'string', 'max:191'],
                    'bank_account.account_owner' => ['nullable', 'string', 'max:100'],
                    'bank_account.bussiness_name' => ['nullable', 'string', 'max:100'],
                    'bank_account.account_type' => ['required', 'string', 'max:100'],
                    'bank_account.routing_number' => ['nullable', 'string', 'max:100'],
                    'bank_account.account_number' => ['required', 'string', 'max:100'],
                    'bank_account.fee_deduct_other' => ['sometimes', 'boolean'],
                    'bank_account.present_transaction' => ['required', 'integer', 'between:0,100'],
                    'bank_account.moto_transaction' => ['required', 'integer', 'between:0,100'],
                    'bank_account.ecom_transaction' => ['required', 'integer', 'between:0,100'],

                    // ---------------- ATTRIBUTES ----------------
                    'attributes' => ['nullable', 'array'],
                    'attributes.*.attribute_id' => ['nullable', 'exists:attributes,id'],
                    'attributes.*.value' => ['nullable'],
                ];

            case 'principals':
                return [
                    'principals' => ['required', 'array'],
                    'principals.*.id' => ['nullable', 'exists:dba_owners,id'],
                    'principals.*.full_name' => ['nullable', 'string', 'max:255'],
                    'principals.*.email' => ['nullable', 'string', 'max:100'],
                    'principals.*.number' => ['nullable', 'string', 'max:100'],
                    'principals.*.ssn' => ['nullable', 'string', 'max:100'],
                    'principals.*.ownership_percentage' => ['nullable', 'integer', 'between:0,100'],
                    'principals.*.designation' => ['nullable', 'string', 'max:100'],
                    'principals.*.doj' => ['nullable', 'date'],
                    'principals.*.address' => ['nullable', 'string', 'max:191'],
                    'principals.*.city' => ['nullable', 'string', 'max:191'],
                    'principals.*.state' => ['nullable', 'string', 'max:191'],
                    'principals.*.zip' => ['nullable', 'string', 'max:10'],
                    'principals.*.license_no' => ['nullable', 'string', 'max:100'],
                    'principals.*.license_expiry_date' => ['nullable', 'date'],
                    'principals.*.license_state' => ['nullable', 'string', 'max:100'],
                    'principals.*.is_manager' => ['sometimes', 'boolean'],
                    'principals.*.is_authorized' => ['sometimes', 'boolean'],
                    'principals.*.bankrupt' => ['nullable', Rule::in(BankruptTypeEnum::values())],
                    'principals.*.bankrupt_date' => ['nullable', 'date'],
                    'principals.*.owners_terminated_bankcards' => ['sometimes', 'boolean'],
                ];

            case 'equipment':
                return [
                    'equipment' => ['nullable', 'array'],
                    'equipment.*.id' => ['nullable', 'exists:equipment,id'],
                    'equipment.*.equipment_type_id' => ['nullable', 'exists:attribute_types,id'],
                    'equipment.*.manufacturer_id' => ['nullable', 'exists:manufacturers,id'],
                    'equipment.*.equipment_model_id' => ['nullable', 'exists:equipment_models,id'],
                ];

            case 'attachments':
                return [
                    'attachments' => ['nullable', 'array'],
                ];

            default:
                return [];
        }
    }

     /**
     * Check if this request belongs to a "sales" DBA.
     */
    protected function isSalesDba(?Dba $dba): bool
    {
        $type = $this->input('dba.type')
            ?? $dba?->type
            ?? null;

        return $type === DbaTypeEnum::SALES->value;
    }

    /**
     * Collect soft validation warnings (used in controller).
     */
    public function getWarnings(): array
    {
        $dba = $this->route('dba');

        // Only generate warnings for sales DBA
        if (! $this->isSalesDba($dba)) {
            return [];
        }

        $rules = $this->baseRules($this->get('step'), $dba);

        $validator = Validator::make($this->all(), $rules);

        return $validator->fails() ? $validator->errors()->all() : [];
    }

    public function validated($key = null, $default = null)
    {
        // validated data for current step
        $validated = parent::validated();

        // keep all other step data if sent
        return array_merge($this->all(), $validated);
    }

    public function prepareForValidation()
    {
        if ($this->has('dba.lead_id')) {
            $this->merge([
                'dba.lead_id' => Lead::where('uuid', $this->input('dba.lead_id'))->value('id')
            ]);
        }

        // Try to get lead UUID from param or dba array
        $leadUuid = $this->query('lead_id') ?? data_get($this->input('dba'), 'lead_id');

        if ($leadUuid) {
            $leadId = Lead::where('uuid', $leadUuid)->value('id');

            if ($leadId) {
                // Get existing dba array (may be empty)
                $dba = $this->input('dba', []);
                $dba['lead_id'] = $leadId;

                // Merge it back correctly
                $this->merge([
                    'dba' => $dba,
                ]);
            }
        }

        if ($this->has('dba.state_id')) {
            $this->merge([
                'dba.state_id' => State::where('uuid', $this->input('dba.state_id'))->value('id')
            ]);
        }

        if ($this->has('dba.status_id')) {
            $this->merge([
                'dba.status_id' => Status::where('uuid', $this->input('dba.status_id'))->value('id')
            ]);
        }

        if ($this->has('legal_information.state_id')) {
            $this->merge([
                'legal_information.state_id' => State::where('uuid', $this->input('legal_information.state_id'))->value('id')
            ]);
        }

        if ($this->filled('attributes')) {
            $attributes = collect($this->input('attributes'))->map(function ($attr) {
                if (!empty($attr['attribute_id'])) {
                    $attr['attribute_id'] = Attribute::where('uuid', $attr['attribute_id'])->value('id');
                }
                return $attr;   
            })->toArray();

            $this->merge(['attributes' => $attributes]);
        }

        if ($this->filled('equipment')) {
            $equipment = collect($this->input('equipment'))->map(function ($attr) {
                if (!empty($attr['id'])) {
                    $attr['id'] = Equipment::where('uuid', $attr['id'])->value('id');
                }
                if (!empty($attr['equipment_type_id'])) {
                    $attr['equipment_type_id'] = EquipmentType::where('uuid', $attr['equipment_type_id'])->value('id');
                }
                if (!empty($attr['manufacturer_id'])) {
                    $attr['manufacturer_id'] = Manufacturer::where('uuid', $attr['manufacturer_id'])->value('id');
                }
                if (!empty($attr['equipment_model_id'])) {
                    $attr['equipment_model_id'] = EquipmentModel::where('uuid', $attr['equipment_model_id'])->value('id');
                }
                return $attr;   
            })->toArray();
            
            $this->merge(['equipment' => $equipment]);
        }

        if ($this->filled('principals')) {
            $principals = collect($this->input('principals'))->map(function ($attr) {
                if (!empty($attr['id'])) {
                    $attr['id'] = DbaOwner::where('uuid', $attr['id'])->value('id');
                }
                return $attr;   
            })->toArray();

            $this->merge(['principals' => $principals]);
        }
    }
}