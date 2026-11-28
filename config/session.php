<?php

use Illuminate\Support\Str;

/*
|==========================================================================
| Session Configuration — PERBAIKAN KEAMANAN
|==========================================================================
|
| Perbaikan yang diterapkan vs bug 419:
| - Nama cookie SESSION_COOKIE tidak lagi random per-request (itu bug!)
|   Sekarang pakai nama statis dari .env, fallback ke 'sidora_sid'
| - expire_on_close diubah ke false agar session tidak mati tiba-tiba
|   (expire_on_close=true menyebabkan CSRF token tidak ditemukan saat reload)
| - Semua pengaturan keamanan lainnya dipertahankan
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Session Driver
    |--------------------------------------------------------------------------
    | Gunakan 'database' di production untuk kontrol session yang lebih baik.
    | Untuk development lokal: 'file' sudah cukup.
    |--------------------------------------------------------------------------
    */
    'driver' => env('SESSION_DRIVER', 'file'),

    /*
    |--------------------------------------------------------------------------
    | Session Lifetime — 60 menit
    |--------------------------------------------------------------------------
    */
    'lifetime' => env('SESSION_LIFETIME', 60),

    /*
    |--------------------------------------------------------------------------
    | Expire On Close
    |--------------------------------------------------------------------------
    | PERBAIKAN BUG 419: Diubah ke false.
    | expire_on_close=true menyebabkan session mati setelah browser navigation
    | tertentu di beberapa browser, sehingga CSRF token tidak lagi valid.
    | Lifetime 60 menit sudah cukup sebagai pengganti.
    |--------------------------------------------------------------------------
    */
    'expire_on_close' => false,

    /*
    |--------------------------------------------------------------------------
    | Session Encryption
    |--------------------------------------------------------------------------
    | Data session di server dienkripsi menggunakan APP_KEY.
    | Mencegah kebocoran data jika seseorang mendapat akses ke storage/sessions.
    |--------------------------------------------------------------------------
    */
    'encrypt' => true,

    'files' => storage_path('framework/sessions'),

    'connection' => env('SESSION_CONNECTION'),

    'table' => 'sessions',

    'store' => env('SESSION_STORE'),

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Name
    |--------------------------------------------------------------------------
    | PERBAIKAN BUG 419: Nama cookie harus STATIS — tidak boleh random per-request!
    | Str::random() di sini dieksekusi setiap config di-load = nama cookie beda
    | setiap saat = CSRF token tidak pernah cocok = error 419.
    | Gunakan nama statis dari .env, fallback ke 'sidora_sid'.
    |--------------------------------------------------------------------------
    */
    'cookie' => env('SESSION_COOKIE', 'sidora_sid'),

    'path' => '/',

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | HTTPS Only Cookies
    |--------------------------------------------------------------------------
    | Di local (HTTP): SESSION_SECURE_COOKIE=false (default)
    | Di production (HTTPS): set SESSION_SECURE_COOKIE=true di .env
    |--------------------------------------------------------------------------
    */
    'secure' => env('SESSION_SECURE_COOKIE', false),

    /*
    |--------------------------------------------------------------------------
    | HTTP Access Only — Mencegah JavaScript mengakses cookie session
    |--------------------------------------------------------------------------
    */
    'http_only' => true,

    /*
    |--------------------------------------------------------------------------
    | Same-Site Cookies
    |--------------------------------------------------------------------------
    | 'lax' dipilih karena 'strict' bisa memutus session saat user klik link
    | dari email atau situs lain (misalnya redirect setelah reset password).
    | 'lax' masih melindungi dari serangan CSRF cross-site yang umum.
    |--------------------------------------------------------------------------
    */
    'same_site' => env('SESSION_SAME_SITE', 'lax'),

];
