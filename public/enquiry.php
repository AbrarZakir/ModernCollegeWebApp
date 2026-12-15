<?php
/**
 * Feature: Admission Enquiry Form (wireframe 14).
 *
 * Fields: name, phone, email, preferred department, course of interest,
 * previous education, message. Validated in the browser (forms.js) and
 * again here on the server. On success the visitor is redirected to the
 * confirmation page (Post/Redirect/Get, so a refresh cannot resend it).
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$user = current_user();
$departments = enquiry_form_options();
$errors = [];
$formError = '';

if (is_post()) {
    verify_csrf();
    $old = $_POST;
    [$data, $errors] = validate_enquiry($_POST);

    $lastSent = (int) ($_SESSION['last_enquiry_at'] ?? 0);
    $wait = $lastSent + config('enquiry_cooldown') - time();
    if (($_POST['website'] ?? '') !== '') {
        // Honeypot: a hidden field people never fill in, but spam bots do.
        $formError = 'Your enquiry could not be sent. Please try again.';
    } elseif ($wait > 0) {
        $formError = "You have just sent an enquiry. Please wait $wait seconds before sending another.";
    } elseif (!$errors) {
        $reference = create_enquiry($data, $user ? (int) $user['id'] : null);
        if ($reference !== null) {
            $_SESSION['last_enquiry_at'] = time();
            flash('enquiry_reference', $reference);
            redirect('enquiry-success.php');
        }
        $errors['course_id'] = 'This course is no longer available. Please choose another.';
        $departments = enquiry_form_options();
    }
    if ($errors && !$formError) {
        $formError = count($errors) === 1
            ? 'Please correct the highlighted field.'
            : 'Please correct the ' . count($errors) . ' highlighted fields.';
    }
} else {
    // Signed-in students get their details filled in for them.
    $old = [
        'full_name' => $user['full_name'] ?? '',
        'email'     => $user['email'] ?? '',
        'phone'     => $user['phone'] ?? '',
    ];
    // Arriving from a course page (?course=slug) preselects that course.
    $slug = (string) ($_GET['course'] ?? '');
    foreach ($departments as $department) {
        foreach ($department['courses'] as $course) {
            if ($course['slug'] === $slug) {
                $old['department_id'] = (string) $department['id'];
                $old['course_id'] = (string) $course['id'];
            }
        }
    }
}

$selectedDepartment = (string) ($old['department_id'] ?? '');
$selectedCourse = (string) ($old['course_id'] ?? '');
$admissionsPhone = setting('admissions_phone', setting('contact_phone'));
$admissionsEmail = setting('admissions_email', setting('contact_email'));

$title = 'Admission enquiry';
$description = 'Send an enquiry and our admissions team will help with your questions.';
$scripts = ['forms.js', 'enquiry.js'];
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol><li><a href="<?= e(url()) ?>">Home</a></li><li aria-current="page">Admission enquiry</li></ol>
        </nav>
        <h1>Let&rsquo;s talk about your future</h1>
        <p class="lead">Send an enquiry and our admissions team will help with your questions.</p>
    </section>

    <div class="enquiry-layout section-tight">
        <aside class="support-panel" aria-labelledby="support-title">
            <h2 id="support-title">Admissions support</h2>
            <p>Not sure which program suits you? Tell us about your interests and educational background.</p>
            <?php if ($admissionsPhone || $admissionsEmail): ?>
                <div class="support-contact">
                    <?php if ($admissionsPhone): ?>
                        <strong><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $admissionsPhone)) ?>"><?= e($admissionsPhone) ?></a></strong>
                    <?php endif; ?>
                    <?php if ($admissionsEmail): ?><a href="mailto:<?= e($admissionsEmail) ?>"><?= e($admissionsEmail) ?></a><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if (!$user): ?>
                <p class="small">
                    <a href="<?= e(url('login.php?next=' . rawurlencode(url('enquiry.php')))) ?>">Sign in</a> or
                    <a href="<?= e(url('register.php')) ?>">create an account</a> to track your enquiries. You can also continue as a guest.
                </p>
            <?php endif; ?>
            <p class="small muted">This form requests information. It does not confirm admission or reserve a place.</p>
        </aside>

        <form method="post" action="<?= e(url('enquiry.php')) ?>" novalidate data-validate aria-labelledby="form-title">
            <?= csrf_field() ?>
            <h2 class="form-title" id="form-title">Your information</h2>
            <p class="small muted">Fields marked <span aria-hidden="true">*</span><span class="visually-hidden">with an asterisk</span> are required.</p>
            <div class="form-alert" role="alert" data-form-alert<?= $formError ? '' : ' hidden' ?>><?= e($formError) ?></div>

            <div class="form-grid">
                <div class="field">
                    <label for="full_name">Full name <span class="req" aria-hidden="true">*</span></label>
                    <input id="full_name" name="full_name" type="text" required minlength="2" maxlength="100" placeholder="Your full name"
                           autocomplete="name" value="<?= old($old, 'full_name') ?>"<?= field_aria($errors, 'full_name') ?>>
                    <?= field_error($errors, 'full_name') ?>
                </div>
                <div class="field">
                    <label for="phone">Phone <span class="req" aria-hidden="true">*</span></label>
                    <input id="phone" name="phone" type="tel" required maxlength="30" data-phone placeholder="Your phone number"
                           autocomplete="tel" value="<?= old($old, 'phone') ?>"<?= field_aria($errors, 'phone') ?>>
                    <?= field_error($errors, 'phone') ?>
                </div>
                <div class="field field-full">
                    <label for="email">Email <span class="req" aria-hidden="true">*</span></label>
                    <input id="email" name="email" type="email" required maxlength="254" placeholder="you@example.com"
                           autocomplete="email" value="<?= old($old, 'email') ?>"<?= field_aria($errors, 'email') ?>>
                    <?= field_error($errors, 'email') ?>
                </div>
                <div class="field">
                    <label for="department_id">Preferred department <span class="req" aria-hidden="true">*</span></label>
                    <select id="department_id" name="department_id" required<?= field_aria($errors, 'department_id') ?>>
                        <option value="">Select a department</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?= (int) $department['id'] ?>"<?= $selectedDepartment === (string) $department['id'] ? ' selected' : '' ?>><?= e($department['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'department_id') ?>
                </div>
                <div class="field">
                    <label for="course_id">Course <span class="req" aria-hidden="true">*</span></label>
                    <!-- Without JavaScript all courses are listed, grouped by department.
                         enquiry.js narrows the list to the chosen department. -->
                    <select id="course_id" name="course_id" required<?= field_aria($errors, 'course_id') ?>>
                        <option value="">Select a course</option>
                        <?php foreach ($departments as $department): ?>
                            <optgroup label="<?= e($department['name']) ?>" data-department="<?= (int) $department['id'] ?>">
                                <?php foreach ($department['courses'] as $course): ?>
                                    <option value="<?= (int) $course['id'] ?>"<?= $selectedCourse === (string) $course['id'] ? ' selected' : '' ?>><?= e($course['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'course_id') ?>
                </div>
                <div class="field field-full">
                    <label for="previous_education">Previous education <span class="req" aria-hidden="true">*</span></label>
                    <textarea id="previous_education" name="previous_education" rows="2" required minlength="2" maxlength="1000"
                              placeholder="Your most recent qualification, school or college, and year"
                              data-counter<?= field_aria($errors, 'previous_education') ?>><?= old($old, 'previous_education') ?></textarea>
                    <?= field_error($errors, 'previous_education') ?>
                </div>
                <div class="field field-full">
                    <label for="message">Message <span class="optional">(optional)</span></label>
                    <textarea id="message" name="message" rows="4" maxlength="2000" placeholder="What would you like to know?"
                              data-counter<?= field_aria($errors, 'message') ?>><?= old($old, 'message') ?></textarea>
                    <?= field_error($errors, 'message') ?>
                </div>
            </div>

            <!-- Honeypot: hidden from people, often filled in by spam bots. -->
            <div class="hp-field" aria-hidden="true">
                <label for="website">Leave this field empty</label>
                <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>

            <p class="form-privacy">Your contact information will be used to respond to this enquiry.</p>
            <button class="btn btn-primary" type="submit" data-loading-text="Sending…">Submit enquiry</button>
        </form>
    </div>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
