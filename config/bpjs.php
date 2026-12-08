<?php

// Simulasi API BPJS. Default memakai API publik JSONPlaceholder sebagai "API pendukung".
return [
    'url' => env('BPJS_API_URL', 'https://jsonplaceholder.typicode.com'),
    'timeout' => (int) env('BPJS_API_TIMEOUT', 5),
    'retries' => (int) env('BPJS_API_RETRIES', 2),
];
