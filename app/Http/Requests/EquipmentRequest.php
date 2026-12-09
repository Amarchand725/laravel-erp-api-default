<?php

namespace App\Http\Requests;

use App\Models\Dba;
use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use App\Models\Manufacturer;
use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class EquipmentRequest extends FormRequest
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
            'sku_number' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'dba_id' => ['required', 'exists:dbas,id'],

            // Either existing id OR new field must exist
            'equipment_type_id' => ['nullable', 'exists:equipment_types,id', 'required_without:new_fields.equipment_type'],
            'equipment_model_id' => ['nullable', 'exists:equipment_models,id', 'required_without:new_fields.equipment_model'],
            'manufacturer_id' => ['nullable', 'exists:manufacturers,id', 'required_without:new_fields.manufacturer'],

            'status_id' => ['required', 'exists:statuses,id'],
            'new_fields.equipment_type' => ['nullable', 'string', 'required_without:equipment_type_id'],
            'new_fields.equipment_model' => ['nullable', 'string', 'required_without:equipment_model_id'],
            'new_fields.manufacturer' => ['nullable', 'string', 'required_without:manufacturer_id'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }

        if ($this->has('dba_id')) {
            $this->merge([
                'dba_id' => Dba::where('uuid', $this->input('dba_id'))->value('id')
            ]);
        }
        
        if ($this->has('equipment_type_id')) {
            $this->merge([
                'equipment_type_id' => EquipmentType::where('uuid', $this->input('equipment_type_id'))->value('id')
            ]);
        }

        if ($this->has('equipment_model_id')) {
            $this->merge([
                'equipment_model_id' => EquipmentModel::where('uuid', $this->input('equipment_model_id'))->value('id')
            ]);
        }
        
        if ($this->has('manufacturer_id')) {
            $this->merge([
                'manufacturer_id' => Manufacturer::where('uuid', $this->input('manufacturer_id'))->value('id')
            ]);
        }
    }
}