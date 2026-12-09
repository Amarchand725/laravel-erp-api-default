<?php

namespace App\Repositories\Eloquents;

use App\Models\Dba;
use App\Models\DbaOwner;
use App\Models\Equipment;
use App\Models\Attachment;
use App\Http\Resources\DbaResource;
use App\Models\AttributeType;
use App\Models\Status;
use App\Traits\HasCustomFilterTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Repositories\Eloquents\BaseRepository;
use App\Repositories\Contracts\DbaRepositoryContract;
use Illuminate\Support\Str;

class DbaRepository extends BaseRepository implements DbaRepositoryContract
{
    use HasCustomFilterTrait;
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Dba $model)
    {
        parent::__construct($model, DbaResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload['dba']);
        $model->save();

        $model->users()->attach(auth()->id());

        if (!empty($payload['legal_information'])) {
            $model->legalInformation()->create($payload['legal_information']);
        }

        // ✅ MANUAL DBA Logs
        $logStatues['status_id'] = $model->status_id;
        $logStatues['assignee_id'] = $model->user->id ?? null;
        $logStatues['model_id'] = $model->id;
        $logStatues['model_type'] = $model->getMorphClass();

        $log = $model->statusLogs()->firstOrNew();
        $log->toFill($logStatues);
        $log->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function showModel(Model $model, array $relations = [], bool $isResource = true, bool $withPreviousRecord = false)
    {
        $model->load(array_merge($this->defaultRelations, $relations));
        $attributeType = AttributeType::with(['attributes' => function ($q) use ($model) {
            $q->with(['attributeValue' => function ($q) use ($model) {
                $q->where('dba_id', $model->id);
            }]);
        }])->get();
        $model->unsetRelation('attributes');

        $attribute_types = $attributeType;
        $previous_log   = [];
        
        if ($withPreviousRecord) {
            $previousRecord = null;
            
            if (!empty($model->ssn)) {
                $previousRecord = $model->newQuery()
                    ->with([
                        'equipments' => function ($q) {
                            $q->with([
                                'equipmentType',
                                'manufacturer',
                                'equipmentModel',
                                'equipmentLastLog.status',
                            ]);
                        }
                    ])
                    ->where('ssn', $model->ssn)
                    ->where('id', '<', $model->id)
                    ->orderByDesc('id')
                    ->get();
            }
            
            $previous_log   = $previousRecord;
        }
        
        $resource = $this->resource::make($model)
            ->additional([
                'attribute_types'  => $attribute_types,      
                'previous_log'     => $previous_log ?: [],
            ]);

        return $resource;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        if (!empty($payload['dba'])) {
            $model->toFill($payload['dba']);
            $model->save();
        }

        if (!empty($payload['legal_information'])) {
            $leg = $model->legalInformation()->firstOrNew();
            $leg->toFill($payload['legal_information']);
            $leg->save();
        }

        if (!empty($payload['merchant'])) {
            $merchant = $model->merchant()->firstOrNew();
            $merchant->toFill($payload['merchant']);
            $merchant->save();
        }

        if (!empty($payload['bank_account'])) {
            $bank = $model->bankAccount()->firstOrNew();
            $bank->toFill($payload['bank_account']);
            $bank->save();
        }

        if (!empty($payload['principals'])) {
            $this->syncHasMany($model->dbaOwners(), $payload['principals'], DbaOwner::class);
        }

        if (!empty($payload['equipment'])) {
            foreach ($payload['equipment'] as &$equipment) {
                $ifNotFound = Equipment::where('dba_id', $model->id)->first();
                if(empty($ifNotFound)){
                    do {
                        $trackingId = random_int(100000, 999999); // generates a 6-digit number
                    } while (Equipment::where('tracking_id', $trackingId)->exists());

                    $equipment['tracking_id'] = $trackingId;
                }

                $equipment['tracking_status_id'] = $equipment['tracking_status_id']
                    ?? Status::where('model', 'Equipment')
                        ->where('name', 'Pending')
                        ->value('id');

                $equipment['activation_status_id'] = $equipment['activation_status_id']
                    ?? Status::where('model', 'Equipment')
                        ->where('name', 'Not Activated')
                        ->value('id');
            }
            
            $this->syncHasMany($model->equipments(), $payload['equipment'], Equipment::class);
        }

        if (!empty($payload['attributes'])) {
            $syncData = collect($payload['attributes'])
                ->mapWithKeys(fn($attr) => [
                    $attr['attribute_id'] => ['value' => $attr['value']]
                ])->toArray();

            $model->attributes()->sync($syncData);
        }

        if (!empty($payload['attachments'])) {
            Attachment::whereIn('uuid', $payload['attachments'])
                ->update([
                    'model_id' => $model->lead_id,
                    'model_type' => 'Lead' //$model->getMorphClass(),
                ]);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function syncHasMany($relation, $items, $relatedModelClass)
    {
        // Map UUID → ID for existing related records
        $existing = $relation->get()->pluck('id')->toArray();
        $processedUuids = [];
        
        foreach ($items as $item) {
            $id = $item['id'] ?? null;
            unset($item['id']); // we never update UUID
            
            if ($id && in_array($id, $existing)) {
                // ✅ Existing record — update
                $relationModel = $relatedModelClass::find($id);

                if ($relationModel) {
                    $relationModel->fill($item);
                    $relationModel->save();

                    $processedUuids[] = $id;
                }
            } else {
                // ✅ New record — create
                $relationModel = $relation->create($item);
                $processedUuids[] = $relationModel->id;
            }

            // ✅ MANUAL Equipment Logs
            if($relatedModelClass == 'App\Models\Equipment'){
                $statusId = Status::where('model', 'Equipment')
                            ->where('name', 'Pending')
                            ->value('id'); // returns id directly

                $equipmentLogData = [
                    'author_id' => auth()->id(),
                    'equipment_id' => $relationModel->id,
                    'status_id' => $statusId,
                    'note' => null,
                ];
                
                // Create a new EquipmentLog every time
                $relationModel->equipmentLogs()->create($equipmentLogData);
            }
        }

        $relation->whereNotIn('id', $processedUuids)->delete();
    }


    /**
     * Get search callback for Dba model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        };
    }

    /**
     * Apply role-based filter for DBAs
     */
    protected function applyCustomFilters($query): Builder
    {
        $auth = Auth::user();
        
        if($auth->hasRole('Customer')){
            $query->where('lead_id', $auth?->lead_id);
        }else if (!$auth->hasRole('Admin')) {
            // Fetch team member IDs
            $teams = $auth->teams()->with('members')->get();
            $userIds = $teams->pluck('members.*.id')->flatten()->toArray();

            // Always include the authenticated user too
            $userIds[] = $auth->id;

            // Remove duplicates
            $userIds = array_unique($userIds);

            // 🔵 Regular user → show DBAs linked to self or team members
            $query->whereHas('users', function ($q) use ($userIds) {
                $q->whereIn('users.id', $userIds);
            });
        }

        // -----------------------------
        // status + date filters
        // -----------------------------

        $status   = request('status');

        $statusId = null;

        if ($status) {
            $statusId = Status::where('model', 'Dba')
                ->where('name', $status)
                ->value('id');
        }
        if ($statusId) {
            $query->whereHas('lastStatusLog', function ($q) use ($status, $statusId) {
                $q->where('status_id', $statusId);
            });
        }
        
        return $query->where('legal_info_id', null);
    }
}
