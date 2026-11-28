<?php

/*
|==========================================================================
| CORS Configuration — PERBAIKAN KEAMANAN
|==========================================================================
|
| SEBELUM: allowed_origins = ['*'] — semua domain luar bisa mengakses API
|          ini membuka celah Cross-Origin Request dari domain berbahaya.
|
| SESUDAH: Hanya domain aplikasi sendiri yang diizinkan.
|          Ganti APP_URL di .env dengan domain produksi Anda.
|
*/

return [
    // Hanya path API dan Sanctum CSRF yang terkena aturan CORS
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    /*
    |------------------------------------------------------------------
    | WAJIB DIUBAH sebelum deployment:
    | Ganti dengan domain produksi Anda, misalnya:
    | ['https://sidora.disnaker.lampungprov.go.id']
    |------------------------------------------------------------------
    */
    'allowed_origins' => [
        env('APP_URL', 'http://localhost'),
    ],

    'allowed_origins_patterns' => [],

    // Batasi header yang diizinkan — jangan pakai wildcard '*'
    'allowed_headers' => [
        'Content-Type',
        'X-Requested-With',
        'Authorization',
        'Accept',
        'X-XSRF-TOKEN',
    ],

    'exposed_headers' => [],

    // Cache preflight request selama 2 jam
    'max_age' => 7200,

    // Izinkan credentials (cookie/session) hanya jika diperlukan
    'supports_credentials' => true,
];
