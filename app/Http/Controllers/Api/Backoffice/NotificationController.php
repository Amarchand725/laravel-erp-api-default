<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\IndexMethodRequest;
use App\DTOs\RequestParams;
use App\Repositories\Contracts\NotificationRepositoryContract;
use Exception;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationRepositoryContract $repo,
        protected string $model = 'Notification'
    ) {}

    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();
        
        $params = RequestParams::fromValidatedRequest($validated);
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    public function unread(Request $request,){
        $notifications = $request->user()
            ->unreadNotifications()
            ->orderBy('created_at', 'desc')
            ->get();

        // Mark them as read
        // $request->user()->unreadNotifications->markAsRead();

        $response = [
            'total_unread' => $notifications->count(),
            'unread'       => $notifications,   // return list, not count
        ];

        return successResponse($response, trans('generic.index', ['model' => $this->model]));

    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id)
    {
        $notification = $request->user()
            ->notifications()        // all notifications of this user
            ->where('id', $id)        // filter by passed id
            ->first();                // get single record

        if(empty( $notification )){
            return successResponse(null, 'Notification not found.');
        }

        // Mark as read
        $notification->markAsRead();

        $response = [
            'notification' => $notification, // single notification object
        ];
        
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    public function markAllRead() {
        auth()->user()->unreadNotifications->markAsRead();
        return successResponse(null, 'All notification read', 200);
    }

    public function destroy($uuid)
    {
        try {
            if(auth()->user()->notifications()->where('id', $uuid)->delete()) {
                return successResponse(null, trans('generic.destroy', ['model' => $this->model]), 200);
            } else{
                return successResponse(null, 'Notification not deleted', 201);
            }
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}
