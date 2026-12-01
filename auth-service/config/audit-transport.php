<?php

return [
    'source' => 'auth',
    'cle' => env('AUDIT_CLE'),
    'sources' => [
        'auth' => env('AUDIT_SOURCE_AUTH'),
        'patrimoine' => env('AUDIT_SOURCE_PATRIMOINE'),
        'maintenance' => env('AUDIT_SOURCE_MAINTENANCE'),
    ],
];
