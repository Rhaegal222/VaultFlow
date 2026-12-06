<?php

// All values are explicit trusted deployment inputs. No route binding, enable switch,
// inherited default database credentials, production slots or deadline are supplied.
return [
    'worker' => [
        'generation' => env('VAULTFLOW_PROJECTION_GENERATION'),
        'owner_slots' => env('VAULTFLOW_PROJECTION_OWNER_SLOTS'),
        'global_slots' => env('VAULTFLOW_PROJECTION_GLOBAL_SLOTS'),
        'database' => [
            'host' => env('VAULTFLOW_PROJECTION_DB_HOST'),
            'port' => env('VAULTFLOW_PROJECTION_DB_PORT'),
            'database' => env('VAULTFLOW_PROJECTION_DB_DATABASE'),
            'username' => env('VAULTFLOW_PROJECTION_DB_USERNAME'),
            'password' => env('VAULTFLOW_PROJECTION_DB_PASSWORD'),
            'sslmode' => env('VAULTFLOW_PROJECTION_DB_SSLMODE'),
        ],
    ],
];
