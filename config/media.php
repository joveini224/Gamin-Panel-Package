<?php

return [
    'name' => 'Media',

    /*
    |--------------------------------------------------------------------------
    | Storage Disks (Local or Separate File Server: S3, MinIO, Arvan, SFTP)
    |--------------------------------------------------------------------------
    */
    'disks' => [
        'public' => env('MEDIA_PUBLIC_DISK', 'public'),
        'private' => env('MEDIA_PRIVATE_DISK', 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional CDN / Separate File Server Base URL for Public Disk
    |--------------------------------------------------------------------------
    */
    'cdn_url' => env('MEDIA_CDN_URL'),

    /*
    |--------------------------------------------------------------------------
    | Base Directory & Temporary Signed URL Expiration
    |--------------------------------------------------------------------------
    */
    'base_directory' => env('MEDIA_BASE_DIRECTORY', 'media'),
    'temporary_url_minutes' => (int) env('MEDIA_TEMP_URL_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Security: File Size Limits (KB) & Strict MIME/Extension Whitelist
    |--------------------------------------------------------------------------
    */
    'max_file_size_kb' => (int) env('MEDIA_MAX_FILE_SIZE_KB', 20480),

    'allowed_extensions' => [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv',
        'zip', 'rar', '7z',
        'mp4', 'webm', 'mp3', 'wav',
    ],

    'allowed_mimes' => [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'text/csv',
        'application/zip',
        'application/x-zip-compressed',
        'application/vnd.rar',
        'application/x-rar-compressed',
        'application/x-7z-compressed',
        'video/mp4',
        'video/webm',
        'audio/mpeg',
        'audio/wav',
    ],

    'blocked_extensions' => [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'html', 'htm', 'xhtml', 'js', 'mjs', 'cjs', 'svg', 'svgz',
        'exe', 'bat', 'cmd', 'sh', 'bash', 'ps1', 'dll', 'so', 'htaccess',
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Processing, Upload Cropping & Resize Variants (GD)
    |--------------------------------------------------------------------------
    | Modes: 'cover' (center crop to exact dimensions) | 'contain' (preserve aspect ratio)
    */
    'image' => [
        'auto_generate_variants' => (bool) env('MEDIA_AUTO_VARIANTS', true),
        'default_quality' => (int) env('MEDIA_IMAGE_QUALITY', 84),
        'convert_to_webp' => (bool) env('MEDIA_CONVERT_WEBP', false),
        'crop_on_upload' => (bool) env('MEDIA_CROP_ON_UPLOAD', false),
        'crop_aspect_ratio' => env('MEDIA_CROP_ASPECT_RATIO'),
        'variants' => [
            'thumb' => [
                'width' => 320,
                'height' => 320,
                'mode' => 'contain',
                'quality' => 84,
            ],
            'medium' => [
                'width' => 800,
                'height' => 600,
                'mode' => 'contain',
                'quality' => 84,
            ],
            'large' => [
                'width' => 1600,
                'height' => 1200,
                'mode' => 'contain',
                'quality' => 86,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */
    'per_page' => 24,
];
