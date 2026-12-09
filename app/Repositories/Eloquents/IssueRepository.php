<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\IssueResource;
use App\Models\Issue;
use App\Repositories\Contracts\IssueRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class IssueRepository extends BaseRepository implements IssueRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Issue $model)
    {
        parent::__construct($model, IssueResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload);
        $model->save();

        $payload['assignee_id'] = Auth::user()->id ?? null;
        $log = $model->issueLogs()->firstOrNew();
        $log->toFill($payload);
        $log->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload);
        $model->save();

        $log = $model->issueLogs()->firstOrNew();
        $log->toFill($payload);
        $log->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateStatus(Model $model, array $payload, bool $isResource = true)
    {   
        $assignee = $model->lastIssueLog->assignee ?? null;
        $payload['assignee_id'] = $assignee->id;

        $log = $model->issueLogs()->make();
        $log->toFill($payload);
        $log->save();
        
        $author = $model->author ?? null;

        // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
        if (!empty($author)) {
            $link = rtrim(env('FULL_APP_URL'), '/') . '/issues/' . $model->uuid;
            $model->notifyUser(
            $author,
            'Issue Status Updated',
            "Issue '{$model->title}' status has been updated.",
            $link,
            'issue_status_updated'
            );
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Issue model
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