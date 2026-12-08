<?php
/**
 * Application settings.
 *
 * The defaults match a fresh XAMPP install (user "root", no password).
 * Any value can be overridden with an environment variable of the same
 * name, e.g. DB_PASS, without editing this file.
 */

declare(strict_types=1);

$env = static fn (string $name, string $default): string =>
    (getenv($name) !== false && getenv($name) !== '') ? (string) getenv($name) : $default;

return [
    // Shown when site_settings.college_name is empty.
    'app_name' => $env('APP_NAME', 'College'),

    // true shows error details in the browser. Keep false on a public server.
    'debug' => $env('APP_DEBUG', '1') === '1',

    // Timezone used to DISPLAY dates. The database always stores UTC.
    'timezone' => $env('APP_TIMEZONE', 'UTC'),

    'db' => [
        'host'     => $env('DB_HOST', '127.0.0.1'),
        'port'     => $env('DB_PORT', '3306'),
        'name'     => $env('DB_NAME', 'college_website'),
        'user'     => $env('DB_USER', 'root'),
        'pass'     => $env('DB_PASS', ''),
        // Optional: connect through a Unix socket instead of host/port.
        'socket'   => $env('DB_SOCKET', ''),
    ],

    // Seconds a visitor must wait between two enquiries.
    'enquiry_cooldown' => 30,

    // Failed sign-ins allowed per browser session before a short lock.
    'login_max_attempts' => 5,
    'login_lock_seconds' => 300,
];
