<?php

return [
    'simulation' => [
        'url' => env('SIMULATION_SERVICE_URL', 'http://127.0.0.1:8001'),
        'token' => env('SIMULATION_SERVICE_TOKEN'),
        'timeout' => (int) env('SIMULATION_SERVICE_TIMEOUT', 20),
    ],
];
