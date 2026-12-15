<?php
/** Staff catalog lists for academic records. */
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
$admin = require_admin();
require __DIR__ . '/../../app/admin-catalog.php';

$section = catalog_input($_GET, 'section');
if (!isset(CATALOG_SECTIONS[$section])) {
    abort(404);
}

$isCourses = $section === 'courses';
$isFaculty = $section === 'faculty';
$isNews = $section === 'news';
$isPublishing = $isNews || $section === 'events';
$hasDepartment = catalog_has_department($section);
$title = ucfirst($section);
$recordLabel = CATALOG_SECTIONS[$section];
$adminActive = $section;
$listPath = catalog_admin_url($section);
$result = catalog_admin_list($section, $_GET);
$departments = $hasDepartment ? catalog_departments() : [];
$visibilityOptions = catalog_visibility_options($section);
$resultLabel = $isNews ? 'news articles' : ($isFaculty ? 'faculty profiles' : $section);
$dateLabel = $isNews ? 'Publication time' : 'Starts';
$pageUrl = static function (int $page) use ($listPath, $result): string {
    $params = ['q' => $result['q'], 'visibility' => $result['visibility'], 'department' => $result['department'], 'page' => $page];
    return url($listPath . '&' . http_build_query(array_filter($params, static fn ($value) => $value !== '' && $value !== 0)));
};
$success = take_flash('catalog_saved_' . $section);

require VIEW_DIR . '/admin-header.php';
?>
<div class="section-head">
    <h1><?= e($title) ?></h1>
    <a class="btn btn-primary" href="<?= e(url(catalog_admin_url($section, edit: true))) ?>">Add <?= e(strtolower($recordLabel)) ?></a>
</div>
<?php if ($success): ?><p class="notice notice-success" role="status"><?= e($success) ?></p><?php endif; ?>

<form class="admin-filters admin-catalog-filters" method="get" action="<?= e(url('admin/catalog.php')) ?>" role="search" aria-label="Search <?= e($section) ?>">
    <input type="hidden" name="section" value="<?= e($section) ?>">
    <div class="field">
        <label for="q">Search <?= e($section) ?></label>
        <input type="search" id="q" name="q" value="<?= e($result['q']) ?>" maxlength="100" placeholder="<?= $isFaculty ? 'Name or designation' : ($isPublishing ? 'Title or URL slug' : 'Name or URL slug') ?>">
    </div>
    <div class="field">
        <label for="visibility"><?= $isPublishing ? 'Status' : 'Visibility' ?></label>
        <select id="visibility" name="visibility">
            <option value="">All records</option>
            <?php foreach ($visibilityOptions as $value => $text): ?>
                <option value="<?= e($value) ?>"<?= $result['visibility'] === $value ? ' selected' : '' ?>><?= e($text) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($hasDepartment): ?>
        <div class="field">
            <label for="department">Department</label>
            <select id="department" name="department">
                <option value="">All departments</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= (int) $department['id'] ?>"<?= $result['department'] === (int) $department['id'] ? ' selected' : '' ?>>
                        <?= e($department['name']) ?><?= $department['is_active'] ? '' : ' (inactive)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="button-row">
        <button type="submit" class="btn btn-primary">Apply filters</button>
        <a class="btn btn-secondary" href="<?= e(url($listPath)) ?>">Clear filters</a>
    </div>
</form>

<p class="muted"><?= $result['total'] ?> <?= e($result['total'] === 1 ? strtolower($recordLabel) : $resultLabel) ?> found</p>
<?php if (!$result['rows']): ?>
    <div class="empty-state"><h2>No <?= e($resultLabel) ?> found</h2><p>Try a different search or clear the filters.</p></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table admin-catalog-table">
            <caption class="visually-hidden"><?= e($title) ?>, page <?= $result['page'] ?> of <?= $result['pages'] ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e($recordLabel) ?></th>
                    <?php if ($hasDepartment): ?>
                        <th scope="col">Department</th>
                        <?php if ($isCourses): ?><th scope="col">Level</th><?php endif; ?>
                    <?php elseif ($isPublishing): ?>
                        <th scope="col"><?= e($dateLabel) ?></th>
                    <?php else: ?>
                        <th scope="col">Courses</th>
                    <?php endif; ?>
                    <th scope="col"><?= $isPublishing ? 'Status' : 'Visibility' ?></th><th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['rows'] as $row): ?>
                    <?php
                    if ($isPublishing) {
                        $visible = (bool) $row['is_public'];
                        $status = $isNews && $row['status'] === 'published' && !$visible ? 'Scheduled' : ucfirst($row['status']);
                    } else {
                        $visible = $row['is_active'] && (!$hasDepartment || $row['department_active']);
                        $status = $visible ? 'Active' : ($row['is_active'] ? 'Hidden by department' : 'Inactive');
                    }
                    ?>
                    <tr>
                        <td data-label="<?= e($recordLabel) ?>"><div><strong><?= e($row['name']) ?></strong><div class="small muted"><?= e($row['slug'] ?? $row['designation']) ?></div></div></td>
                        <?php if ($hasDepartment): ?>
                            <td data-label="Department"><?= e($row['department_name']) ?></td>
                            <?php if ($isCourses): ?><td data-label="Level"><?= e(COURSE_LEVELS[$row['level']]) ?></td><?php endif; ?>
                        <?php elseif ($isPublishing): ?>
                            <td data-label="<?= e($dateLabel) ?>"><?= e($row['date'] ? format_date($row['date'], 'j M Y, H:i T') : '—') ?></td>
                        <?php else: ?>
                            <td data-label="Courses"><a href="<?= e(url(catalog_admin_url('courses') . '&department=' . (int) $row['id'])) ?>"><?= (int) $row['course_count'] ?><span class="visually-hidden"> courses in <?= e($row['name']) ?></span></a></td>
                        <?php endif; ?>
                        <td data-label="<?= $isPublishing ? 'Status' : 'Visibility' ?>"><div><span class="tag"><?= e($status) ?></span>
                            <?php if ($isCourses && $row['is_featured']): ?><div class="small muted">Featured</div><?php endif; ?>
                        </div></td>
                        <td data-label="Actions"><div class="admin-row-actions">
                            <a href="<?= e(url(catalog_admin_url($section, (int) $row['id'], edit: true))) ?>">Edit<span class="visually-hidden"> <?= e($row['name']) ?></span></a>
                            <?php if ($visible && $isCourses): ?>
                                <a href="<?= e(url('course.php?slug=' . rawurlencode($row['slug']))) ?>">View<span class="visually-hidden"> <?= e($row['name']) ?></span></a>
                            <?php elseif ($visible && $section === 'departments'): ?>
                                <a href="<?= e(url('department.php?slug=' . rawurlencode($row['slug']))) ?>">View<span class="visually-hidden"> <?= e($row['name']) ?></span></a>
                            <?php elseif ($visible && $isPublishing): ?>
                                <a href="<?= e(url(($isNews ? 'article.php' : 'event.php') . '?slug=' . rawurlencode($row['slug']))) ?>">View<span class="visually-hidden"> <?= e($row['name']) ?></span></a>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination" aria-label="<?= e($title) ?> pages">
            <?php if ($result['page'] > 1): ?><a rel="prev" href="<?= e($pageUrl($result['page'] - 1)) ?>">Previous</a><?php endif; ?>
            <span aria-current="page">Page <?= $result['page'] ?> of <?= $result['pages'] ?></span>
            <?php if ($result['page'] < $result['pages']): ?><a rel="next" href="<?= e($pageUrl($result['page'] + 1)) ?>">Next</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require VIEW_DIR . '/admin-footer.php'; ?>
