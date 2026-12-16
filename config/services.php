<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Team Meetings: online meeting rooms are created on this Jitsi Meet server (free, no API key).
    'team_meetings' => [
        'base_url' => env('TEAM_MEETING_BASE_URL', 'https://meet.jit.si'),
    ],

    // Admin Settings > Price Tiers: lets the admin switch the price plans between 5 tables and 4 boxes.
    // Off unless PRICE_TIER_LAYOUT_SWITCH=true (turned on on the demo server first, for testing).
    'price_tiers' => [
        'layout_switch' => filter_var(env('PRICE_TIER_LAYOUT_SWITCH', false), FILTER_VALIDATE_BOOLEAN),
    ],

    // Resources > Demo Videos: a YouTube or Vimeo link, or a direct .mp4 / .webm link.
    'demo_video' => [
        'url' => env('DEMO_VIDEO_URL', ''),
        'title' => env('DEMO_VIDEO_TITLE', 'adwiseri product demo'),
    ],

    'calendly' => [
        'pat' => env('CALENDLY_PAT'),
        'base_url' => env('CALENDLY_BASE_URL', 'https://api.calendly.com'),
    ],

    'sms_gateway' => [
        'url' => env('SMS_GATEWAY_URL'),
        'token' => env('SMS_GATEWAY_TOKEN'),
    ],

];
