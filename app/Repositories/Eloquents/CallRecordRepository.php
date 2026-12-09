<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CallRecordResource;
use App\Models\Attachment;
use App\Models\CallRecord;
use App\Repositories\Contracts\CallRecordRepositoryContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class CallRecordRepository extends BaseRepository implements CallRecordRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(CallRecord $model)
    {
        parent::__construct($model, CallRecordResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload, ['recordings']);
        $model->save();

        if (!empty($payload['recordings'])) {
            Attachment::whereIn('uuid', $payload['recordings'])
                ->update([
                    'model_id' => $model->id,
                    'model_type' => 'CallRecord',
                ]);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['recordings']);
        $model->save();

        if (!empty($payload['recordings'])) {
            Attachment::whereIn('uuid', $payload['recordings'])
                ->update([
                    'model_id' => $model->id,
                    'model_type' => 'CallRecord',
                ]);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for CallRecord model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query->whereHas('lead');
    }
}