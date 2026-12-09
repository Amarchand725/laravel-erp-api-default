<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\TaskCommentResource;
use App\Models\Attachment;
use App\Models\TaskComment;
use App\Repositories\Contracts\TaskCommentRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TaskCommentRepository extends BaseRepository implements TaskCommentRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(TaskComment $model)
    {
        parent::__construct($model, TaskCommentResource::class);
    }

    /**
     * Get search callback for TaskComment model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('comment', 'like', "%{$search}%");
        };
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model;
        $model->toFill($payload, ['attachments']);
        $model->save();

        $message = null;

        // Remove HTML tags from editor content
        $comment = trim($payload['comment'] ?? '');

        $hasComment = !empty($comment);
        $hasAttachments = !empty($payload['attachments']);

        if ($hasComment) {
            $message = $comment;
        }

        // If only attachment exists
        if (!$hasComment && $hasAttachments) {
            $message = 'Added an attachment.';
        }

        // If both comment + attachment exist
        if ($hasComment && $hasAttachments) {
            $message .= ' Attachment added.';
        }

        if ($model) {
            $model->task->logs()->create([
                'action' => 'created',
                'message' => $message,
                'meta' => json_encode($payload),
            ]);
        }

        if (!empty($payload['attachments'])) {
            Attachment::whereIn('uuid', $payload['attachments'])
                ->update([
                    'model_id' => $model->id,
                    'model_type' => $model->getMorphClass(),
                ]);
        }
    
        return $this->resource && $isResource? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['attachments']);
        $model->save();

        if($model){
            $model->task->logs()->create([
                'action' => 'updated',
                'message' => 'Comment is updated',
                'meta' => json_encode($payload), // if column is JSON/text
            ]);
        }

        if (!empty($payload['attachments'])) {
            Attachment::whereIn('uuid', $payload['attachments'])
                ->update([
                    'model_id' => $model->id,
                    'model_type' => $model->getMorphClass(),
                ]);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}