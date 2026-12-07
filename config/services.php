<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_DEFAULT_CHANNEL'),
        ],
    ],

    'books' => [
        // Google Books API
        'google_key' => env('GOOGLE_BOOKS_API_KEY'),
        'google_base' => env('GOOGLE_BOOKS_BASE_URL', 'https://www.googleapis.com/books/v1'),

        // Gutendex / Project Gutenberg
        'gutendex_base' => env('GUTENDEX_BASE_URL', 'https://gutendex.com'),

        'timeout' => env('BOOK_API_TIMEOUT', 4),
        'cache_ttl' => env('BOOK_API_CACHE_TTL', 1800),
        'allowed_hosts' => env('ALLOWED_BOOK_HOSTS', 'gutendex.com,www.gutenberg.org,gutenberg.org,books.google.com,www.googleapis.com,www.mirrorservice.org,mirrorservice.org,openlibrary.org,covers.openlibrary.org,archive.org,id.wikisource.org'),
    ],

];
