<?php
/** Public faculty directory, optionally filtered by department. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$departments = active_departments();
$filter = $_GET['department'] ?? '';
$departmentId = null;
if (!is_string($filter)) {
    abort(404, 'This department is unavailable.');
}
if ($filter !== '') {
    $selected = array_search($filter, array_column($departments, 'slug'), true);
    if ($selected === false) {
        abort(404, 'This department is unavailable.');
    }
    $departmentId = (int) $departments[$selected]['id'];
}
$faculty = active_faculty($departmentId);
$showFacultyDepartment = true;
$title = 'Faculty directory';
$navActive = 'academics';
$academicPage = 'faculty';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="<?= e(url()) ?>">Home</a></li><li aria-current="page">Faculty</li></ol></nav>
        <h1>Faculty directory</h1>
        <p class="lead">Find teaching staff and explore their areas of expertise.</p>
    </section>
    <?php require VIEW_DIR . '/academic-links.php'; ?>
    <?php if ($departments): ?>
        <form class="inline-filter" action="<?= e(url('faculty.php')) ?>" method="get">
            <div class="field">
                <label for="faculty-department">Department</label>
                <select id="faculty-department" name="department">
                    <option value="">All departments</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= e($department['slug']) ?>"<?= $filter === $department['slug'] ? ' selected' : '' ?>><?= e($department['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Apply filter</button>
        </form>
    <?php endif; ?>
    <section aria-labelledby="faculty-results">
        <h2 id="faculty-results" class="visually-hidden">Faculty profiles</h2>
        <?php if (!$faculty): ?>
            <div class="empty-state"><p>No faculty profiles are available<?= $departmentId !== null ? ' for this department' : '' ?>.</p></div>
        <?php else: ?>
            <div class="course-grid">
                <?php foreach ($faculty as $member): require VIEW_DIR . '/faculty-card.php'; endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
