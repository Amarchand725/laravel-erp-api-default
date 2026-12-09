<?php

namespace App\Http\Requests;

use App\Models\ESignTemplate;
use App\Models\Lead;
use App\Models\Status;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;

class ESignContractRequest extends FormRequest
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
            'lead_id' => ['required', 'exists:leads,id'],
            'template_id' => ['required', 'exists:e_sign_templates,id'],
            'signer_api_id' => ['nullable'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('lead_id')) {
            $this->merge([
                'lead_id' => Lead::where('uuid', $this->input('lead_id'))->value('id')
            ]);
        }
        if ($this->has('template_id')) {
            $this->merge([
                'template_id' => ESignTemplate::where('uuid', $this->input('template_id'))->value('id')
            ]);
        }
    }
}