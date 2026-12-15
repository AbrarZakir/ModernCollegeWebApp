<?php
/** Enquiry inbox: server-side search, filters and pagination (wireframe 18). */
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
$admin = require_admin();
require __DIR__ . '/../../app/admin-enquiries.php';
header('Cache-Control: no-store');

$filters = admin_enquiry_filters($_GET);
$result = admin_enquiry_list($filters);
$departments = admin_enquiry_departments();
$staff = enquiry_staff(false);
$pageUrl = static function (int $page) use ($filters): string {
    return url('admin/enquiries.php?' . http_build_query(array_filter(array_replace($filters, ['page' => $page]))));
};
$title = 'Admission enquiries';
$adminActive = 'enquiries';
require VIEW_DIR . '/admin-header.php';
?>
<h1>Admission enquiries</h1>
<p class="lead">Find enquiries, assign follow-up and keep a private history of your team's work.</p>

<form method="get" action="<?= e(url('admin/enquiries.php')) ?>" class="admin-filters" role="search" aria-label="Search enquiries">
    <div class="field">
        <label for="q">Search enquiries</label>
        <input type="search" id="q" name="q" maxlength="100" value="<?= e($filters['q']) ?>" placeholder="Name, email or reference">
    </div>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach (ADMIN_ENQUIRY_STATUSES as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $filters['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="department">Department</label>
        <select id="department" name="department">
            <option value="">All departments</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= (int) $department['id'] ?>"<?= $filters['department'] === (int) $department['id'] ? ' selected' : '' ?>><?= e($department['name']) ?><?= $department['is_active'] ? '' : ' (inactive)' ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="owner">Assigned to</label>
        <select id="owner" name="owner">
            <option value="">Anyone</option>
            <option value="unassigned"<?= $filters['owner'] === 'unassigned' ? ' selected' : '' ?>>Unassigned</option>
            <?php foreach ($staff as $person): ?>
                <option value="<?= (int) $person['id'] ?>"<?= $filters['owner'] === (string) $person['id'] ? ' selected' : '' ?>><?= e($person['full_name']) ?><?= $person['is_active'] ? '' : ' (inactive)' ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="button-row"><button type="submit" class="btn btn-primary">Apply filters</button><a class="btn btn-secondary" href="<?= e(url('admin/enquiries.php')) ?>">Clear filters</a></div>
</form>

<p class="muted"><?= $result['total'] ?> <?= $result['total'] === 1 ? 'enquiry' : 'enquiries' ?> found · Newest first</p>
<?php if (!$result['rows']): ?>
    <div class="empty-state"><h2>No enquiries found</h2><p>Try a different search or clear the filters.</p></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table admin-enquiry-table">
            <caption class="visually-hidden">Admission enquiries, page <?= $result['page'] ?> of <?= $result['pages'] ?></caption>
            <thead><tr><th scope="col">Reference</th><th scope="col">Student</th><th scope="col">Course</th><th scope="col">Status</th><th scope="col">Assigned to</th><th scope="col">Received</th></tr></thead>
            <tbody>
            <?php foreach ($result['rows'] as $row): ?>
                <tr>
                    <td data-label="Reference"><a class="mono" href="<?= e(url('admin/enquiry.php?id=' . (int) $row['id'])) ?>"><?= e($row['reference_no']) ?></a></td>
                    <td data-label="Student"><div><?= e($row['full_name']) ?><div class="small muted"><?= e($row['email']) ?></div></div></td>
                    <td data-label="Course"><div><?= e($row['course_name']) ?><div class="small muted"><?= e($row['department_name']) ?></div></div></td>
                    <td data-label="Status"><span class="status status-<?= e($row['status']) ?>"><?= e(ADMIN_ENQUIRY_STATUSES[$row['status']]) ?></span></td>
                    <td data-label="Assigned to"><?= e($row['handler_name'] ?? 'Unassigned') ?></td>
                    <td data-label="Received"><?= e(format_date($row['created_at'], 'j M Y, H:i')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination" aria-label="Enquiry pages">
            <?php if ($result['page'] > 1): ?><a rel="prev" href="<?= e($pageUrl($result['page'] - 1)) ?>">Previous</a><?php endif; ?>
            <span aria-current="page">Page <?= $result['page'] ?> of <?= $result['pages'] ?></span>
            <?php if ($result['page'] < $result['pages']): ?><a rel="next" href="<?= e($pageUrl($result['page'] + 1)) ?>">Next</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require VIEW_DIR . '/admin-footer.php'; ?>
