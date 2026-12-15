<?php
/** "My account" for signed-in students: own enquiries and profile details. */

declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

$user = require_student();
$enquiries = enquiries_for_user((int) $user['id']);
$success = take_flash('success');

$title = 'My account';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol><li><a href="<?= e(url()) ?>">Home</a></li><li aria-current="page">My account</li></ol>
        </nav>
        <h1>Hello, <?= e(strtok($user['full_name'], ' ')) ?></h1>
        <p class="lead">Track your admission enquiries and manage your details.</p>
    </section>

    <?php if ($success): ?><p class="notice notice-success" role="status"><?= e($success) ?></p><?php endif; ?>

    <div class="account-layout section-tight">
        <section aria-labelledby="enquiries-title">
            <div class="section-head">
                <h2 id="enquiries-title">My enquiries</h2>
                <a class="btn btn-primary" href="<?= e(url('enquiry.php')) ?>">New enquiry</a>
            </div>

            <?php if (!$enquiries): ?>
                <div class="empty-state">
                    <h3>No enquiries yet</h3>
                    <p class="muted">When you send an admission enquiry while signed in, it appears here with its status.</p>
                    <a class="btn btn-secondary" href="<?= e(url('courses.php')) ?>">Browse courses</a>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <caption class="visually-hidden">My admission enquiries</caption>
                        <thead>
                            <tr><th scope="col">Reference</th><th scope="col">Course</th><th scope="col">Department</th><th scope="col">Sent</th><th scope="col">Status</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($enquiries as $enquiry): ?>
                            <tr>
                                <td data-label="Reference"><span class="mono"><?= e($enquiry['reference_no']) ?></span></td>
                                <td data-label="Course">
                                    <?php if ($enquiry['course_visible']): ?>
                                        <a href="<?= e(url('course.php?slug=' . rawurlencode($enquiry['course_slug']))) ?>"><?= e($enquiry['course_name']) ?></a>
                                    <?php else: ?>
                                        <?= e($enquiry['course_name']) ?>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Department"><?= e($enquiry['department_name']) ?></td>
                                <td data-label="Sent"><?= e(format_date($enquiry['created_at'])) ?></td>
                                <td data-label="Status"><span class="status status-<?= e($enquiry['status']) ?>"><?= e(ENQUIRY_STATUSES[$enquiry['status']] ?? $enquiry['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small muted">Received: we have your enquiry. Contacted: our team has been in touch. Closed: the enquiry is complete.</p>
            <?php endif; ?>
        </section>

        <aside class="card profile-card" aria-labelledby="profile-title">
            <h2 id="profile-title">My details</h2>
            <dl>
                <div><dt>Name</dt><dd><?= e($user['full_name']) ?></dd></div>
                <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
                <div><dt>Phone</dt><dd><?= e($user['phone'] ?: 'Not given') ?></dd></div>
                <div><dt>Member since</dt><dd><?= e(format_date($user['created_at'])) ?></dd></div>
            </dl>
            <div class="button-row">
                <a class="btn btn-secondary btn-sm" href="<?= e(url('account/profile.php')) ?>">Edit profile</a>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('account/saved.php')) ?>">Saved courses</a>
            </div>
        </aside>
    </div>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
