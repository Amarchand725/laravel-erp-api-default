<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): array
    {
        $user = $request->auth ?: auth()->user();

        $isAdmin = $user->hasPermissionTo('dashboard-admin');

        /*
        |--------------------------------------------------------------------------
        | Determine Dashboard Role
        |--------------------------------------------------------------------------
        */

        $role = $isAdmin
            ? 'Admin'
            : collect(config('dashboard_counters'))
                ->keys()
                ->first(
                    fn ($roleName) => $user->hasRole($roleName)
                );

        if (!$role) {
            return [
                'primary' => [],
            ];
        }

        $roleConfig = config("dashboard_counters.{$role}");

        $ownership = $roleConfig['ownership'];

        /*
        |--------------------------------------------------------------------------
        | Dashboard Statuses
        |--------------------------------------------------------------------------
        */

        $statuses = collect($roleConfig['primary'])
            ->pluck('status')
            ->unique()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Morph Type
        |--------------------------------------------------------------------------
        */

        $morphType = (new Lead)->getMorphClass();

        /*
        |--------------------------------------------------------------------------
        | Base Lead Query
        |--------------------------------------------------------------------------
        */

        $query = Lead::query();

        /*
        |--------------------------------------------------------------------------
        | Ownership
        |--------------------------------------------------------------------------
        */

        if (!$isAdmin) {

            if ($ownership === 'author') {

                /*
                |--------------------------------------------------------------------------
                | Lead Gen
                |--------------------------------------------------------------------------
                */

                $query->where(
                    'leads.author_id',
                    $user->id
                );

            } elseif ($ownership === 'assignee') {

                /*
                |--------------------------------------------------------------------------
                | Assigned OR Previously Handled
                |--------------------------------------------------------------------------
                */

                $query->where(function ($q) use (
                    $user,
                    $morphType
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | Currently Assigned
                    |--------------------------------------------------------------------------
                    */

                    $q->whereHas(
                        'assignees',
                        function ($a) use ($user) {
                            $a->where(
                                'users.id',
                                $user->id
                            );
                        }
                    )

                    /*
                    |--------------------------------------------------------------------------
                    | OR Previously Handled
                    |--------------------------------------------------------------------------
                    */

                    ->orWhereExists(function ($sub) use (
                        $user,
                        $morphType
                    ) {

                        $sub->select(
                            DB::raw(1)
                        )
                            ->from(
                                'log_entity_statuses as les'
                            )
                            ->whereColumn(
                                'les.model_id',
                                'leads.id'
                            )
                            ->where(
                                'les.model_type',
                                $morphType
                            )
                            ->where(
                                'les.author_id',
                                $user->id
                            );
                    });
                });
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Latest Lead Status
        |--------------------------------------------------------------------------
        */

        $latestLeadStatus = DB::table(
            'log_entity_statuses as les1'
        )
            ->select([
                'les1.model_id',
                'les1.status_id',
                'les1.created_at',
            ])
            ->where(
                'les1.model_type',
                $morphType
            )
            ->whereRaw(
                '
                les1.id = (
                    SELECT les2.id
                    FROM log_entity_statuses les2
                    WHERE les2.model_type = ?
                    AND les2.model_id = les1.model_id
                    ORDER BY les2.created_at DESC, les2.id DESC
                    LIMIT 1
                )
                ',
                [$morphType]
            );

        $query->joinSub(
            $latestLeadStatus,
            'latest_status',
            function ($join) {
                $join->on(
                    'latest_status.model_id',
                    '=',
                    'leads.id'
                );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Latest QC Status
        |--------------------------------------------------------------------------
        */

        $latestQcStatus = DB::table(
            'lead_q_c_logs as qcl1'
        )
            ->select([
                'qcl1.lead_id',
                'qcl1.status_id',
                'qcl1.created_at',
            ])
            ->whereRaw(
                '
                qcl1.id = (
                    SELECT qcl2.id
                    FROM lead_q_c_logs qcl2
                    WHERE qcl2.lead_id = qcl1.lead_id
                    ORDER BY qcl2.created_at DESC, qcl2.id DESC
                    LIMIT 1
                )
                '
            );

        $query->leftJoinSub(
            $latestQcStatus,
            'latest_qc',
            function ($join) {
                $join->on(
                    'latest_qc.lead_id',
                    '=',
                    'leads.id'
                );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | QC Status IDs
        |--------------------------------------------------------------------------
        */

        $qcDeclinedId = Status::where(
            'model',
            'Lead'
        )
            ->where(
                'name',
                'QC Declined'
            )
            ->value('id');

        $qcApprovedId = Status::where(
            'model',
            'Lead'
        )
            ->where(
                'name',
                'QC Approved'
            )
            ->value('id');

        /*
        |--------------------------------------------------------------------------
        | Effective Status
        |--------------------------------------------------------------------------
        |
        | SAME LOGIC AS applyCustomFilters()
        |
        | QC / QC Manager:
        |
        |   QC Approved -> QC Approved
        |   QC Declined -> QC Declined
        |   Otherwise   -> Regular Status
        |
        | Lead Gen:
        |
        |   QC Declined -> QC Declined
        |   QC Approved -> Regular Status
        |   Otherwise   -> Regular Status
        |
        | Other Roles:
        |
        |   Always Regular Status
        |
        |--------------------------------------------------------------------------
        */

        $roles = $user->getRoleNames()->toArray();

        $isQcRole = !empty(
            array_intersect(
                ['QC', 'QC Manager'],
                $roles
            )
        );

        $isLeadGen = in_array(
            'Lead Gen',
            $roles
        );

        if ($isQcRole) {

            /*
            |--------------------------------------------------------------------------
            | QC / QC Manager
            |--------------------------------------------------------------------------
            */

            if ($qcApprovedId && $qcDeclinedId) {

                $effectiveStatusSql = "
                    CASE
                        WHEN latest_qc.status_id = {$qcApprovedId}
                            THEN {$qcApprovedId}

                        WHEN latest_qc.status_id = {$qcDeclinedId}
                            THEN {$qcDeclinedId}

                        ELSE latest_status.status_id
                    END
                ";

            } elseif ($qcApprovedId) {

                $effectiveStatusSql = "
                    CASE
                        WHEN latest_qc.status_id = {$qcApprovedId}
                            THEN {$qcApprovedId}

                        ELSE latest_status.status_id
                    END
                ";

            } elseif ($qcDeclinedId) {

                $effectiveStatusSql = "
                    CASE
                        WHEN latest_qc.status_id = {$qcDeclinedId}
                            THEN {$qcDeclinedId}

                        ELSE latest_status.status_id
                    END
                ";

            } else {

                $effectiveStatusSql = 'latest_status.status_id';
            }

        } elseif ($isLeadGen && $qcDeclinedId) {

            /*
            |--------------------------------------------------------------------------
            | Lead Gen
            |--------------------------------------------------------------------------
            */

            $effectiveStatusSql = "
                CASE
                    WHEN latest_qc.status_id = {$qcDeclinedId}
                        THEN {$qcDeclinedId}

                    ELSE latest_status.status_id
                END
            ";

        } else {

            /*
            |--------------------------------------------------------------------------
            | All Other Roles
            |--------------------------------------------------------------------------
            */

            $effectiveStatusSql = 'latest_status.status_id';
        }

        /*
        |--------------------------------------------------------------------------
        | Determine Workflow Role
        |--------------------------------------------------------------------------
        |
        | IMPORTANT:
        | Same logic as applyCustomFilters().
        |
        |--------------------------------------------------------------------------
        */

        $workflowRoleName = collect(
            config('dashboard_counters')
        )
            ->keys()
            ->first(
                fn ($roleName) => $user->hasRole($roleName)
            );

        $roleId = $workflowRoleName
            ? \Spatie\Permission\Models\Role::where(
                'name',
                $workflowRoleName
            )->value('id')
            : null;

        /*
        |--------------------------------------------------------------------------
        | Workflow Visibility
        |--------------------------------------------------------------------------
        */

        if (!$isAdmin) {

            $workflowRulesQuery = DB::table(
                'workflow_rules'
            )
                ->select([
                    'status_id',
                    'role_id',
                    DB::raw(
                        'MIN(sort_order) as sort_order'
                    ),
                ])
                ->where(
                    'role_id',
                    $roleId
                )
                ->groupBy(
                    'status_id',
                    'role_id'
                );

            /*
            |--------------------------------------------------------------------------
            | Join Effective Status With Workflow
            |--------------------------------------------------------------------------
            */

            $query->leftJoinSub(
                $workflowRulesQuery,
                'wr',
                function ($join) use (
                    $effectiveStatusSql
                ) {

                    $join->on(
                        'wr.status_id',
                        '=',
                        DB::raw($effectiveStatusSql)
                    );
                }
            );

            /*
            |--------------------------------------------------------------------------
            | Current Workflow OR Previously Handled
            |--------------------------------------------------------------------------
            */

            $query->where(function ($q) use (
                $user,
                $morphType
            ) {

                /*
                |--------------------------------------------------------------------------
                | Current workflow status
                |--------------------------------------------------------------------------
                */

                $q->whereNotNull(
                    'wr.status_id'
                )

                /*
                |--------------------------------------------------------------------------
                | OR Previously Handled
                |--------------------------------------------------------------------------
                */

                ->orWhereExists(function ($sub) use (
                    $user,
                    $morphType
                ) {

                    $sub->select(
                        DB::raw(1)
                    )
                        ->from(
                            'log_entity_statuses as les'
                        )
                        ->whereColumn(
                            'les.model_id',
                            'leads.id'
                        )
                        ->where(
                            'les.model_type',
                            $morphType
                        )
                        ->where(
                            'les.author_id',
                            $user->id
                        );
                });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Count By Effective Status
        |--------------------------------------------------------------------------
        |
        | IMPORTANT:
        |
        | We count the SAME effective status that the lead listing uses.
        |
        |--------------------------------------------------------------------------
        */

        $rows = (clone $query)
            ->join(
                'statuses as effective_status',
                'effective_status.id',
                '=',
                DB::raw($effectiveStatusSql)
            )
            ->whereIn(
                'effective_status.name',
                $statuses
            )
            ->groupBy(
                'effective_status.id',
                'effective_status.name'
            )
            ->selectRaw(
                '
                effective_status.name as name,
                COUNT(DISTINCT leads.id) as aggregate
                '
            )
            ->pluck(
                'aggregate',
                'name'
            );

        /*
        |--------------------------------------------------------------------------
        | Normalize Status Counts
        |--------------------------------------------------------------------------
        */

        $statusCounts = collect($rows)
            ->mapWithKeys(
                fn ($count, $name) => [
                    mb_strtolower($name) => (int) $count
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | Status UUIDs
        |--------------------------------------------------------------------------
        */

        $uuids = Status::where(
            'model',
            'Lead'
        )
            ->pluck(
                'uuid',
                'name'
            )
            ->mapWithKeys(
                fn ($uuid, $name) => [
                    mb_strtolower($name) => $uuid
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return [
            'role' => $role,

            'primary' => collect(
                $roleConfig['primary']
            )
                ->map(
                    fn ($item) => [
                        'status_uuid' => $uuids[
                            mb_strtolower(
                                $item['status']
                            )
                        ] ?? null,

                        'label' => $item['label'],

                        'status' => $item['status'],

                        'count' => $statusCounts[
                            mb_strtolower(
                                $item['status']
                            )
                        ] ?? 0,
                    ]
                )
                ->values()
                ->toArray(),
        ];
    }
}


// public function index(Request $request): array
//     {
//         if($request->auth){
//             $user = $request->auth;
//         }else{
//             $user = auth()->user();
//         }

//         if ($user->hasPermissionTo('dashboard-admin')) {
//             $role = 'Admin';
//         } else {
//             $role = collect(config('dashboard_counters'))
//                 ->keys()
//                 ->first(fn ($role) => $user->hasRole($role));
//         }
        
//         if (!$role) {
//             return [
//                 'primary' => [],
//             ];
//         }
        
//         $roleConfig = config("dashboard_counters.{$role}");

//         $ownership = $roleConfig['ownership'];
        
//         $statuses = collect($roleConfig['primary'])
//             ->pluck('status')
//             ->unique()
//             ->values()
//             ->toArray();
        
//         $query = Lead::query();

//         /**
//          * Ownership Filter
//          */
//         if(!$user->hasPermissionTo('dashboard-admin')){
//             if ($ownership === 'author') {
//                 $query->where('author_id', $user->id);
//             } elseif ($ownership === 'assignee') {
//                 $query->join('lead_assignees as la', function ($join) use ($user) {
//                     $join->on('la.lead_id', '=', 'leads.id')
//                         ->where('la.assignee_id', '=', $user->id);
//                 });
//             }
//         }

//         /**
//          * Status Counters
//          */
//         $statusCounts = [];

//         foreach ($statuses as $status) {
//             $statusCounts[$status] = (clone $query)
//                 ->whereHas('lastStatusLog', function ($q) use ($status) {
//                     $q->whereHas('status', function($s) use ($status){
//                         $s->where('name', $status);
//                     });
//                 })
//                 ->count();
//         }

//         // Replace QC Declined count
//         if ($user->hasRole('Lead Gen') && in_array('QC Declined', $statuses)) {
//             $statusCounts['QC Declined'] = LeadQCLog::whereHas('lead', function ($q) use ($user, $ownership) {

//                 if (!$user->hasPermissionTo('dashboard-admin')) {
//                     if ($ownership === 'author') {
//                         $q->where('author_id', $user->id);
//                     } elseif ($ownership === 'assignee') {
//                         $q->whereHas('assignees', function ($assignee) use ($user) {
//                             $assignee->where('users.id', $user->id);
//                         });
//                     }
//                 }

//             })->count();
//         }

//         $statuses = Status::where('model', 'Lead')
//             ->pluck('uuid', 'name');

//         return [
//             'role' => $role,

//             'primary' => collect($roleConfig['primary'])
//                 ->map(function ($item) use ($statusCounts, $statuses) {
//                     return [
//                         'status_uuid' => $statuses[$item['status']] ?? null,
//                         'label'       => $item['label'],
//                         'status'      => $item['status'],
//                         'count'       => $statusCounts[$item['status']] ?? 0,
//                     ];
//                 })
//                 ->values()
//                 ->toArray(),
//         ];
//     }


