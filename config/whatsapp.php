<?php

return [

    /*
    | The Baileys gateway (whatsapp-service/) that owns the WhatsApp socket.
    | Laravel calls it over HTTP; it calls back on the webhook route below.
    */
    'base_url'      => env('WHATSAPP_URL', 'http://127.0.0.1:3001'),
    'api_token'     => env('WHATSAPP_API_TOKEN', ''),
    'webhook_token' => env('WHATSAPP_WEBHOOK_TOKEN', ''),
    'timeout'       => (int) env('WHATSAPP_TIMEOUT', 15),

    /* How often the inbox page polls for new messages, in milliseconds. */
    'poll_ms' => (int) env('WHATSAPP_POLL_MS', 6000),

    /*
    | Canned replies now live in the wa_quick_replies table so the office can
    | edit them at /admin/whatsapp/settings. See App\Models\WaQuickReply.
    */

    /*
    | Media. The gateway refuses anything larger before it downloads it, so
    | keep max_mb in step with WA_MAX_MEDIA_MB in whatsapp-service/.env.
    */
    'media' => [
        'disk'   => env('WHATSAPP_MEDIA_DISK', 'local'),
        'max_mb' => (int) env('WHATSAPP_MAX_MEDIA_MB', 25),
        // Files older than this are deleted from the server (App\Support\OldWhatsAppMedia). 0 keeps them for ever.
        'keep_days' => (int) env('WHATSAPP_MEDIA_KEEP_DAYS', 30),
    ],

    /*
    | Web Push, so a new message reaches the phone with the panel closed.
    | Generate the pair once with `php artisan whatsapp:vapid` and paste it in.
    | The public key is handed to the browser; the private key never leaves here.
    */
    /*
    | Paced broadcasts (/admin/whatsapp/broadcasts). Baileys is not the official
    | API, so a fast bulk send can get the business number banned. These limits
    | are enforced on the server for every message, whatever the browser does.
    */
    'broadcast' => [
        // Messages per day: day 1, day 2, then every later day.
        'daily_ramp'  => [25, 40, 50],
        'hourly_cap'  => 18,
        // Random wait between two messages, in seconds.
        'gap_min'     => 90,
        'gap_max'     => 240,
        // Sending hours (IST), e.g. [['11:00', '13:00'], ['18:30', '20:30']].
        // Empty = no time limit: sending starts as soon as Start is pressed (user, 30 Nov 2026).
        'windows'     => [],
        // Auto-pause after this many failed sends in a row.
        'max_consecutive_failures' => 3,
        // Auto-pause when this many angry replies ("who is this", "spam") arrive in one day.
        'max_angry_per_day' => 3,
        // Chats with any message in this many days are skipped (a live conversation).
        'skip_active_days' => 7,
        // Picked at random per message, so no two messages are byte-identical.
        'greetings'   => ['Hi Sir', 'Hello Sir'],
        'regards'     => ['Regards', 'Thanks & Regards'],
    ],

    'vapid' => [
        'subject'     => env('WHATSAPP_VAPID_SUBJECT', 'mailto:dheer725@gmail.com'),
        'public_key'  => env('WHATSAPP_VAPID_PUBLIC_KEY', ''),
        'private_key' => env('WHATSAPP_VAPID_PRIVATE_KEY', ''),
    ],

];
