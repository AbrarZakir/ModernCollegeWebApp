<?php
/** Edit the signed-in student's name and optional phone number. */
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/student-profile.php';

$user = require_student();
header('Cache-Control: no-store');
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    abort(405);
}

$saved = ['full_name' => $user['full_name'], 'phone' => $user['phone']];
$draft = $saved;
$errors = [];
$conflict = false;
$formError = '';

if (is_post()) {
    verify_csrf();
    [$draft, $errors] = validate_student_profile($_POST);
    $revision = $_POST['revision'] ?? '';
    $conflict = !is_string($revision) || !hash_equals(student_profile_revision($saved), $revision);
    if (!$conflict && !$errors) {
        try {
            $result = save_student_profile((int) $user['id'], $draft, $revision);
            if ($result['saved']) {
                flash('success', 'Profile updated.');
                redirect('account/');
            }
            if ($result['current'] === null) {
                abort(403, 'This student account is no longer available.');
            }
            $saved = $result['current'];
            $conflict = true;
        } catch (PDOException $error) {
            error_log((string) $error);
            http_response_code(503);
            $formError = 'Your profile could not be saved. Please try again.';
        }
    }
    if ($conflict) {
        http_response_code(409);
    }
}

$title = 'Edit profile';
$scripts = ['forms.js'];
require VIEW_DIR . '/header.php';
?>
<div class="container narrow">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="<?= e(url()) ?>">Home</a></li>
                <li><a href="<?= e(url('account/')) ?>">My account</a></li>
                <li aria-current="page">Edit profile</li>
            </ol>
        </nav>
        <h1>Edit profile</h1>
        <p class="lead">We use your name and phone number to prefill new admission enquiries.</p>
    </section>
    <form class="card profile-card" method="post" action="<?= e(url('account/profile.php')) ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="revision" value="<?= e(student_profile_revision($saved)) ?>">
        <?php if ($conflict): ?>
            <div class="form-alert" role="alert">
                <p>Your profile changed since you opened this form. Review the saved details before saving your draft again.</p>
                <dl>
                    <div><dt>Saved name</dt><dd><?= e($saved['full_name']) ?></dd></div>
                    <div><dt>Saved phone</dt><dd><?= e($saved['phone'] ?? 'Not given') ?></dd></div>
                </dl>
            </div>
        <?php endif; ?>
        <div class="form-alert" role="alert" data-form-alert<?= $errors || $formError !== '' ? '' : ' hidden' ?>>
            <?= e($formError !== '' ? $formError : ($errors ? 'Please correct the highlighted fields.' : '')) ?>
        </div>
        <div class="field">
            <label for="full_name">Full name <span class="req" aria-hidden="true">*</span></label>
            <input id="full_name" name="full_name" type="text" required minlength="2" maxlength="100" autocomplete="name"
                   value="<?= old($draft, 'full_name') ?>"<?= field_aria($errors, 'full_name') ?>>
            <?= field_error($errors, 'full_name') ?>
        </div>
        <div class="field">
            <label for="phone">Phone <span class="optional">(optional)</span></label>
            <input id="phone" name="phone" type="tel" maxlength="30" autocomplete="tel" data-phone
                   value="<?= old($draft, 'phone') ?>"<?= field_aria($errors, 'phone', true) ?>>
            <p class="field-hint" id="phone-hint">Use 7 to 15 digits. A leading + is allowed.</p>
            <?= field_error($errors, 'phone') ?>
        </div>
        <div class="button-row">
            <button class="btn btn-primary" type="submit" data-loading-text="Saving…">Save profile</button>
            <a class="btn btn-secondary" href="<?= e(url('account/')) ?>">Cancel</a>
        </div>
    </form>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
