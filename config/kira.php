<?php

return [
    // Nomor WhatsApp admin KIRA (format internasional tanpa +).
    'whatsapp_admin' => env('KIRA_WHATSAPP_ADMIN', '6281295031000'),

    // Landing page resmi.
    'landing_url' => env('KIRA_LANDING_URL', 'https://academykira.com'),

    // Token untuk endpoint operasional deploy (kosong = endpoint mati).
    'deploy_token' => env('DEPLOY_TOKEN'),
];
