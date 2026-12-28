<?php

return [
    // Nomor WhatsApp admin KIRA (format internasional tanpa +).
    'whatsapp_admin' => env('KIRA_WHATSAPP_ADMIN', '6281295031000'),

    // Landing page resmi.
    'landing_url' => env('KIRA_LANDING_URL', 'https://academykira.com'),

    // Hari pertama kelas reguler (jawaban Pak Andi, 16 Des 2026). Tampil di kotak "Langkah berikutnya".
    'first_class_date' => env('KIRA_FIRST_CLASS_DATE', '2027-01-19'),

    // Token untuk endpoint operasional deploy (kosong = endpoint mati).
    'deploy_token' => env('DEPLOY_TOKEN'),

    // Akun Admin pertama (dibuat sekali oleh kira:bootstrap-admin bila tabel users kosong).
    'initial_admin_email' => env('INITIAL_ADMIN_EMAIL'),
    'initial_admin_password' => env('INITIAL_ADMIN_PASSWORD'),
];
