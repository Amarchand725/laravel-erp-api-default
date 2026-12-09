<?php

namespace App\Repositories\Eloquents;

use App\Console\Commands\ImportBusinessExcelSheets;
use App\Http\Resources\ImportBusinessResource;
use App\Jobs\ImportBusinessJob;
use App\Models\ImportBusiness;
use App\Models\Status;
use App\Models\User;
use App\Repositories\Contracts\ImportBusinessRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use App\Helpers\FileUploader;
use App\Models\BusinessCategory;
use App\Models\ImportBusinessFile;
use App\Models\State;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Response;

class ImportBusinessRepository extends BaseRepository implements ImportBusinessRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ImportBusiness $model)
    {
        parent::__construct($model, ImportBusinessResource::class);
    }

    /**
     * Get search callback for ImportBusiness model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {

            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")

                // State search
                ->orWhereHas('state', function ($state) use ($search) {
                    $state->where('name', 'like', "%{$search}%");
                })
                
                //
                ->orWhereHas('assignee', function ($assignee) use ($search) {
                    $assignee->where('name', 'like', "%{$search}%");
                })

                // business category search
                ->orWhereHas('businessCategory', function ($businessCategory) use ($search) {
                    $businessCategory->where('name', 'like', "%{$search}%");
                });
            });
        };
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make(); 
        
        foreach ($payload['files'] as $file) {
            // Generate file hash
            $fileHash = hash_file('sha256', $file->getRealPath());

            // Check if this file has already been uploaded
            $exists = ImportBusinessFile::where('file_hash', $fileHash)->exists();

            if ($exists) {
                continue; // or throw new \Exception('File already uploaded.');
            }

            // Store file
            $fileName = time() . '_' . $file->getClientOriginalName();

            $path = $file->storeAs(
                'importBusinesses',
                $fileName,
                'public'
            );

            $importFile = ImportBusinessFile::updateOrCreate(
                            [
                                'file_hash' => $fileHash,
                            ],
                            [
                                'original_file_name' => $file->getClientOriginalName(),
                                'stored_file_name'   => $fileName,
                                'file_path'          => $path,
                                'file_size'          => $file->getSize(),
                                'status'             => 'Pending',
                            ]
                        );

            // Dispatch job
            ImportBusinessJob::dispatch($importFile->id, $path);

        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload);
        $model->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function assignDialingBusinessModel(Model $model, array $payload, bool $isResource = true)
    {
        $modelData = $model;
        $model->whereIn('id', $payload['import_businesses'])->update([
            'assignee_id' => $payload['assignee_id'],
            'assigned_at' => now()
        ]);

        $user = User::where('id', $payload['assignee_id'])->first();

        if (!empty($user)) {
            $importBusinesses = ImportBusiness::whereIn('id', $payload['import_businesses'])->get();
            foreach ($importBusinesses as $importBusiness) {
                $link = rtrim(env('FULL_APP_URL'), '/') . '/import-businesses/' . $importBusiness->uuid;
                $businessName = $importBusiness->name ?? 'N/A';

                $importBusiness->notifyUser(
                    $user,
                    'A dialing business Assigned',
                    "A dialing '{$businessName}' has been assigned for further processing.",
                    $link,
                    'dialing_business_assigned'
                );

                // OneSignal push
                if ($user->onesignal_player_id) {
                    sendOneSignal(
                        $user->onesignal_player_id,
                        'A dialing business Assigned',
                        "A dialing '{$businessName}' has been assigned for further processing.",
                        $link
                    );
                }
            }
        }

        return $this->resource && $isResource ? $this->resource::make($modelData) : $modelData;
    }

    public function updateStatusModel(Model $model, array $payload, bool $isResource = true)
    {
        $status = Status::where('id', $payload['status_id'])->first();
        if(!empty($status) && $status->name!='Transferred'){
            $model->update([
                'status_id' => $payload['status_id'],
                'description' => $payload['description']
            ]);
        }else{
            $model->update([
                'description' => $payload['description']
            ]);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    protected function applyCustomFilters($query): Builder
    {
        $auth = Auth::user();
        $roles = $auth->getRoleNames()->toArray();

        $status_id = request('status_id');
        if(isset($status_id) && !empty($status_id)){
            $statusId = Status::where('uuid', $status_id)->value('id');
            $query->where('status_id', $statusId);
        }

        $state_id = request('state_id');
        if(isset($state_id) && !empty($state_id)){
            $stateId = State::where('uuid', $state_id)->value('id');
            $query->where('state_id', $stateId);
        }

        $business_category_id = request('business_category_id');
        if(isset($business_category_id) && !empty($business_category_id)){
            $businessCategoryId = BusinessCategory::where('uuid', $business_category_id)->value('id');
            $query->where('business_category_id', $businessCategoryId);
        }

        if (!auth()->user()->hasPermissionTo('import-business-list-all')) {
            if (in_array('Floor Manager', $roles)) {
                $query->where('assignee_id', null)->where('is_lead', 0);
            }else{
                $query->where('assignee_id', $auth->id)->where('is_lead', 0);
            }
        }
        return $query;
    }
}