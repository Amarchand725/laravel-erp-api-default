<?php

use App\Jobs\SendEmailJob;
use Carbon\Carbon;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

if (!function_exists('successResponse')) {
    /**
     * @param string $message
     * @param array $data
     * @param int $code
     * @param bool $paginate
     * @return \Illuminate\Http\Response
     */
    function successResponse($data = [], $message = '', $code = 200, $paginate = FALSE)
    {
        if ($paginate == TRUE && is_object($data)) {
            $data =  paginate($data);
        }

        $response = responseStructure($message, $data, $code, true);

        return response()->json($response, $code);
    }
}

if (!function_exists('errorResponse')) {
    /**
     * @param string $message
     * @param int $code
     * @param array $errors
     * @return \Illuminate\Http\Response
     */
    function errorResponse($message, $code = 400, $errors = [])
    {
        $code = $code == 0 ? 400 : $code;
        $isSqlQuery = Str::startsWith($message, "SQLSTATE");
        // cutting full sql error message
        if (is_string($message) && $isSqlQuery && !app()->isProduction()) {
            $message = substr($message, 0, strpos($message,  "(Connection: mysql, SQL:"));
        }

        $response = responseStructure($message, $errors, $code, false);

        return response()->json($response, $code);
    }
}

if (!function_exists('paginate')) {
    /**
     * @param object $data
     * @return array
     */
    function paginate($data = null)
    {

        $paginationArray = NULL;
        if ($data != NULL) {
            $paginationArray = array('list' => $data->items(), 'pagination' => []);
            $paginationArray['pagination']['total'] = $data->total();
            $paginationArray['pagination']['current'] = $data->currentPage();
            $paginationArray['pagination']['first'] = 1;
            $paginationArray['pagination']['last'] = $data->lastPage();
            if ($data->hasMorePages()) {
                if ($data->currentPage() == 1) {
                    $paginationArray['pagination']['previous'] = 0;
                } else {
                    $paginationArray['pagination']['previous'] = $data->currentPage() - 1;
                }
                $paginationArray['pagination']['next'] = $data->currentPage() + 1;
            } else {
                $paginationArray['pagination']['previous'] = $data->currentPage() - 1;
                $paginationArray['pagination']['next'] =  $data->lastPage();
            }
            $paginationArray['pagination']['from'] = $data->firstItem();
            $paginationArray['pagination']['to'] = $data->lastItem();
        }
        return $paginationArray;
    }
}

/**
 * getSuccessCode
 *
 * @return int
 */
if (!function_exists('getSuccessCode')) {
    function getSuccessCode()
    {
        $trace = debug_backtrace();
        $caller = $trace[1]['function'] == 'successResponse' ? $trace[2]['function'] : $trace[1]['function'];

        return match ($caller) {
            'store' => 201,
            'update', 'show' => 200,
            'destroy' => 204,
            default => 200,
        };
    }
}



function uploadFile($file, $storagePath = 'uploads', $filename = null, $oldPath = null)
{
    if (file_exists($path = public_path('storage/' . $oldPath))) {
        unlink($path);
    }
    $filename = !is_null($filename) ? $filename : Str::random(10);
    $filename .= "." . $file->getClientOriginalExtension();
    $file = $file->storeAs($storagePath, $filename, 'public');

    return $file;
}
function responseStructure($message, $data, int $code, bool $status)
{
    return [
        'success' => $status,
        'status_code' => $code,
        'message' => $message,
        'data' => $data
    ];
}

function getPublicStoragePath(string $path = "")
{
    $path = ltrim($path, '/');
    $storage = $path ? "storage/{$path}" : "storage";
    return public_path($storage);
}
function getStoragePath(string $path = "")
{
    $path = ltrim($path, '/');
    $path = $path ? "app/public/{$path}" : "app/public";
    return storage_path($path);
}

function getPublicPath(string $path = "")
{
    $path = ltrim($path, '/');
    $path = $path ? "uploads/{$path}" : "uploads";
    return public_path($path);
}

function sendEmail(string|array $to, string $subject, string|Mailable $view, array|Model $data = [], $delay=null)
{
    SendEmailJob::dispatch(
        $to,
        $subject,
        $view,
        $data
    )->delay($delay);
}

function handleGoogleBooking($meeting, array $payload): void
{
    try {
        $assignee = $meeting->attendees->first();
        if (!$assignee) {
            throw new \Exception('No assignee found for meeting');
        }
        
        $eventData = [
            'name'        => $assignee->name,
            'email'       => $assignee->email,
            'schedule' => isset($payload['start_date_time']) 
            ? Carbon::parse($payload['start_date_time'])->toIso8601String() 
            : null,
            'description' => $payload['description'] ?? null,
        ];
        
        $httpResponse = bookMeeting($eventData);
        
        if (!$httpResponse->successful()) {
            $meeting->update([
                'google_sync_status'   => 'failed',
                'google_error_message' => $httpResponse->body(),
            ]);

            return;
        }

        $res = $httpResponse->json();
        
        if (!isset($res[0]['output'])) {
            $meeting->update([
                'google_sync_status'   => 'failed',
                'google_error_message' => 'Invalid response from Google webhook.',
            ]);

            return;
        }

        // Success case
        $meeting->update([
            'google_event_url'       => $res[0]['output'],
            'google_sync_status'     => 'success',
            'google_error_message'   => null,
        ]);
    } catch (Exception $e) {
        $meeting->update([
            'google_sync_status'   => 'failed',
            'google_error_message' => $e->getMessage(),
        ]);
    }
}

function bookMeeting(array $data)
{
    return Http::asForm()->post(
        config('system.meeting_event_webhook_api'),
        [
            'name'        => $data['name'],
            'email'       => $data['email'],
            'schedule'    => $data['schedule'],
            'description' => $data['description'],
        ]
    );
}

function handleGoogleFollowUpCalendar($model, $payload)
{
    foreach ($model->assignees as $assignee) {
        $eventData = [
            'title' => $payload['title'],
            'start' => $payload['start_date_time'],
            'end' => $payload['end_date_time'],
            'description' => $payload['description'],
            'attendees' => [$assignee->email],
            'reminders' => [
                'useDefault' => false,
                'overrides' => [
                    ['method' => 'email', 'minutes' => 60],
                    ['method' => 'popup', 'minutes' => 30],
                ],
            ],
        ];
        $httpResponse = bookMeeting($eventData);
        
        if ($httpResponse->successful()) {
            Log::info('Follow up event created successfully.');
            return;
        }else{
            Log::info('Follow up event failed try again.');
        }
    }
}
