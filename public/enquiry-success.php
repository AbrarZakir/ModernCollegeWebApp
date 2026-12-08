<?php
/**
 * Enquiry confirmation (wireframe 15). The reference comes from the
 * session (set once by enquiry.php), never from the URL, so nobody can
 * look up other people's enquiries.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$reference = take_flash('enquiry_reference');
if (!$reference) {
    redirect('enquiry.php');
}
$user = current_user();

$title = 'Enquiry received';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="confirm-card" aria-labelledby="confirm-title">
        <span class="pill pill-dark">Enquiry received</span>
        <h1 id="confirm-title">Thank you for getting in touch.</h1>
        <p>Our admissions team will review your enquiry and contact you using the details you provided.</p>
        <p class="reference-box">
            <span class="small muted">Your reference number</span>
            <span class="reference"><?= e($reference) ?></span>
        </p>
        <p class="small muted">Please quote this number if you contact the admissions office.</p>
        <p class="button-row">
            <?php if ($user): ?>
                <a class="btn btn-primary" href="<?= e(url('account/')) ?>">View my enquiries</a>
                <a class="btn btn-secondary" href="<?= e(url('courses.php')) ?>">Explore more courses</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= e(url('courses.php')) ?>">Explore more courses</a>
                <a class="btn btn-secondary" href="<?= e(url()) ?>">Back to home</a>
            <?php endif; ?>
        </p>
        <?php if (!$user): ?>
            <p class="small"><a href="<?= e(url('register.php')) ?>">Create an account</a> to track the status of future enquiries.</p>
        <?php endif; ?>
    </section>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
