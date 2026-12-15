<?php
/**
 * Feature: Courses and Departments (wireframe 02 "Find your course").
 *
 * Search by course name, filter by department, sort, and 6 courses per page.
 * Works without JavaScript: the form submits ?q=&department=&sort=&page=
 * and the server shows the matching page. With JavaScript, courses.js does
 * the same instantly as you type and keeps the address bar in step.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$query = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$departmentSlug = (string) ($_GET['department'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'name');
$page = max(1, (int) ($_GET['page'] ?? 1));

$departments = active_departments();
if (!in_array($departmentSlug, array_column($departments, 'slug'), true)) {
    $departmentSlug = ''; // unknown department in the URL: show all
}
if (!isset(COURSE_SORTS[$sort])) {
    $sort = 'name';
}

// Every card is rendered (in sorted order) so the browser can re-filter
// without reloading; cards outside the current result page are hidden.
$courses = sort_courses(active_courses(), $sort);
$matching = array_values(array_filter($courses, static fn ($c) => course_matches($c, $query, $departmentSlug)));
$total = count($matching);
$pages = max(1, (int) ceil($total / COURSES_PER_PAGE));
$page = min($page, $pages);
$visible = array_flip(array_column(array_slice($matching, ($page - 1) * COURSES_PER_PAGE, COURSES_PER_PAGE), 'id'));

/** Catalog link that keeps the current search, department and sort. */
$pageUrl = static function (int $n) use ($query, $departmentSlug, $sort): string {
    $params = array_filter(['q' => $query, 'department' => $departmentSlug, 'sort' => $sort === 'name' ? '' : $sort, 'page' => $n > 1 ? $n : '']);
    return url('courses.php' . ($params ? '?' . http_build_query($params) : ''));
};

$title = 'Find your course';
$description = 'Search all courses by name, filter by department and compare the essentials before you enquire.';
$scripts = ['courses.js'];
$navActive = 'academics';
$academicPage = 'courses';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol><li><a href="<?= e(url()) ?>">Home</a></li><li aria-current="page">Academics</li></ol>
        </nav>
        <h1>Find your course</h1>
        <p class="lead">Browse programs and compare the essentials before you enquire.</p>
    </section>

    <?php require VIEW_DIR . '/academic-links.php'; ?>

    <form class="catalog-filters" id="catalog-filters" method="get" action="<?= e(url('courses.php')) ?>" role="search" aria-label="Course search">
        <div class="field">
            <label for="course-search">Search courses</label>
            <input type="search" id="course-search" name="q" value="<?= e($query) ?>"
                   placeholder="Search by course name" autocomplete="off" maxlength="100">
        </div>
        <div class="field">
            <label for="course-department">Department</label>
            <select id="course-department" name="department">
                <option value="">All departments</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= e($department['slug']) ?>"<?= $departmentSlug === $department['slug'] ? ' selected' : '' ?>>
                        <?= e($department['name']) ?> (<?= (int) $department['course_count'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Search</button>
        <?php if ($sort !== 'name'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>" data-sort-mirror><?php endif; ?>
    </form>

    <div class="results-bar">
        <p class="results-count" id="results-count" aria-live="polite"><?= $total ?> <?= $total === 1 ? 'course' : 'courses' ?></p>
        <form class="sort-field" method="get" action="<?= e(url('courses.php')) ?>">
            <?php if ($query !== ''): ?><input type="hidden" name="q" value="<?= e($query) ?>"><?php endif; ?>
            <?php if ($departmentSlug !== ''): ?><input type="hidden" name="department" value="<?= e($departmentSlug) ?>"><?php endif; ?>
            <label for="course-sort">Sort:</label>
            <select id="course-sort" name="sort">
                <?php foreach (COURSE_SORTS as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $sort === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-secondary btn-sm" type="submit">Sort</button></noscript>
        </form>
    </div>

    <div class="course-grid" id="course-grid" data-per-page="<?= COURSES_PER_PAGE ?>">
        <?php foreach ($courses as $course): ?>
            <?php $hidden = !isset($visible[$course['id']]); require VIEW_DIR . '/course-card.php'; ?>
        <?php endforeach; ?>
    </div>

    <div class="empty-state" id="empty-state"<?= $total ? ' hidden' : '' ?>>
        <h2>No courses found</h2>
        <p class="muted">Try a different name, or search all departments.</p>
        <a class="btn btn-secondary" id="clear-filters" href="<?= e(url('courses.php')) ?>">Clear filters</a>
    </div>

    <nav class="pagination" id="pagination" aria-label="Course pages"<?= $pages > 1 ? '' : ' hidden' ?>>
        <?php if ($page > 1): ?>
            <a href="<?= e($pageUrl($page - 1)) ?>" rel="prev">Previous</a>
        <?php else: ?>
            <span class="is-disabled" aria-disabled="true">Previous</span>
        <?php endif; ?>
        <?php for ($n = 1; $n <= $pages; $n++): ?>
            <?php if ($n === $page): ?>
                <span class="page-number" aria-current="page"><span class="visually-hidden">Page </span><?= $n ?></span>
            <?php else: ?>
                <a class="page-number" href="<?= e($pageUrl($n)) ?>"><span class="visually-hidden">Page </span><?= $n ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a href="<?= e($pageUrl($page + 1)) ?>" rel="next">Next</a>
        <?php else: ?>
            <span class="is-disabled" aria-disabled="true">Next</span>
        <?php endif; ?>
    </nav>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
