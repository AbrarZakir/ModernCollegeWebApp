<?php
/**
 * Admin dashboard (wireframe 17; role 'admin' only): totals, enquiry
 * follow-up counts, recent admission enquiries and newest accounts.
 * Links to the enquiry inbox and individual follow-up records.
 */

declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

$admin = require_admin();

$stats = db()->query(
    "SELECT
        (SELECT COUNT(*) FROM admission_enquiries)                                    AS total_enquiries,
        (SELECT COUNT(*) FROM courses c JOIN departments d ON d.id = c.department_id
          WHERE c.is_active = 1 AND d.is_active = 1)                                    AS active_courses,
        (SELECT COUNT(*) FROM news WHERE status = 'published' AND published_at <= UTC_TIMESTAMP()) AS published_news,
        (SELECT COUNT(*) FROM events WHERE status = 'published' AND ends_at >= UTC_TIMESTAMP()) AS upcoming_events,
        (SELECT COUNT(*) FROM admission_enquiries WHERE status = 'new')               AS status_new,
        (SELECT COUNT(*) FROM admission_enquiries WHERE status = 'contacted')         AS status_contacted,
        (SELECT COUNT(*) FROM admission_enquiries WHERE status = 'closed')            AS status_closed,
        (SELECT COUNT(*) FROM users WHERE role = 'user')                              AS students"
)->fetch();

$enquiries = db()->query(
    'SELECT e.id, e.reference_no, e.full_name, e.email, e.phone, e.status, e.created_at, e.user_id,
            c.name AS course_name, d.name AS department_name
       FROM admission_enquiries e
       JOIN courses c     ON c.id = e.course_id
       JOIN departments d ON d.id = e.preferred_department_id
      ORDER BY e.created_at DESC, e.id DESC
      LIMIT 10'
)->fetchAll();

$users = db()->query(
    'SELECT full_name, email, role, is_active, last_login_at, created_at
       FROM users ORDER BY created_at DESC, id DESC LIMIT 8'
)->fetchAll();

$title = 'Dashboard';
$adminActive = 'dashboard';
require VIEW_DIR . '/admin-header.php';
?>
<h1>Dashboard</h1>
<p class="lead">An overview of college content and admissions activity.</p>

<div class="stat-grid">
    <div class="stat"><span class="stat-label">Total enquiries</span><span class="stat-value"><?= (int) $stats['total_enquiries'] ?></span></div>
    <div class="stat"><span class="stat-label">Active courses</span><span class="stat-value"><?= (int) $stats['active_courses'] ?></span></div>
    <div class="stat"><span class="stat-label">Published news</span><span class="stat-value"><?= (int) $stats['published_news'] ?></span></div>
    <div class="stat"><span class="stat-label">Upcoming events</span><span class="stat-value"><?= (int) $stats['upcoming_events'] ?></span></div>
</div>

<h2>Enquiry follow-up</h2>
<div class="followup-grid">
    <div class="followup"><span>New</span><span><?= (int) $stats['status_new'] ?></span></div>
    <div class="followup"><span>Contacted</span><span><?= (int) $stats['status_contacted'] ?></span></div>
    <div class="followup"><span>Closed</span><span><?= (int) $stats['status_closed'] ?></span></div>
</div>

<div class="section-head"><h2>Recent admission enquiries</h2><a href="<?= e(url('admin/enquiries.php')) ?>">View all enquiries</a></div>
<?php if (!$enquiries): ?>
    <p class="muted">No enquiries yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <caption class="visually-hidden">Ten most recent admission enquiries</caption>
            <thead>
                <tr><th scope="col">Student</th><th scope="col">Contact</th><th scope="col">Course</th><th scope="col">Status</th><th scope="col">Received</th><th scope="col">Reference</th></tr>
            </thead>
            <tbody>
            <?php foreach ($enquiries as $enquiry): ?>
                <tr>
                    <td data-label="Student"><?= e($enquiry['full_name']) ?><?= $enquiry['user_id'] ? '' : ' <span class="tag">Guest</span>' ?></td>
                    <td data-label="Contact"><a href="mailto:<?= e($enquiry['email']) ?>"><?= e($enquiry['email']) ?></a><br><span class="small muted"><?= e($enquiry['phone']) ?></span></td>
                    <td data-label="Course"><?= e($enquiry['course_name']) ?><br><span class="small muted"><?= e($enquiry['department_name']) ?></span></td>
                    <td data-label="Status"><span class="status status-<?= e($enquiry['status']) ?>"><?= e(ucfirst($enquiry['status'])) ?></span></td>
                    <td data-label="Received"><?= e(format_date($enquiry['created_at'], 'j M Y, H:i')) ?></td>
                    <td data-label="Reference"><a class="mono" href="<?= e(url('admin/enquiry.php?id=' . (int) $enquiry['id'])) ?>"><?= e($enquiry['reference_no']) ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h2>Newest accounts <span class="muted small">(<?= (int) $stats['students'] ?> students)</span></h2>
<div class="table-wrap">
    <table class="data-table">
        <caption class="visually-hidden">Newest accounts</caption>
        <thead>
            <tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Last sign-in</th><th scope="col">Joined</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $row): ?>
            <tr>
                <td data-label="Name"><?= e($row['full_name']) ?></td>
                <td data-label="Email"><?= e($row['email']) ?></td>
                <td data-label="Role"><span class="tag<?= $row['role'] === ROLE_ADMIN ? ' tag-admin' : '' ?>"><?= $row['role'] === ROLE_ADMIN ? 'Admin' : 'Student' ?></span></td>
                <td data-label="Status"><?= $row['is_active'] ? 'Active' : 'Deactivated' ?></td>
                <td data-label="Last sign-in"><?= e($row['last_login_at'] ? format_date($row['last_login_at'], 'j M Y, H:i') : 'Never') ?></td>
                <td data-label="Joined"><?= e(format_date($row['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require VIEW_DIR . '/admin-footer.php'; ?>
