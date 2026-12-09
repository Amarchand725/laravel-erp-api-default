<?php

namespace App\QueryBuilder;

use Illuminate\Database\Eloquent\Builder;
use App\DTOs\RequestParams;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class QueryBuilder
{
    protected Builder $query;
    protected RequestParams $params;

    public function __construct(Builder $query, RequestParams $params)
    {
        $this->query = $query;
        $this->params = $params;
    }

    public function apply(): Builder
    {
        return $this
            ->applyRelations()
            ->applyConditions()
            ->applyFilters()
            ->applyDateFilters()
            ->applyTrashedFilter()
            ->applySearch()
            ->applySorting()
            ->getQuery();
    }

    protected function applyRelations(): self
    {
        if (!empty($this->params->relations)) {
            $this->query->with($this->params->relations);
        }
        return $this;
    }

    protected function applyConditions(): self
    {
        if (!empty($this->params->conditions)) {
            foreach ($this->params->conditions as $field => $value) {
                if (is_array($value)) {
                    $this->query->whereIn($field, $value);
                } else {
                    $this->query->where($field, $value);
                }
            }
        }
        return $this;
    }

    protected function applyFilters(): self
    {
        if (empty($this->params->filters)) {
            return $this;
        }

        $model = $this->query->getModel();
        $modelColumns = $this->getModelColumns($model);

        foreach ($this->params->filters as $field => $value) {
            if ($value === null) {
                continue;
            }

            // Direct column filter
            if (in_array($field, $modelColumns)) {
                $this->applyDirectFilter($field, $value);
            } else {
                // Relation filter
                $this->applyRelationFilter($field, $value);
            }
        }

        return $this;
    }

    /**
     * Apply direct column filter
     */
    protected function applyDirectFilter(string $field, $value): void
    {
        if (is_array($value)) {
            $this->query->whereIn($field, $value);
        } else {
            $this->query->where($field, $value);
        }
    }

    /**
     * Get model columns efficiently
     */
    protected function getModelColumns($model): array
    {
        if (property_exists($model, 'fillable') && !empty($model->getFillable())) {
            return $model->getFillable();
        }

        if (method_exists($model, 'getColumns')) {
            return $model->getColumns();
        }

        return Schema::getColumnListing($model->getTable());
    }

    /**
     * Apply filter for relation fields (OPTIMIZED)
     */
    protected function applyRelationFilter(string $field, $value): void
    {
        $model = $this->query->getModel();
        $relationName = $this->extractRelationName($field);

        if (!$relationName) {
            // No relation found, apply directly
            $this->applyDirectFilter($field, $value);
            return;
        }

        // Check if relation method exists
        $relationMethod = $this->findRelationMethod($model, $relationName);

        if (!$relationMethod) {
            // No relation method found, apply directly
            $this->applyDirectFilter($field, $value);
            return;
        }

        // Get related model and table
        try {
            $relation = $model->{$relationMethod}();
            $relatedModel = $relation->getRelated();
            $relatedTable = $relatedModel->getTable();

            // Process values (UUID conversion if needed)
            $processedValues = $this->processFilterValues($value, get_class($relatedModel));

            // Apply whereHas with qualified column
            $this->applyWhereHasFilter($relationMethod, $relatedTable, $processedValues);

        } catch (\Exception) {
            // Fallback to direct filter
            $this->applyDirectFilter($field, $value);
        }
    }

    /**
     * Extract relation name from field
     */
    protected function extractRelationName(string $field): ?string
    {
        // For fields ending with _id (e.g., company_id -> company)
        if (Str::endsWith($field, '_id')) {
            return Str::beforeLast($field, '_id');
        }

        // For direct field names (e.g., company)
        return $field;
    }

    /**
     * Find the actual relation method name on the model
     */
    protected function findRelationMethod($model, string $relationName): ?string
    {
        // Try singular form first
        if (method_exists($model, $relationName)) {
            return $relationName;
        }

        // Try plural form
        $pluralForm = Str::plural($relationName);
        if (method_exists($model, $pluralForm)) {
            return $pluralForm;
        }

        return null;
    }

    /**
     * Apply whereHas filter with qualified column (NO DUPLICATION)
     */
    protected function applyWhereHasFilter(string $relationMethod, string $relatedTable, $values): void
    {
        $qualifiedColumn = "{$relatedTable}.id";

        if (is_array($values)) {
            $this->query->whereHas($relationMethod, function ($query) use ($qualifiedColumn, $values) {
                $query->whereIn($qualifiedColumn, $values);
            });
        } else {
            $this->query->whereHas($relationMethod, function ($query) use ($qualifiedColumn, $values) {
                $query->where($qualifiedColumn, $values);
            });
        }
    }

    /**
     * Process filter values to handle UUIDs (OPTIMIZED)
     */
    protected function processFilterValues($value, string $relatedModelClass): mixed
    {
        if (is_array($value)) {
            return $this->processArrayValues($value, $relatedModelClass);
        }

        return $this->processSingleValue($value, $relatedModelClass);
    }

    /**
     * Process array of values - batch UUID conversion
     */
    protected function processArrayValues(array $values, string $relatedModelClass): array
    {
        // Separate UUIDs from non-UUIDs
        $uuidValues = [];
        $nonUuidValues = [];

        foreach ($values as $item) {
            if (is_string($item) && $this->isUuid($item)) {
                $uuidValues[] = $item;
            } else {
                $nonUuidValues[] = $item;
            }
        }

        // No UUIDs? Return original
        if (empty($uuidValues)) {
            return $values;
        }

        // Batch convert UUIDs to IDs (single query)
        $idMap = $relatedModelClass::whereIn('uuid', $uuidValues)
            ->pluck('id', 'uuid')
            ->toArray();

        // Merge results
        $result = $nonUuidValues;
        foreach ($uuidValues as $uuid) {
            if (isset($idMap[$uuid])) {
                $result[] = $idMap[$uuid];
            }
        }

        return $result;
    }

    /**
     * Process single value - UUID conversion
     */
    protected function processSingleValue($value, string $relatedModelClass)
    {
        if (!is_string($value) || !$this->isUuid($value)) {
            return $value;
        }

        // Convert UUID to ID
        $model = $relatedModelClass::where('uuid', $value)->first();
        return $model ? $model->id : $value;
    }

    /**
     * Check if string is valid UUID
     */
    protected function isUuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }

    protected function applyDateFilters(): self
    {
        if ($this->params->dateFrom) {
            $this->query->where($this->params->dateField, '>=', $this->params->dateFrom);
        }

        if ($this->params->dateTo) {
            $this->query->where($this->params->dateField, '<=', $this->params->dateTo);
        }
        return $this;
    }

    protected function applyTrashedFilter(): self
    {
        if (method_exists($this->query->getModel(), 'trashed')) {
            if ($this->params->trashed === RequestParams::TRASHED_WITH) {
                $this->query->withTrashed();
            } elseif ($this->params->trashed === RequestParams::TRASHED_ONLY) {
                $this->query->onlyTrashed();
            }
        }
        return $this;
    }

    protected function applySearch(): self
    {
        if ($this->params->search && $this->params->searchCallback) {
            $this->query->where(function ($query) {
                call_user_func($this->params->searchCallback, $query, $this->params->search);
            });
        }
        return $this;
    }

    protected function applySorting(): self
    {
        $modelColumn = $this->query->getModel()->getTable() . '.' . $this->params->orderBy;
        $this->query->orderBy($modelColumn, $this->params->orderDirection);
        return $this;
    }

    protected function getQuery(): Builder
    {
        return $this->query;
    }
}
