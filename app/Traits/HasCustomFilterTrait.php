<?php

namespace App\Traits;

use App\Enum\AuthGuardEnum;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

trait HasCustomFilterTrait
{
    /**
     * Get the permission name for listing all records
     * Override this method in child repositories for custom permission names
     *
     * @return string
     */
    protected function getListAllPermission(): string
    {
        // Generate permission name based on model name
        $modelName = strtolower(class_basename($this->model));
        return "{$modelName}-list-all";
    }

    /**
     * Check if the current user has permission to list all records
     *
     * @return bool
     */
    protected function canListAll(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return $user->can($this->getListAllPermission());
    }

    /**
     * Check if user has a specific permission
     *
     * @param string $permission
     * @return bool
     */
    protected function hasPermission(string $permission): bool
    {
        $user = Auth::user();
        return $user ? $user->can($permission) : false;
    }

    /**
     * Get the current user's guard name from token abilities
     *
     * @return string|null
     */
    protected function getCurrentGuard(): ?string
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        // $adminGuard = AuthGuardEnum::ADMIN->value;
        $userGuard = AuthGuardEnum::USER->value;
        // if ($user->tokenCan('guard:'.$adminGuard)) {
        //     return $adminGuard;
        // }
        if ($user->tokenCan('guard:' . $userGuard)) {
            return $userGuard;
        }
        return null;
    }

    /**
     * Check if current user is admin
     *
     * @return bool
     */
    protected function isAdmin(): bool
    {
        return $this->getCurrentGuard() === AuthGuardEnum::USER->value;
    }

    /**
     * Check if current user is regular user
     *
     * @return bool
     */
    protected function isUser(): bool
    {
        return $this->getCurrentGuard() === AuthGuardEnum::USER->value;
    }



    /**
     * Apply author-based filtering to the query
     * This method filters records to show only those created by the current user
     *
     * @param Builder $query
     * @return Builder
     */
    protected function applyAuthorFilter(Builder $query): Builder
    {
        $user = Auth::user();
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        // Check if the model has author fields
        $model = $query->getModel();
        $table = $model->getTable();
        $schema = $model->getConnection()->getSchemaBuilder();

        if ($schema->hasColumn($table, 'author_id') && $schema->hasColumn($table, 'author_type')) {
            return $query->where('author_id', $user->id)
                        ->where('author_type', class_basename($user));
        }

        // Fallback: check for user_id or created_by
        if ($schema->hasColumn($table, 'user_id')) {
            return $query->where('user_id', $user->id);
        }

        if ($schema->hasColumn($table, 'created_by')) {
            return $query->where('created_by', $user->id);
        }

        // If no ownership fields found, return empty result for security
        return $query->whereRaw('1 = 0');
    }

    /**
     * Apply permission-based filters to the query
     * This is the main method that determines whether to show all records or filter by author
     *
     * @param Builder $query
     * @return Builder
     */
    protected function applyCustomFilters($query): Builder
    {
        // If user has permission to list all records, return unfiltered query
        if ($this->canListAll()) {
            return $query;
        }

        // Otherwise, filter by author/ownership
        return $this->applyAuthorFilter($query);
    }

    /**
     * Apply company-based filtering (useful for multi-tenant applications)
     * Override this method in child repositories if needed
     *
     * @param Builder $query
     * @return Builder
     */
    protected function applyCompanyFilter(Builder $query): Builder
    {
        $user = Auth::user();
        if (!$user || !isset($user->company_id)) {
            return $query;
        }

        $model = $query->getModel();
        $table = $model->getTable();

        if ($model->getConnection()->getSchemaBuilder()->hasColumn($table, 'company_id')) {
            return $query->where('company_id', $user->company_id);
        }

        return $query;
    }

    /**
     * Apply brand-based filtering (useful for multi-brand applications)
     * Override this method in child repositories if needed
     *
     * @param Builder $query
     * @return Builder
     */
    protected function applyBrandFilter(Builder $query): Builder
    {
        $user = Auth::user();
        if (!$user) {
            return $query;
        }

        // Check if user has assigned brands
        if (method_exists($user, 'brands')) {
            $userBrandIds = $user->brands()->pluck('id')->toArray();

            if (!empty($userBrandIds)) {
                $model = $query->getModel();
                $table = $model->getTable();

                if ($model->getConnection()->getSchemaBuilder()->hasColumn($table, 'brand_id')) {
                    return $query->whereIn('brand_id', $userBrandIds);
                }
            }
        }

        return $query;
    }
}
