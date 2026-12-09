<?php

namespace App\Http\Requests;

use App\Models\BusinessCategory;
use App\Models\State;
use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ImportBusinessRequest extends FormRequest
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
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            return [
                'status_id' => ['required', 'exists:statuses,id'],
                'state_id' => ['required', 'exists:states,id'],
                'business_category_id' => ['required', 'exists:business_categories,id'],
                'name' => ['required', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:20'],
                'address' => ['nullable', 'string', 'max:500'],
            ];
        }
        
        return [
            'files' => ['required', 'array', 'min:1'],

            'files.*' => [
                'required',
                'file',
                'mimes:xlsx',
                'max:10240', // 10 MB per file
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'files.required' => 'Please select at least one file.',
            'files.array' => 'Files must be uploaded as an array.',
            'files.*.required' => 'Each file is required.',
            'files.*.mimes' => 'Only XLSX files are allowed.',
            'files.*.max' => 'Each file must not exceed 10 MB.',
        ];
    }

    public function prepareForValidation()
    {   
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }
        
        if ($this->has('state_id')) {
            $this->merge([
                'state_id' => State::where('uuid', $this->input('state_id'))->value('id')
            ]);
        }

        if ($this->has('business_category_id')) {
            $this->merge([
                'business_category_id' => BusinessCategory::where('uuid', $this->input('business_category_id'))->value('id')
            ]);
        }
    }
}