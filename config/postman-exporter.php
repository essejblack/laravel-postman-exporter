<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Collection Info
    |--------------------------------------------------------------------------
    */

    'collection' => [
        'name' => env('POSTMAN_COLLECTION_NAME', config('app.name', 'Laravel API')),
        'description' => env('POSTMAN_COLLECTION_DESCRIPTION', 'API Documentation'),
        'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
    ],

    /*
    |--------------------------------------------------------------------------
    | Output
    |--------------------------------------------------------------------------
    */

    'output' => storage_path('app/postman/api_collection.json'),

    /*
    |--------------------------------------------------------------------------
    | Collection Variables
    |--------------------------------------------------------------------------
    |
    | These values will be added to the Postman collection variables.
    |
    */

    'variables' => [
        [
            'key' => 'base_url',
            'value' => env('POSTMAN_BASE_URL', 'http://127.0.0.1:8000'),
            'type' => 'string',
        ],
        [
            'key' => 'auth_token',
            'value' => env('POSTMAN_AUTH_TOKEN', ''),
            'type' => 'string',
            'description' => 'Bearer token for API authentication',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Auth
    |--------------------------------------------------------------------------
    */

    'auth' => [
        'enabled' => true,
        'type' => 'bearer',
        'token_variable' => 'auth_token',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Headers
    |--------------------------------------------------------------------------
    */

    'headers' => [
        [
            'key' => 'Accept',
            'value' => 'application/json',
            'type' => 'text',
        ],
        [
            'key' => 'Content-Type',
            'value' => 'application/json',
            'type' => 'text',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Route Filtering
    |--------------------------------------------------------------------------
    */

    'include_middleware' => [
        'api',
    ],

    'exclude_uri_patterns' => [
        '/',
        'health',
        'up',
        'sanctum/csrf-cookie',
        'storage/*',
        '_ignition/*',
        'telescope/*',
        'horizon/*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Method Exporting
    |--------------------------------------------------------------------------
    |
    | If false, PUT|PATCH Laravel routes will be exported only as PUT.
    | If true, both PUT and PATCH requests will be exported.
    |
    */

    'split_put_patch' => false,

    /*
    |--------------------------------------------------------------------------
    | Folder Grouping
    |--------------------------------------------------------------------------
    */

    'ignored_folder_segments' => [
        'api',
    ],

    /*
    |--------------------------------------------------------------------------
    | Route Parameter Default Values
    |--------------------------------------------------------------------------
    |
    | These values are used for Postman path variables:
    | /api/manager/nodes/{node}/attendances/{attendance}
    |
    */

    'route_parameter_samples' => [
        'id' => 1,
        'scope' => 'manager',
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Default Values
    |--------------------------------------------------------------------------
    |
    | These values are used when generating raw JSON bodies from FormRequest rules.
    |
    */

    'field_samples' => [
        'datetime' => '2026-06-03 12:00:00',
        'date' => '2026-06-03',
        'birthdate' => '2000-01-01',
    ],

    /*
    |--------------------------------------------------------------------------
    | Debug
    |--------------------------------------------------------------------------
    */

    'debug' => env('POSTMAN_EXPORTER_DEBUG', false),

];
