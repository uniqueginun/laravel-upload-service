<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Upload Service Clients
    |--------------------------------------------------------------------------
    |
    | These are the internal applications allowed to call the upload service.
    | The key should be sent as X-App-Code.
    |
    */

    'clients' => [

        'vue_client' => [
            'name' => 'Vue Laravel App',
            'secret' => env('UPLOAD_VUE_CLIENT_SECRET'),
            'active' => true,
            'allowed_ips' => [
                '127.0.0.1',
                '::1',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage Roots
    |--------------------------------------------------------------------------
    |
    | These are physical mounted storage locations.
    |
    */

    'storage_roots' => [

        'disk_01' => [
            'name' => 'Attachment Disk 01',
            'base_path' => env('UPLOAD_DISK_01_PATH', '/mnt/attachments-disk-01'),
            'active' => true,
            'read_only' => false,
        ],

        'disk_02' => [
            'name' => 'Attachment Disk 02',
            'base_path' => env('UPLOAD_DISK_02_PATH', '/mnt/attachments-disk-02'),
            'active' => true,
            'read_only' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Path Convention
    |--------------------------------------------------------------------------
    */

    'path_pattern' => '{app_code}/{module_code}/{attach_type}/{uuid}.{extension}',

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */

    'headers' => [
        'app_code' => 'X-App-Code',
        'secret' => 'X-Upload-Service-Key',
    ],

    'tus' => [
        'api_path' => '/api/upload/tus',

        'temp_path' => env(
            'UPLOAD_TUS_TEMP_PATH',
            storage_path('app/tus-temp')
        ),

        // tus-php file cache; must be writable by the PHP user (not vendor/…/.cache).
        'cache_path' => env(
            'UPLOAD_TUS_CACHE_PATH',
            storage_path('app/tus-cache')
        ),

        // 0 means no package-level max size limit.
        // Your attachment_modules table can still enforce module-specific size.
        'max_upload_size_bytes' => env('UPLOAD_TUS_MAX_UPLOAD_SIZE_BYTES', 0),
    ],
];
