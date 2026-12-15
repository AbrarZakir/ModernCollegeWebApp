<?php
/**
 * Accounts and access control.
 *
 * Roles (users.role):
 *   admin - college staff: admin panel, all enquiries.
 *   user  - a student who registered: own account and own enquiries.
 *
 * The session stores only the user id. The user is re-read from the
 * database on every request, so deactivating an account or changing its
 * role takes effect immediately.
 */

declare(strict_types=1);

const ROLE_ADMIN = 'admin';
const ROLE_USER  = 'user';

/** The signed-in user (id, full_name, email, phone, role) or null. */
function current_user(): ?array
{
    static $loaded = false, $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT id, full_name, email, phone, role, created_at
           FROM users WHERE id = ? AND is_active = 1'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch() ?: null;
    if ($user === null) {
        unset($_SESSION['user_id']); // account removed or deactivated
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? null) === ROLE_ADMIN;
}

/** Where each role lands after signing in. */
function home_for(array $user): string
{
    return $user['role'] === ROLE_ADMIN ? 'admin/' : 'account/';
}

/** Send guests to the sign-in page, then back here afterwards. */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('notice', 'Please sign in to continue.');
        redirect('login.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? url()));
    }
    return $user;
}

/** Admin-only pages. Checked on the server; hiding a link is not enough. */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== ROLE_ADMIN) {
        abort(403, 'This area is for college staff only.');
    }
    return $user;
}

/** Student account pages share the same sign-in and role checks. */
function require_student(): array
{
    $user = require_login();
    if ($user['role'] !== ROLE_USER) {
        redirect(home_for($user));
    }
    return $user;
}

/** Pages such as Sign in and Register make no sense when already signed in. */
function redirect_if_signed_in(): void
{
    if ($user = current_user()) {
        redirect(home_for($user));
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);           // new session id: prevents session fixation
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['_csrf'], $_SESSION['login_failures']);
    db()->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?')
        ->execute([$user['id']]);
}

function logout_user(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $params['path'],
        'secure' => $params['secure'], 'httponly' => true, 'samesite' => $params['samesite'],
    ]);
    session_destroy();
}

/* ------------------------------------------------------------- sign in */

/** Seconds left on a sign-in lock for this browser session (0 = not locked). */
function login_lock_remaining(): int
{
    $f = $_SESSION['login_failures'] ?? null;
    if (!$f || $f['count'] < config('login_max_attempts')) {
        return 0;
    }
    return max(0, $f['last'] + config('login_lock_seconds') - time());
}

function record_login_failure(): void
{
    $f = $_SESSION['login_failures'] ?? ['count' => 0, 'last' => 0];
    if ($f['count'] >= config('login_max_attempts') && login_lock_remaining() === 0) {
        $f['count'] = 0; // the lock expired: start counting again
    }
    $_SESSION['login_failures'] = ['count' => $f['count'] + 1, 'last' => time()];
}

/**
 * Check an email and password. Returns the user row, or null.
 * The same answer is given for "no such email" and "wrong password", and a
 * password check always runs, so the response does not reveal which
 * email addresses have accounts.
 */
function attempt_login(string $email, string $password): ?array
{
    $stmt = db()->prepare(
        'SELECT id, full_name, email, role, password_hash, is_active FROM users WHERE email = ?'
    );
    $stmt->execute([mb_strtolower(trim($email))]);
    $user = $stmt->fetch();

    $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    $valid = password_verify($password, $hash);
    if (!$user || !$valid || !$user['is_active']) {
        return null;
    }
    // Upgrade the hash automatically if PHP's default algorithm changes.
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    return $user;
}

/* ------------------------------------------------------------ register */

/**
 * Validate the registration form. Returns [clean data, errors by field].
 * The same rules run in the browser (public/assets/js/forms.js).
 */
function validate_registration(array $in): array
{
    $data = [
        'full_name' => trim((string) ($in['full_name'] ?? '')),
        'email'     => mb_strtolower(trim((string) ($in['email'] ?? ''))),
        'phone'     => trim((string) ($in['phone'] ?? '')),
        'password'  => (string) ($in['password'] ?? ''),
    ];
    $confirm = (string) ($in['password_confirm'] ?? '');
    $errors = [];

    $errors += validate_name($data['full_name'], 'full_name');
    $errors += validate_email($data['email'], 'email');
    if ($data['phone'] !== '') {
        $errors += validate_phone($data['phone'], 'phone');
    }
    if (strlen($data['password']) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    } elseif (strlen($data['password']) > 72) {
        $errors['password'] = 'Use 72 characters or fewer.';
    }
    if (!isset($errors['password']) && $confirm !== $data['password']) {
        $errors['password_confirm'] = 'The passwords do not match.';
    }

    $data['phone'] = $data['phone'] === '' ? null : $data['phone']; // empty optional field -> NULL
    return [$data, $errors];
}

/**
 * Create a student account. The role is always 'user': it is never read
 * from the submitted form. Returns the new user id, or null if the email
 * is already registered.
 */
function register_user(array $data): ?int
{
    try {
        db()->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)'
        )->execute([
            $data['full_name'], $data['email'], $data['phone'],
            password_hash($data['password'], PASSWORD_DEFAULT), ROLE_USER,
        ]);
    } catch (PDOException $e) {
        if (db_error_code($e) === 1062) {
            return null; // duplicate email
        }
        throw $e;
    }
    return (int) db()->lastInsertId();
}
