<?php

namespace App\Http\Requests;

use App\Models\Lead;
use App\Models\LeadQCLog;
use Illuminate\Support\Str;
use App\Rules\ValidateModelRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // return Auth::check();
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $modelType = $this->input('model_type');
        $modelClass = "\\App\\Models\\{$modelType}";

        if (! class_exists($modelClass)) {
            throw new \Exception("Model {$modelClass} does not exist.");
        }

        $model = new $modelClass;

        $table = $model->getTable();
        $table = Str::lower($table);
        $column = Str::isUuid($this->input('model_id')) ? 'uuid' : 'id';

        return [
            'from' => ['nullable', 'string'],
            'file' => [
                Rule::requiredIf(function () {
                    return $this->input('from') !== 'customer'
                        && $this->input('status') != 3;
                }),
                'nullable',
                'file',
                'mimes:jpg,jpeg,svg,webp,png,pdf,doc,docx,xls,xlsx,csv,mp3,wav,ogg,m4a,webm,mp4',
                'max:204800'
            ],
            'model_type' => ['nullable', 'string',new ValidateModelRule()],
            'model_id' => ['nullable', 'exists:'.$table.','.$column],
            'disk' => ['nullable', 'in:s3,nyc3,public'], // FIXED
            'comment' => ['nullable', 'string'],
            'file_title' => ['nullable', 'string'],
            'status' => ['nullable', 'integer'],
        ];
    }
}
