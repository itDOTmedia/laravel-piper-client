<?php

return [
    'base_url' => env('PIPER_BASE_URL'),

    // Licence of the GDI Mandant, sent as Piper-Connection header
    'connection' => env('PIPER_CONNECTION'),

    'timeout' => env('PIPER_TIMEOUT', 30),
];
