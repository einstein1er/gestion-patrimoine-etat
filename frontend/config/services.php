<?php

return [

    'auth' => [
        'url' => env('AUTH_API_URL', 'http://localhost:8001/api'),
    ],

    'patrimoine' => [
        'url' => env('PATRIMOINE_API_URL', 'http://localhost:8002/api'),
    ],

    'maintenance' => [
        'url' => env('MAINTENANCE_API_URL', 'http://localhost:8003/api'),
    ],

    'notification' => [
        'url' => env('NOTIFICATION_API_URL', 'http://localhost:8004/api'),
    ],

];
