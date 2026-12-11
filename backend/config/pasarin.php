<?php

return [
    'demo_accounts' => (bool) env('PASARIN_DEMO_ACCOUNTS', false),
    // Isi '*' hanya bila aplikasi berada di balik reverse proxy hosting.
    'trusted_proxies' => env('TRUSTED_PROXIES'),
];
