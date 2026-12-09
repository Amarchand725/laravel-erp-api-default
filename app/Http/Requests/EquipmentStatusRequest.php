<?php

namespace App\Http\Requests;

use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class EquipmentStatusRequest extends FormRequest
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
            'status_id'     => ['required', 'exists:statuses,id'],
            'activation_status_id'     => ['required', 'exists:statuses,id'],
            'sku_number' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }
        if ($this->has('activation_status_id')) {
            $this->merge([
                'activation_status_id' => Status::where('uuid', $this->input('activation_status_id'))->value('id')
            ]);
        }
    }
}