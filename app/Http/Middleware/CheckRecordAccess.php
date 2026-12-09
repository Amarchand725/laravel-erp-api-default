<?php 

namespace App\Http\Middleware;

use Closure;
use App\Services\RecordAccessService;

class CheckRecordAccess
{
    public function handle($request, Closure $next, $module)
    {
        $service = app(RecordAccessService::class);
        
        // Try common route parameter names
        $record = $request->route('uuid') 
                ?? $request->route($module) 
                ?? null;

        $recordId = null;
        
        // If the route parameter is a model instance, get the uuid
        if (is_object($record)) {
            $recordId = $record->uuid;
        } else {
            $recordId = $record; // raw string or int
        }

        // If no record ID, assume this is a list/bulk route → skip access check
        if (!$recordId) {
            return $next($request);
        }

        $user = $request->user();
        
        if (!$service->canAccess($user, $module, $recordId)) {
            return response()->json([
                'success' => false,
                "status_code" => 403,
                'message' => 'Unauthorized access to this record'
            ], 403);
        }

        return $next($request);
    }
}
