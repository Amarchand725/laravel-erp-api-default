<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class IndexMethodRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'search' => ['nullable', $min1 = 'min:1', 'string'],
            'sort_by' => ['nullable', $min1, 'string'],
            'sort_direction' => ['nullable', 'string', 'in:asc,desc'],
            'per_page' => ['nullable', $min1, 'integer'],
            'page' => ['nullable', 'integer'],
            'paginate' => ['nullable', 'boolean'],
            'filters' => ['nullable', 'array'],
            'filters.*' => ['nullable'],
            'trashed' => ['nullable', 'string', 'in:with,without,only'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'date_field' => ['nullable', 'string'],
            'relations' => ['nullable', 'array'],
            'relations.*' => ['nullable', 'string'],
            'conditions' => ['nullable', 'array'],
            'conditions.*' => ['nullable', 'string'],
        ];

        // Add dynamic validation for morphological relations
        $this->addMorphRelationValidation($rules);

        return $rules;
    }

    /**
     * Add validation rules for morphological relations
     */
    private function addMorphRelationValidation(array &$rules): void
    {
        if (!$this->has('filters') || !is_array($this->filters)) {
            return;
        }

        $morphMap = Relation::morphMap();
        $morphTypes = array_keys($morphMap);

        foreach (array_keys($this->filters) as $key) {
            if (Str::endsWith($key, '_id')) {
                $typeKey = Str::replaceLast('_id', '_type', $key);

                // If there's a corresponding _type field, add validation for morphological relation
                if (isset($this->filters[$typeKey])) {
                    $rules["filters.{$typeKey}"] = ['required', 'string', 'in:' . implode(',', $morphTypes)];
                    $rules["filters.{$key}"] = ['required', function ($attribute, $value, $fail) use ($typeKey) {
                        $this->validateMorphRelation($attribute, $value, $fail, $typeKey);
                    }];
                }
            }
        }
    }

    /**
     * Validate morphological relation
     */
    private function validateMorphRelation(string $attribute, mixed $value, \Closure $fail, string $typeKey): void
    {
        $entityType = $this->input("filters.{$typeKey}");

        if (!$entityType) {
            $fail("The {$typeKey} field is required when {$attribute} is present.");
            return;
        }

        $morphMap = Relation::morphMap();
        if (!isset($morphMap[$entityType])) {
            $fail("The selected {$typeKey} is invalid.");
            return;
        }

        $modelClass = $morphMap[$entityType];

        // Check if value is UUID or integer ID
        if (is_string($value) && $this->isUuid($value)) {
            // Validate UUID exists
            if (!$modelClass::where('uuid', $value)->exists()) {
                $fail("The selected {$attribute} is invalid for type {$entityType}.");
            }
        } elseif (is_numeric($value)) {
            // Validate ID exists
            if (!$modelClass::where('id', $value)->exists()) {
                $fail("The selected {$attribute} is invalid for type {$entityType}.");
            }
        } else {
            $fail("The {$attribute} must be a valid UUID or integer ID.");
        }
    }

    public function prepareForValidation()
    {
        $this->prepareDateFilters();
        $this->prepareUuidFilters();
    }

    /**
     * Prepare date filters by adding time components
     */
    private function prepareDateFilters(): void
    {
        if ($this->has('date_from')) {
            $this->merge(['date_from' => $this->date_from . ' 00:00:00']);
        }
        if ($this->has('date_to')) {
            $this->merge(['date_to' => $this->date_to . ' 23:59:59']);
        }
    }

    /**
     * Convert UUID filters to integer IDs dynamically
     */
    private function prepareUuidFilters(): void
    {
        if (!$this->has('filters') || !is_array($this->filters)) {
            return;
        }

        $filters = $this->filters;
        $morphMap = Relation::morphMap();

        foreach ($filters as $key => $value) {
            if ($this->shouldConvertUuidFilter($key, $value)) {
                $convertedId = $this->convertUuidToId($key, $value, $filters, $morphMap);
                if ($convertedId) {
                    $filters[$key] = $convertedId;
                }
            }
        }

        $this->merge(['filters' => $filters]);
    }

    /**
     * Check if a filter should be converted from UUID to ID
     */
    private function shouldConvertUuidFilter(string $key, mixed $value): bool
    {
        return Str::endsWith($key, '_id') && is_string($value) && $this->isUuid($value);
    }

    /**
     * Convert UUID to ID based on whether it's a morphological or regular relation
     */
    private function convertUuidToId(string $key, string $uuid, array $filters, array $morphMap): ?int
    {
        $typeKey = Str::replaceLast('_id', '_type', $key);

        if (isset($filters[$typeKey])) {
            // Morphological relation
            return $this->convertMorphUuidToId($uuid, $filters[$typeKey], $morphMap);
        }

        // Regular relation
        return $this->convertRegularUuidToId($key, $uuid, $morphMap);
    }

    /**
     * Convert UUID to ID for morphological relations
     */
    private function convertMorphUuidToId(string $uuid, string $entityType, array $morphMap): ?int
    {
        if (!isset($morphMap[$entityType])) {
            return null;
        }

        $modelClass = $morphMap[$entityType];
        return $modelClass::where('uuid', $uuid)->value('id');
    }

    /**
     * Convert UUID to ID for regular relations
     */
    private function convertRegularUuidToId(string $key, string $uuid, array $morphMap): ?int
    {
        $modelName = Str::studly(Str::replaceLast('_id', '', $key));

        if (!isset($morphMap[$modelName])) {
            return null;
        }

        $modelClass = $morphMap[$modelName];
        return $modelClass::where('uuid', $uuid)->value('id');
    }

    /**
     * Check if a string is a valid UUID format
     *
     * @param string $uuid
     * @return bool
     */
    private function isUuid(string $uuid): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid) === 1;
    }
}
