<?php

namespace App\Http\Requests;

use App\Models\Dba;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class MerchantEquipmentRequest extends FormRequest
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
            'dba_id'=> ['required', 'exists:dbas,id'],
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'paginate' => ['required', 'boolean'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('dba_id')) {
            $this->merge([
                'dba_id' => Dba::where('uuid', $this->input('dba_id'))->value('id')
            ]);
        }
    }
}