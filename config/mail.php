<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send any email
    | messages sent by your application. Alternative mailers may be setup
    | and used as needed; however, this mailer will be used by default.
    |
    */

    'default' => env('MAIL_MAILER', 'smtp'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers to be used while
    | sending an e-mail. You will specify which one you are using for your
    | mailers below. You are free to add additional mailers as required.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses",
    |            "postmark", "log", "array", "failover"
    |
    */

    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'host' => env('MAIL_HOST', ''),
            'port' => env('MAIL_PORT', 587),
             'encryption' => env('MAIL_ENCRYPTION', ''),
            #'encryption' => env('MAIL_ENCRYPTION', 'tls'),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'stream' => [
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ],
    ],
            
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'mailgun' => [
            'transport' => 'mailgun',
        ],

        'postmark' => [
            'transport' => 'postmark',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -t -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all e-mails sent by your application to be sent from
    | the same address. Here, you may specify a name and address that is
    | used globally for all e-mails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS') ?: 'alerts@adwiseri.com',
        'name' => env('MAIL_FROM_NAME') ?: 'Adwiseri',
    ],

    'reply_to' => [
        // Empty .env values must not wipe the default — use ?: so blank MAIL_REPLY_TO_ADDRESS still becomes care@
        'address' => env('MAIL_REPLY_TO_ADDRESS') ?: 'care@adwiseri.com',
        'name' => env('MAIL_REPLY_TO_NAME') ?: 'Adwiseri Support',
    ],

    'notifications' => [
        'admin_recipients' => array_values(array_filter(array_map(
            'trim',
            explode(',', env('MAIL_ADMIN_NOTIFICATIONS') ?: 'care@adwiseri.com')
        ))),
        // Subscription purchase / upgrade / renewal confirmations are sent from this address.
        'billing_from' => env('MAIL_BILLING_FROM_ADDRESS') ?: 'care@adwiseri.com',
        'alerts_from' => env('MAIL_ALERTS_FROM_ADDRESS') ?: (env('MAIL_FROM_ADDRESS') ?: 'alerts@adwiseri.com'),
        // Bcc on every client / associate invoice email (and other platform mail) for admin archive.
        'alerts_bcc' => env('MAIL_ALERTS_BCC') ?: 'alerts@adwiseri.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Two-Factor Authentication (OTP)
    |--------------------------------------------------------------------------
    |
    | A 6-digit OTP is emailed to the admin whenever they log in. Besides the
    | admin's own email, a copy is always sent to the static security mailbox(es)
    | below.
    |
    | 👉 ADD / CHANGE THE STATIC EMAIL HERE (comma-separate for more than one),
    |    or set ADMIN_2FA_STATIC_EMAIL in your .env file.
    |
    */

    'admin_2fa' => [
        'static_recipients' => array_values(array_filter(array_map(
            'trim',
            explode(',', env('ADMIN_2FA_STATIC_EMAIL', 'nanta1811@gmail.com'))
        ))),
        'otp_ttl_minutes' => (int) env('ADMIN_2FA_OTP_TTL', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Markdown Mail Settings
    |--------------------------------------------------------------------------
    |
    | If you are using Markdown based email rendering, you may configure your
    | theme and component paths here, allowing you to customize the design
    | of the emails. Or, you may simply stick with the Laravel defaults!
    |
    */

    'markdown' => [
        'theme' => 'default',

        'paths' => [
            resource_path('views/vendor/mail'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Broadcast Queue Settings
    |--------------------------------------------------------------------------
    |
    | Large broadcasts are processed in background queue jobs. Each job sends
    | a chunk of recipients, then queues the next chunk after a short delay.
    |
    */

    'broadcast_chunk_size' => env('MAIL_BROADCAST_CHUNK_SIZE', 300),
    'broadcast_chunk_delay_seconds' => env('MAIL_BROADCAST_CHUNK_DELAY', 2),
    'broadcast_max_recipients' => env('MAIL_BROADCAST_MAX_RECIPIENTS', 0),

    // Emails a subscriber may send per day to pasted "Marketing - Potential Clients" lists.
    'broadcast_marketing_daily_limit' => env('MAIL_BROADCAST_MARKETING_DAILY_LIMIT', 5000),

    /*
    | Check that an email's domain can receive mail (DNS) before saving it. Turn off with
    | MAIL_VERIFY_EMAIL_DOMAINS=false on a server without internet / DNS access.
    */
    'verify_email_domains' => env('MAIL_VERIFY_EMAIL_DOMAINS', true),

];
