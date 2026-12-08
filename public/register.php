<?php
/**
 * Student registration (same minimal layout as Sign in). Every account
 * created here has role 'user'; admin accounts are created with
 * database/create-admin.php.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

redirect_if_signed_in();

$old = [];
$errors = [];

if (is_post()) {
    verify_csrf();
    $old = $_POST;
    unset($old['password'], $old['password_confirm']); // never echo passwords back
    [$data, $errors] = validate_registration($_POST);

    if (!$errors) {
        $id = register_user($data);
        if ($id === null) {
            $errors['email'] = 'An account with this email already exists. Try signing in instead.';
        } else {
            login_user(['id' => $id]);
            flash('success', 'Welcome, ' . $data['full_name'] . '! Your account is ready.');
            redirect('account/');
        }
    }
}

$title = 'Create an account';
$scripts = ['forms.js'];
require VIEW_DIR . '/auth-header.php';
?>
<section class="card auth-card" aria-labelledby="auth-title">
    <h1 id="auth-title">Create a student account</h1>
    <p class="muted">Track your admission enquiries and fill in forms faster.</p>

    <div class="form-alert" role="alert" data-form-alert<?= $errors ? '' : ' hidden' ?>>
        <?= $errors ? 'Please correct the highlighted fields.' : '' ?>
    </div>

    <form method="post" action="<?= e(url('register.php')) ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="full_name">Full name <span class="req" aria-hidden="true">*</span></label>
            <input id="full_name" name="full_name" type="text" required minlength="2" maxlength="100"
                   autocomplete="name" value="<?= old($old, 'full_name') ?>"<?= field_aria($errors, 'full_name') ?>>
            <?= field_error($errors, 'full_name') ?>
        </div>
        <div class="field">
            <label for="email">Email address <span class="req" aria-hidden="true">*</span></label>
            <input id="email" name="email" type="email" required maxlength="254" placeholder="you@example.com"
                   autocomplete="email" value="<?= old($old, 'email') ?>"<?= field_aria($errors, 'email') ?>>
            <?= field_error($errors, 'email') ?>
        </div>
        <div class="field">
            <label for="phone">Phone <span class="optional">(optional)</span></label>
            <input id="phone" name="phone" type="tel" maxlength="30" data-phone
                   autocomplete="tel" value="<?= old($old, 'phone') ?>"<?= field_aria($errors, 'phone') ?>>
            <?= field_error($errors, 'phone') ?>
        </div>
        <div class="field">
            <label for="password">Password <span class="req" aria-hidden="true">*</span></label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="72"
                   autocomplete="new-password"<?= field_aria($errors, 'password', true) ?>>
            <p class="field-hint" id="password-hint">At least 8 characters.</p>
            <?= field_error($errors, 'password') ?>
        </div>
        <div class="field">
            <label for="password_confirm">Confirm password <span class="req" aria-hidden="true">*</span></label>
            <input id="password_confirm" name="password_confirm" type="password" required
                   autocomplete="new-password" data-match="password"<?= field_aria($errors, 'password_confirm') ?>>
            <?= field_error($errors, 'password_confirm') ?>
            <label class="checkbox"><input type="checkbox" data-show-password="password password_confirm"> Show passwords</label>
        </div>
        <button class="btn btn-primary btn-block" type="submit" data-loading-text="Creating account…">Create account</button>
    </form>
    <p class="auth-foot">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
</section>
<?php require VIEW_DIR . '/auth-footer.php'; ?>
