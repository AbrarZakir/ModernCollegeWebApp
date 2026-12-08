<?php
/**
 * Loaded at the top of every page: settings, helpers, database, session,
 * security headers and error handling.
 *
 * The app/ folder sits outside public/ so its files can never be opened
 * directly in a browser (app/.htaccess also denies access under XAMPP).
 */

declare(strict_types=1);

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/validation.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/catalog.php';
require __DIR__ . '/enquiries.php';
require __DIR__ . '/content.php';

mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');

if (PHP_SAPI !== 'cli') {
    // Session cookie: not readable by JavaScript, not sent on cross-site posts.
    $https = ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('college_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Content-Type: text/html; charset=UTF-8');

    // Uncaught errors show a friendly page; details only in debug mode.
    set_exception_handler(static function (Throwable $e): void {
        error_log((string) $e);
        $message = 'Please try again in a moment.';
        if ($e instanceof PDOException && in_array(db_error_code($e), [0, 1044, 1045, 1049, 2002], true)) {
            $message = 'The site cannot reach its database. Check that MySQL is running in the XAMPP '
                . 'control panel and that database/schema.sql has been imported (see README.md).';
        }
        if (config('debug')) {
            $message .= "\n\n" . get_class($e) . ': ' . $e->getMessage()
                . ' in ' . basename($e->getFile()) . ':' . $e->getLine();
        }
        abort(500, $message);
    });
}
