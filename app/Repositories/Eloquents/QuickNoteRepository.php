<?php

namespace App\Repositories\Eloquents;

use App\DTOs\RequestParams;
use App\Helpers\FileUploader;
use App\Http\Resources\QuickNoteResource;
use App\Models\QuickNote;
use App\Repositories\Contracts\QuickNoteRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class QuickNoteRepository extends BaseRepository implements QuickNoteRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(QuickNote $model)
    {
        parent::__construct($model, QuickNoteResource::class);
    }

    /**
     * Get search callback for QuickNote model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {

            $query->where(function ($q) use ($search) {

                $q->where('note', 'like', "%{$search}%")
                ->orWhere('type', 'like', "%{$search}%");

            });
        };
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload, [ 'attachments' ]);
        $model->save();

        $attachments = $payload['attachments'] ?? [];
        $attachments = is_array($attachments)
            ? $attachments
            : [$attachments];
        
        foreach ($attachments as $attachment) {
            if ($attachment instanceof \Illuminate\Http\UploadedFile) {
                $uploadedAttachment = FileUploader::uploadFile(
                    $attachment,
                    $model,
                    'attachments',
                    size: 64
                );

                // Update relation reference
                $uploadedAttachment->update([
                    'model_id'   => $model->id,
                    'model_type' => $model->getMorphClass(), // Better than hardcoding
                ]);
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['attachments']);
        $model->save();

        $attachments = $payload['attachments'] ?? [];
        $attachments = is_array($attachments)
            ? $attachments
            : [$attachments];
        
        foreach ($attachments as $attachment) {
            if ($attachment instanceof \Illuminate\Http\UploadedFile) {
                $uploadedAttachment = FileUploader::uploadFile(
                    $attachment,
                    $model,
                    'attachments',
                    size: 64
                );

                // Update relation reference
                $uploadedAttachment->update([
                    'model_id'   => $model->id,
                    'model_type' => $model->getMorphClass(), // Better than hardcoding
                ]);
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function markAsCompleted(int $noteId): bool
    {
        return $this->model::where('id', $noteId)
            ->update([
                'is_completed' => true,
                'completed_at' => now(),
            ]) > 0;
    }

    public function unmarkAsCompleted(int $noteId): bool
    {
        return $this->model::where('id', $noteId)
            ->update([
                'is_completed' => false,
                'completed_at' => now(),
            ]) > 0;
    }

    public function markAsPin(int $noteId): bool
    {
        return $this->model::where('id', $noteId)
            ->update([
                'is_pinned' => true,
                'pinned_at' => now(),
            ]) > 0;
    }

    public function unmarkAsPin(int $noteId): bool
    {
        return $this->model::where('id', $noteId)
            ->update([
                'is_pinned' => false,
                'pinned_at' => now(),
            ]) > 0;
    }

    protected function applyCustomFilters($query): Builder
    {
        $scope = request('scope');

        /*
        |--------------------------------------------------------------------------
        | SCOPE RULES
        |--------------------------------------------------------------------------
        */

        if ($scope === 'self') {
            $user = auth()->user();
            $query->where('author_id', $user->id);
        }

        /*
        |--------------------------------------------------------------------------
        | TYPE BASED SORTING RULES
        |--------------------------------------------------------------------------
        */

        /*
        |--------------------------------------------------------------------------
        | TYPE BASED SORTING RULES (FROM filters[type])
        |--------------------------------------------------------------------------
        */

        $type = request('filters.type'); // OR better from DTO if available

        if ($type === 'note') {

            $query->orderByDesc('is_pinned')
                ->orderBy('created_at', 'desc');
        }

        if ($type === 'todo') {

            $query->orderBy('is_completed', 'asc')
                ->orderBy('created_at', 'desc');
        }

        return $query;
    }
}