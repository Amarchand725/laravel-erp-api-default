<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Module mapping
    |--------------------------------------------------------------------------
    | Map a module key to the model class and the log (assignee) model.
    | 'owner_getter' can be 'assignee_from_log' to indicate assignee comes
    | from LogEntityStatus (morph table).
    */
    'modules' => [
        'dba' => [
            'model' => App\Models\Dba::class,
            'owner_getter' => 'assignee_from_log',
            'log_model' => App\Models\LogEntityStatus::class,
        ],

        'lead' => [
            'model' => App\Models\Lead::class,
            'owner_getter' => 'assignee_from_log',
            // 'log_model' => App\Models\LogEntityStatus::class,
            'log_model' => App\Models\EntityRelationship::class,
        ],

        'team' => [
            'model' => App\Models\Team::class,
            'owner_getter' => 'assignee_from_pivot',
            'log_model' => App\Models\TeamUser::class,
        ],

        'user' => [
            'model' => App\Models\User::class,
            'owner_getter' => 'assignee_from_users',
            'log_model' => App\Models\TeamUser::class,
        ],

        // add more modules as needed
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles grouping (Spatie role names)
    |--------------------------------------------------------------------------
    */
    'admin_roles' => [
        'Admin',
        'Customer',
    ],

    'team_roles' => [
        'Sales Manager',
        'Sales Lead',
        'Support Manager',
        'Support Lead',
        'Operations Manager',
        'Operations Lead',
    ],

    'self_roles' => [
        'Customer',
        'Closer',
        'Lead Gen',
        'Support User',
        'Operations User',
    ],

    /*
    |--------------------------------------------------------------------------
    | Team cache TTL seconds
    |--------------------------------------------------------------------------
    */
    'team_cache_ttl' => 300, // 5 minutes, adjust as needed
];
