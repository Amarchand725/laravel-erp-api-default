<?php

namespace App\Http\Requests;

use App\Models\Currency;
use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CompanyRequest extends FormRequest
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
            'status_id' => ['required', 'exists:statuses,id'],
            'currency_id' => ['required', 'exists:currencies,id'],
            'name' => ['required', 'string', 'max:255', Rule::unique('companies')->ignore($this->route('company'))],
            'slug' => ['nullable', 'string', 'max:255'],
            'logo'     => ['nullable', 'image'],
            'email' => ['nullable', 'string', 'max:255'],
            'email_forward' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'invoice_url' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }

        if ($this->has('currency_id')) {
            $this->merge([
                'currency_id' => Currency::where('uuid', $this->input('currency_id'))->value('id')
            ]);
        }
    }
}