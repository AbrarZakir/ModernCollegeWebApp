<?php
/**
 * Small shared helpers: configuration, URLs, output escaping, redirects,
 * flash messages, CSRF protection, error pages and form-field markup.
 */

declare(strict_types=1);

const PUBLIC_DIR = __DIR__ . '/../public';
const VIEW_DIR   = __DIR__ . '/views';

/* ---------------------------------------------------------------- config */

function config(string $key)
{
    static $config = null;
    $config ??= require __DIR__ . '/config.php';
    return $config[$key] ?? null;
}

/* ------------------------------------------------------------------ URLs */

/**
 * URL path of the public/ folder as the browser sees it.
 * '' when public/ is the web root, '/391_Project/public' inside XAMPP htdocs.
 * Worked out from the running script, so no configuration is needed and it
 * also works through symlinks.
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $public = realpath(PUBLIC_DIR) ?: '';
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '';
    $relative = ($public !== '' && str_starts_with($script, $public))
        ? str_replace('\\', '/', substr($script, strlen($public)))   // e.g. /admin/index.php
        : '';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = ($relative !== '' && str_ends_with($scriptName, $relative))
        ? substr($scriptName, 0, -strlen($relative))
        : '';
    return $base = rtrim($base, '/');
}

/** Link to a page inside public/, e.g. url('courses.php?department=arts'). */
function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Link to a file in public/assets/, with a version so browsers refresh changed files. */
function asset(string $path): string
{
    $file = PUBLIC_DIR . '/assets/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $version;
}

/** Current page file relative to public/, used to highlight the active menu item. */
function current_page(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $page = substr($path, strlen(base_path())) ?: '/';
    return $page === '/' ? '/index.php' : $page;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/**
 * A "next" address is only followed when it is a path on this site.
 * Blocks open redirects such as ?next=//evil.example or ?next=https://...
 */
function safe_next(?string $next): ?string
{
    if ($next === null || $next === '') {
        return null;
    }
    $prefix = base_path() . '/';
    if (!str_starts_with($next, $prefix) || str_starts_with($next, '//')
        || str_contains($next, '\\') || preg_match('/[\x00-\x1F]/', $next)) {
        return null;
    }
    return $next;
}

/* --------------------------------------------------------------- output */

/** Escape text for HTML. Use for every value printed into a page. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format a UTC database timestamp in the configured display timezone. */
function format_date(?string $utc, string $format = 'j M Y'): string
{
    if (!$utc) {
        return '';
    }
    $date = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return $date->setTimezone(new DateTimeZone(config('timezone')))->format($format);
}

/** "48 months" -> "4 years", "18 months" -> "1 year 6 months". */
function format_duration(int $months): string
{
    $years = intdiv($months, 12);
    $rest = $months % 12;
    $parts = [];
    if ($years) {
        $parts[] = $years . ' ' . ($years === 1 ? 'year' : 'years');
    }
    if ($rest) {
        $parts[] = $rest . ' ' . ($rest === 1 ? 'month' : 'months');
    }
    return implode(' ', $parts);
}

/** Split a TEXT column stored as "one item per line" into a list. */
function lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
}

/* --------------------------------------------------------- site settings */

/** Value from the site_settings table (address, phone, ...). Never throws. */
function setting(string $key, string $default = ''): string
{
    static $settings = null;
    if ($settings === null) {
        try {
            $settings = db()->query('SELECT setting_key, setting_value FROM site_settings')
                ->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable) {
            $settings = []; // keep error pages working when the database is down
        }
    }
    $value = trim((string) ($settings[$key] ?? ''));
    return $value !== '' ? $value : $default;
}

function college_name(): string
{
    return setting('college_name', (string) config('app_name'));
}

/* ------------------------------------------------------- flash messages */

/** Store a message for the next page view (after a redirect). */
function flash(string $key, $value): void
{
    $_SESSION['_flash'][$key] = $value;
}

function take_flash(string $key)
{
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

/* ------------------------------------------------------------------ CSRF */

function csrf_token(): string
{
    return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Every POST handler calls this first. Stops forged cross-site form posts. */
function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(419, 'Your session expired or the form was out of date. Please go back, reload the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ----------------------------------------------------------- error pages */

function abort(int $status, string $message = ''): never
{
    $titles = [
        400 => 'Bad request', 403 => 'Access denied', 404 => 'Page not found',
        405 => 'Method not allowed', 419 => 'Session expired', 429 => 'Too many requests',
        500 => 'Something went wrong',
    ];
    http_response_code($status);
    $title = $titles[$status] ?? 'Error';
    $message = $message !== '' ? $message : match ($status) {
        403 => 'You do not have permission to view this page.',
        404 => 'The page you were looking for does not exist or has moved.',
        default => 'Please try again later.',
    };
    require VIEW_DIR . '/error.php';
    exit;
}

/* ------------------------------------------------------ form field markup */

/** Value previously typed into a form field, escaped for an attribute. */
function old(array $old, string $name): string
{
    return e(is_string($old[$name] ?? null) ? $old[$name] : '');
}

/** aria attributes that connect a field to its hint and error message. */
function field_aria(array $errors, string $name, bool $hasHint = false): string
{
    $ids = trim(($hasHint ? "$name-hint " : '') . "$name-error");
    $attrs = ' aria-describedby="' . e($ids) . '"';
    if (isset($errors[$name])) {
        $attrs .= ' aria-invalid="true"';
    }
    return $attrs;
}

/** The error line under a field. Always rendered so JavaScript can fill it in. */
function field_error(array $errors, string $name): string
{
    return '<p class="field-error" id="' . e($name) . '-error" data-error-for="' . e($name) . '">'
        . e($errors[$name] ?? '') . '</p>';
}
