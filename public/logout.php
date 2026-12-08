<?php
/**
 * Sign out. Only accepts POST with a valid CSRF token, so another site
 * cannot sign a visitor out with a hidden link or image.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

if (!is_post()) {
    header('Allow: POST');
    abort(405, 'Use the Sign out button to sign out.');
}
verify_csrf();
logout_user();

session_start(); // a fresh session to carry the message below
flash('notice', 'You have been signed out.');
redirect('login.php');
