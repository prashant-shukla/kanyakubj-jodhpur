<?php

/*
| Fallback details for the Samaj. Anything saved in Admin > Settings wins over these.
*/

return [
    'name' => 'कान्यकुब्ज ब्राह्मण समाज (रजि.), जोधपुर',
    'short_name' => 'कान्यकुब्ज ब्राह्मण समाज',
    'email' => 'Kanyakubjbrahminsamaj5@gmail.com',
    'phones' => ['9509119053', '9828100574', '9251392192', '9460273951'],
    'timezone' => 'Asia/Kolkata',
    'latitude' => 26.2389,
    'longitude' => 73.0243,
    'colors' => [
        'primary' => '#8c1d18',
        'secondary' => '#f4a018',
    ],
    // Must match the code in public/theme_1/img/upi-qr.svg. A QR uploaded in the admin settings replaces both.
    'upi' => [
        'id' => 'yespay.jodsjccb00019@yesbankltd',
        'link' => 'upi://pay?mc=8661&pa=yespay.jodsjccb00019@yesbankltd&pn=KANYAKUBJ%20BRAHMAN%20SAMAJ%20JODHPUR',
    ],

    // Membership fees in rupees, until an admin sets others.
    'fees' => ['annual' => 501, 'lifetime' => 5100],

    'bank' => [
        'बैंक का नाम' => 'Jodhpur Central District Co-op Bank Ltd',
        'खाताधारक' => 'Kanya Kubj Brahman Samaj Jodhpur',
        'खाता संख्या' => '26001101120007842',
        'आईएफएससी कोड' => 'RSCB0026001',
        'शाखा कोड' => '26001',
    ],

    // Parts of the site that can be switched off in .env. Their saved data stays and comes back when switched on again.
    'features' => [
        'business' => filter_var(env('FEATURE_BUSINESS', true), FILTER_VALIDATE_BOOL),
        'matrimonial' => filter_var(env('FEATURE_MATRIMONIAL', true), FILTER_VALIDATE_BOOL),
    ],

    // NexaChat bot shown on the public pages. Leave empty for no chat.
    'chatbot_id' => env('NEXACHAT_BOT_ID'),

    // Used by AdminUserSeeder. Set both in .env, then run: php artisan db:seed --class=AdminUserSeeder
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Cloudflare's published ranges (cloudflare.com/ips). Needed to see each visitor's own IP address.
    'trusted_proxies' => [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ],
];
