<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\VendorResource;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Helpers\FileUploader;
use App\Repositories\Contracts\VendorRepositoryContract;

class VendorRepository extends BaseRepository implements VendorRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Vendor $model)
    {
        parent::__construct($model, VendorResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload, ['logo_id']);
        $model->save();

        //uploading logo image
        if (isset($payload['logo_id']) && $payload['logo_id'] instanceof \Illuminate\Http\UploadedFile) {
            $model->logo_id = FileUploader::uploadFile($payload['logo_id'], $model, 'avatars', size: 64)?->id;
            $model->save();
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['logo_id']);
        $model->save();

        //uploading logo image
        if (isset($payload['logo_id']) && $payload['logo_id'] instanceof \Illuminate\Http\UploadedFile) {
            $model->logo_id = FileUploader::uploadFile($payload['logo_id'], $model, 'avatars', size: 64)?->id;
            $model->save();
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Vendor model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->where('name', 'like','%'. $search .'%')
                ->orWhere('contact_person', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}