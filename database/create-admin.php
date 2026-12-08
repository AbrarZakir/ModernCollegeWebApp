<?php
/**
 * Create an administrator account from the command line.
 *
 * Admins cannot register through the website (public sign-up always creates
 * a student account), so the first admin is created here.
 *
 * Usage (macOS XAMPP; on Windows use C:\xampp\php\php.exe):
 *   /Applications/XAMPP/xamppfiles/bin/php database/create-admin.php "Full Name" admin@example.edu
 *
 * The password is asked for interactively and is never shown or stored in
 * plain text. Run it from the project folder after importing schema.sql.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

function fail(string $message): never
{
    fwrite(STDERR, "Error: $message\n");
    exit(1);
}

// Decided once, before anything is read: checking later discards buffered input.
define('CAN_HIDE_INPUT', DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN));

function ask_hidden(string $prompt): string
{
    echo $prompt;
    $canHide = CAN_HIDE_INPUT; // hide typing in a real terminal
    if ($canHide) {
        shell_exec('stty -echo');
    }
    $value = rtrim((string) fgets(STDIN), "\r\n");
    if ($canHide) {
        shell_exec('stty echo');
        echo "\n";
    }
    return $value;
}

[$script, $name, $email] = array_pad($argv, 3, '');
if ($name === '' || $email === '') {
    fail("usage: php database/create-admin.php \"Full Name\" admin@example.edu");
}

$name = trim($name);
$email = mb_strtolower(trim($email));
$errors = validate_name($name, 'name') + validate_email($email, 'email');
if ($errors) {
    fail(implode(' ', $errors));
}

if (DIRECTORY_SEPARATOR !== '/') {
    echo "Note: the password will be visible while you type on Windows.\n";
}
$password = ask_hidden('Password (at least 8 characters): ');
if (strlen($password) < 8 || strlen($password) > 72) {
    fail('the password must be 8 to 72 characters long.');
}
if (ask_hidden('Repeat password: ') !== $password) {
    fail('the passwords do not match.');
}

try {
    db()->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)')
        ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), ROLE_ADMIN]);
} catch (PDOException $e) {
    if (db_error_code($e) === 1062) {
        fail("an account with the email $email already exists.");
    }
    fail('could not save the account: ' . $e->getMessage()
        . "\nIs MySQL running in XAMPP, and has database/schema.sql been imported?");
}

echo "Admin account created for $email. Sign in at login.php.\n";
