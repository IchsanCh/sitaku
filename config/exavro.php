<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun developer
    |--------------------------------------------------------------------------
    | Email (pisah koma) yang dapat pengecualian di halaman Integrasi API: bebas
    | isi alamat API dan boleh hapus integrasi. Email-nya harus sudah terverifikasi.
    */
    'dev_emails' => array_values(array_filter(array_map(
        fn ($email) => strtolower(trim($email)),
        explode(',', (string) env('EXAVRO_DEV_EMAILS', 'ichsanmuhammed01@gmail.com'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Tes koneksi API
    |--------------------------------------------------------------------------
    | Tombol "Tes koneksi" di halaman Integrasi API nembak API eksternal pakai
    | kredensial user. api_test_enabled = saklar fitur (false -> tombol hilang
    | dan route 404). api_test_timeout = batas tunggu respons, dalam detik --
    | sengaja lebih pendek dari timeout cron sync, karena user nunggu di layar.
    */
    'api_test_enabled' => (bool) env('EXAVRO_API_TEST_ENABLED', true),
    'api_test_timeout' => (int) env('EXAVRO_API_TEST_TIMEOUT', 10),

];