<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Models\Attachment;
use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttachmentRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Mail\DocumentRequiredMail;
use App\Models\Lead;
use App\Models\User;
use Pion\Laravel\ChunkUpload\Receiver\FileReceiver;
use Pion\Laravel\ChunkUpload\Handler\HandlerFactory;
use App\Repositories\Contracts\AttachmentRepositoryContract;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Pion\Laravel\ChunkUpload\Exceptions\UploadMissingFileException;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AttachmentController extends Controller
{
    public function __construct(
        protected AttachmentRepositoryContract $repo,
        protected string $model = 'Attachment'
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();

        // You can add specific filters here if needed
        // Example: Add status filter if provided in the request
        if ($request->has('status')) {
            $validated['filters'] = $validated['filters'] ?? [];
            $validated['filters']['status'] = $request->input('status');
        }

        $params = RequestParams::fromValidatedRequest($validated);
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttachmentRequest $request)
    {
        if($request->input('status')==3){ //3=required document
            try {
                $lead = Lead::where('uuid', $request->input('model_id'))->first();

                if(empty($lead)){
                    return successResponse(null, 'Lead not found.');
                }else{
                    $response = $lead->attachments()->create([
                        'title' => $request->input('file_title'),
                        'comment'    => $request->input('comment'),
                        'status'     => $request->input('status'),
                    ]);

                    //notification
                    $model = $response;
                    $link = rtrim(config('system.client_login_portal_base_url'), '/') . '/login';
                    $attachmentTitle = $model->title ?? 'N/A';
                    $leadName = $lead->name ?? 'N/A';
                    $assignee = $lead->customer ?? null;

                    if(!empty($assignee)){
                        $model->notifyUser(
                            $assignee,
                            "Document Required",
                            "A new document '{$attachmentTitle}' has been requested for lead '{$leadName}'. Please upload it at your earliest convenience.",
                            $link,
                            'document_required'
                        );

                        $customerName = !empty($model->lead) ? $model->lead->name: null;
                        $reason = $model->comment ?? 'An additional document is required.';

                        // Document Rejected email
                        if($assignee->is_subscribed){
                            Mail::to($lead->email)
                                ->queue(new DocumentRequiredMail($model->title, $reason, $customerName, $assignee));

                            Log::info("Customer required document email queued for {$model->email}");
                        }

                        // OneSignal push
                        if ($assignee->onesignal_player_id) {
                            sendOneSignal(
                                $assignee->id,
                                "Document Required",
                                "A new document '{$attachmentTitle}' has been requested for lead '{$leadName}'. Please upload it at your earliest convenience.",
                                $link
                            );
                        }
                    }
                    return successResponse($response, trans('generic.store', ['model' => $this->model]));
                }
            } catch (Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'line' => $e->getLine(),
                ], 500);
            }
        }else{
            $receiver = new FileReceiver('file', $request, HandlerFactory::classFromRequest($request));

            if ($receiver->isUploaded() === false) {
                throw new UploadMissingFileException();
            }

            $save = $receiver->receive();

            if ($save->isFinished()) {
                try {
                    $response =  $this->repo->storeModel([
                        'file' => $save->getFile(),
                        'model_type' => $request->input('model_type'),
                        'model_id' => $request->input('model_id'),
                        'file_title' => $request->input('file_title'),
                        'disk' => $request->input('disk') ?? null,
                        'comment' => $request->input('comment') ?? null,
                        'status' => $request->input('status') ?? null,
                        'from' => $request->input('from') ?? null,
                    ]);
                    return successResponse($response, trans('generic.store', ['model' => $this->model]));
                } catch (Throwable $e) {
                    Log::error('Attachment upload failed', [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage(),
                        'line' => $e->getLine(),
                    ], 500);
                }
            }

            $handler = $save->handler();

            return response()->json([
                'done' => $handler->getPercentageDone(),
                'status' => true
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Attachment $attachment)
    {
        $response = $this->repo->showModel($attachment);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttachmentRequest $request, Attachment $attachment)
    {
        $payload = $request->validated();

        try {
            $response = $this->repo->updateModel($attachment, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Throwable $e) {
            Log::error('Upload Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'status_code' => 500,
                'message' => $e->getMessage(), // IMPORTANT
                'data' => []
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Attachment $attachment)
    {
        try {
            $response = $this->repo->softDeleteModel($attachment);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Attachment $attachment)
    {
        try {
            $response = $this->repo->restoreModel($attachment);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function download(Request $request)
    {
        $url = $request->path;

        if (!$url) {
            return response()->json(['message' => 'No file URL provided'], 400);
        }

        // Extract only file path from full URL
        $parsedPath = parse_url($url, PHP_URL_PATH);

        // Remove leading slash
        $filePath = ltrim($parsedPath, '/');

        if (!Storage::disk('s3')->exists($filePath)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return Storage::disk('s3')->download($filePath);
    }

    public function status(Request $request, Attachment $attachment){
        $payload = $request->all();

        try {
            $response = null;
            DB::transaction(function () use (&$response, $attachment, $payload) {
                $response = $this->repo->statusModel($attachment, $payload);
            });
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }

        return successResponse(null, trans('generic.status', ['model' => $this->model]));
    }
}
