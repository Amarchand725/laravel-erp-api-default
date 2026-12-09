<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use App\Models\EquipmentLog;
use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use App\Models\Manufacturer;
use App\Models\Status;
use App\Repositories\Contracts\EquipmentRepositoryContract;
use App\Traits\HasCustomFilterTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EquipmentRepository extends BaseRepository implements EquipmentRepositoryContract
{
    use HasCustomFilterTrait;

    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Equipment $model)
    {
        parent::__construct($model, EquipmentResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        // Handle new entries if typed by user
        if (!empty($payload['new_fields']['equipment_type'])) {
            $equipmentType = EquipmentType::firstOrCreate([
                'name' => $payload['new_fields']['equipment_type']
            ]);
            $payload['equipment_type_id'] = $equipmentType->id;
        }

        if (!empty($payload['new_fields']['equipment_model'])) {
            $equipmentModel = EquipmentModel::firstOrCreate([
                'name' => $payload['new_fields']['equipment_model']
            ]);
            $payload['equipment_model_id'] = $equipmentModel->id;
        }

        if (!empty($payload['new_fields']['manufacturer'])) {
            $manufacturer = Manufacturer::firstOrCreate([
                'name' => $payload['new_fields']['manufacturer']
            ]);
            $payload['manufacturer_id'] = $manufacturer->id;
        }

        // Remove new_fields from payload
        unset($payload['new_fields']);

        $ifNotFound = Equipment::where('dba_id', $payload['dba_id'])->where('sku_number', $payload['sku_number'])->first();
        
        if(empty($ifNotFound)){
            do {
                $trackingId = random_int(100000, 999999); // generates a 6-digit number
            } while (Equipment::where('tracking_id', $trackingId)->exists());

            $payload['tracking_id'] = $trackingId;
        }
        
        // Set default statuses if not already set
        $payload['tracking_status_id'] = $payload['status_id'] 
            ?? Status::where('model', 'Equipment')->where('name', 'Pending')->value('id');

        $payload['activation_status_id'] = $payload['activation_status_id'] 
            ?? Status::where('model', 'Equipment')->where('name', 'Not Activated')->value('id');
        
        $model = $this->model->make();
        $model->toFill($payload, ['status_id']);
        $model->save();
        
        // ✅ MANUAL Equipment Logs
        $logStatuses['status_id'] = $payload['status_id'];
        $logStatuses['activation_status_id'] = Status::where('model', 'Equipment')->where('Not Activated')->value('id');
        $logStatuses['author_id'] = Auth::user()->id;
        $logStatuses['equipment_id'] = $model->id;
        $logStatuses['note'] = $payload['note'];

        $log = $model->equipmentLogs()->firstOrNew();
        $log->toFill($logStatuses);
        $log->save();
        
        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        // Handle new entries if typed by user
        if (!empty($payload['new_fields']['equipment_type'])) {
            $equipmentType = EquipmentType::firstOrCreate([
                'name' => $payload['new_fields']['equipment_type']
            ]);
            $payload['equipment_type_id'] = $equipmentType->id;
        }

        if (!empty($payload['new_fields']['equipment_model'])) {
            $equipmentModel = EquipmentModel::firstOrCreate([
                'name' => $payload['new_fields']['equipment_model']
            ]);
            $payload['equipment_model_id'] = $equipmentModel->id;
        }

        if (!empty($payload['new_fields']['manufacturer'])) {
            $manufacturer = Manufacturer::firstOrCreate([
                'name' => $payload['new_fields']['manufacturer']
            ]);
            $payload['manufacturer_id'] = $manufacturer->id;
        }

        // Remove new_fields from payload
        unset($payload['new_fields']);

        $model->toFill($payload, ['status_id', 'note']);
        $model->save();

        // ✅ MANUAL Equipment Logs
        $logStatuses['status_id'] = $payload['status_id'];
        $logStatuses['activation_status_id'] = Status::where('model', 'Equipment')->where('Not Activated')->value('id');
        $logStatuses['author_id'] = Auth::user()->id;
        $logStatuses['equipment_id'] = $model->id;
        $logStatuses['note'] = $payload['note'];

        $log = $model->equipmentLogs()->firstOrNew();
        $log->toFill($logStatuses);
        $log->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function storeStatus(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['status_id', 'note']);
        $model->save();

        // ✅ MANUAL Equipment Logs
        $logStatuses['status_id'] = $payload['status_id'];
        $logStatuses['author_id'] = Auth::user()->id;
        $logStatuses['equipment_id'] = $model->id;
        $logStatuses['note'] = $payload['note'];
        $logStatuses['activation_status_id'] = $payload['activation_status_id'];

        $log = $model->equipmentLogs()->create();
        $log->toFill($logStatuses);
        $log->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function fetchMerchantEquipment(
        Model $model,
        array $payload,
        bool $isResource = true
    ) {
        $perPage = $payload['per_page'] ?? 15;

        $shouldPaginate = filter_var(
            $payload['paginate'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );
        
        $query = $model
            ->with(
                'dba',
                'equipmentType',
                'manufacturer',
                'equipmentModel',
                'equipmentLastLog.status',
                'equipmentLastLog.activationStatus',
                'equipmentLogs.status',
                'author'
            )
            ->orderByDesc('id');

        if(isset($payload['dba_id'])){    
            $query->where('dba_id', $payload['dba_id']);
        }

        $models = $shouldPaginate
            ? $query->paginate($perPage)
            : $query->get();
        
        if ($this->resource && $isResource) {
            return $this->resource::collection($models);
        }

        return $models;
    }

    /**
     * Get search callback for Equipment model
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
        return $query;
    }
}
