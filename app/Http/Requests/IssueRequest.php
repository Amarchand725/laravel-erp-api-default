<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class IssueRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable'],
            'model_type' => ['required', 'string'],
            'model_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    $modelClass = 'App\\Models\\' . $this->input('model_type');

                    if (!class_exists($modelClass) || !is_subclass_of($modelClass, Model::class)) {
                        return $fail('Invalid model type provided.');
                    }

                    if (!$modelClass::where('id', $value)->exists()) {
                        return $fail("The selected {$attribute} does not exist in {$modelClass}.");
                    }
                },
            ],
        ];
    }

    protected function prepareForValidation()
    {
        if ($this->has('model_id') && $this->has('model_type')) {

            // Assume all models are in App\Models namespace
            $modelClass = 'App\\Models\\' . $this->input('model_type');

            // Check if class exists and is an Eloquent model
            if (!class_exists($modelClass) || !is_subclass_of($modelClass, Model::class)) {
                return; // validation will fail on invalid type
            }

            // Convert UUID to numeric ID
            $id = $modelClass::where('uuid', $this->input('model_id'))->value('id');

            // Merge numeric ID and full class name for validation
            $this->merge([
                'model_id'   => $id,
            ]);
        }
    }
}