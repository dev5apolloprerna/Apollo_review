<?php

/*
 * Three fully separate authentication contexts:
 *   web      -> business customers & customer staff (users table)        /login
 *   reseller -> reseller staff (reseller_users table)                    /reseller/login
 *   admin    -> Apollo administrators (admins table)                     /admin/login
 * Separate tables mean a customer credential can never authenticate on another guard.
 */
return [
    'defaults' => ['guard' => 'web', 'passwords' => 'users'],

    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'users'],
        'reseller' => ['driver' => 'session', 'provider' => 'reseller_users'],
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
    ],

    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => App\Models\User::class],
        'reseller_users' => ['driver' => 'eloquent', 'model' => App\Models\ResellerUser::class],
        'admins' => ['driver' => 'eloquent', 'model' => App\Models\Admin::class],
    ],

    'passwords' => [
        'users' => ['provider' => 'users', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
        'reseller_users' => ['provider' => 'reseller_users', 'table' => 'reseller_password_reset_tokens', 'expire' => 60, 'throttle' => 60],
        'admins' => ['provider' => 'admins', 'table' => 'admin_password_reset_tokens', 'expire' => 30, 'throttle' => 120],
    ],

    'password_timeout' => 10800,
];
