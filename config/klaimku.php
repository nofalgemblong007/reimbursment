<?php

return [
    'rates' => [
        'um_jabodetabek' => (int) env('KLAIMKU_RATE_UM_JABODETABEK', 40000),
        'um_luar_kota' => (int) env('KLAIMKU_RATE_UM_LUAR_KOTA', 100000),
        'mobil_per_km' => (int) env('KLAIMKU_RATE_MOBIL_KM', 1500),
        'motor_per_km' => (int) env('KLAIMKU_RATE_MOTOR_KM', 1200),
        'overtime_weekday' => (int) env('KLAIMKU_RATE_OVERTIME_WEEKDAY', 40000),
        'overtime_holiday' => (int) env('KLAIMKU_RATE_OVERTIME_HOLIDAY', 80000),
    ],

    'google_maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY', ''),
        'toll_estimate_per_km' => (int) env('KLAIMKU_TOLL_ESTIMATE_PER_KM', 1200),
    ],

    'ela' => [
        'service_url' => rtrim((string) env('ELA_SERVICE_URL', 'http://127.0.0.1:8001'), '/'),
        'timeout' => (int) env('ELA_SERVICE_TIMEOUT', 10),
        'quality' => (int) env('KLAIMKU_ELA_QUALITY', 85),
        'scale' => (int) env('KLAIMKU_ELA_SCALE', 18),
        'max_dimension' => (int) env('KLAIMKU_ELA_MAX_DIMENSION', 1600),
    ],
];
