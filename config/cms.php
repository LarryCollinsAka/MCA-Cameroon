<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seed publication status
    |--------------------------------------------------------------------------
    |
    | Status given to the placeholder content created by CmsFoundationSeeder.
    | Null means: "published" in local and testing environments so the design
    | can be reviewed, and "draft" everywhere else so that nothing unverified
    | is ever shown on a real site until the institution approves it.
    |
    | Allowed values: draft, in_review, approved, published.
    |
    */

    'seed_status' => env('CMS_SEED_STATUS'),

    /*
    |--------------------------------------------------------------------------
    | Media library
    |--------------------------------------------------------------------------
    |
    | Allowed file types and size limits (in kilobytes) per kind of media.
    | Anything not listed is refused. SVG and HTML are deliberately absent
    | because they can carry scripts. Files are stored under random names.
    |
    | Large video and audio need the web server and PHP limits raised as well
    | (upload_max_filesize, post_max_size, client_max_body_size) and Livewire's
    | temporary upload rules (config/livewire.php).
    |
    */

    'media' => [
        'disk' => env('CMS_MEDIA_DISK', 'public'),

        'types' => [
            'image' => ['png', 'jpg', 'jpeg', 'webp', 'gif'],
            'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt'],
            'video' => ['mp4', 'webm'],
            'audio' => ['mp3', 'm4a', 'ogg', 'wav'],
        ],

        'mime_types' => [
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'webp' => ['image/webp'],
            'gif' => ['image/gif'],

            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xls' => ['application/vnd.ms-excel'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'ppt' => ['application/vnd.ms-powerpoint'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
            'csv' => ['text/csv', 'text/plain', 'application/csv'],
            'txt' => ['text/plain'],

            'mp4' => ['video/mp4'],
            'webm' => ['video/webm'],

            'mp3' => ['audio/mpeg', 'audio/mp3'],
            'm4a' => ['audio/mp4', 'audio/x-m4a'],
            'ogg' => ['audio/ogg', 'application/ogg'],
            'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave'],
        ],

        'max_kb' => [
            'image' => 5120,
            'document' => 20480,
            'video' => 204800,
            'audio' => 102400,
        ],
    ],

];
