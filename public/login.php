<?php
/**
 * Sign in for students and college staff (one form for both roles,
 * laid out like wireframe 16). After signing in, admins go to the admin
 * panel and students to their account, unless a safe ?next= address says
 * where they were heading.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

redirect_if_signed_in();

$next = safe_next($_POST['next'] ?? $_GET['next'] ?? null);
$email = '';
$error = '';

if (is_post()) {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($wait = login_lock_remaining()) {
        $error = 'Too many unsuccessful attempts. Please try again in ' . (int) ceil($wait / 60) . ' minute(s).';
    } elseif ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } elseif ($user = attempt_login($email, $password)) {
        login_user($user);
        if ($next) {
            header('Location: ' . $next, true, 303);
            exit;
        }
        redirect(home_for($user));
    } else {
        record_login_failure();
        $error = 'The email or password is incorrect.'; // same message for both cases
    }
}

$notice = take_flash('notice');
$title = 'Sign in';
$scripts = ['forms.js'];
require VIEW_DIR . '/auth-header.php';
?>
<section class="card auth-card" aria-labelledby="auth-title">
    <h1 id="auth-title">Sign in</h1>
    <p class="muted">Students: track your enquiries. College staff: manage content and admission enquiries.</p>

    <?php if ($notice): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif; ?>
    <div class="form-alert" role="alert" data-form-alert<?= $error ? '' : ' hidden' ?>><?= e($error) ?></div>

    <form method="post" action="<?= e(url('login.php')) ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" required autocomplete="username" placeholder="you@example.com"
                   value="<?= e($email) ?>" aria-describedby="email-error"<?= $error ? ' aria-invalid="true"' : '' ?>>
            <p class="field-error" id="email-error" data-error-for="email"></p>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   aria-describedby="password-error">
            <p class="field-error" id="password-error" data-error-for="password"></p>
            <label class="checkbox"><input type="checkbox" data-show-password="password"> Show password</label>
        </div>
        <button class="btn btn-primary btn-block" type="submit" data-loading-text="Signing in…">Sign in</button>
    </form>
    <p class="auth-foot">New student? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</section>
<?php require VIEW_DIR . '/auth-footer.php'; ?>
