<?php
/** Department profile with related courses and faculty. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$slug = $_GET['slug'] ?? '';
$department = is_string($slug) && preg_match('/^[a-z0-9-]{1,120}$/D', $slug)
    ? find_active_department($slug) : null;
if ($department === null) {
    abort(404, 'This department is unavailable.');
}

$departmentId = (int) $department['id'];
$courses = active_courses(departmentId: $departmentId);
$faculty = active_faculty($departmentId);
$showFacultyDepartment = false;
$title = $department['name'];
$description = mb_strimwidth($department['description'], 0, 160, '…');
$navActive = 'academics';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol>
            <li><a href="<?= e(url()) ?>">Home</a></li>
            <li><a href="<?= e(url('departments.php')) ?>">Departments</a></li>
            <li aria-current="page"><?= e($department['name']) ?></li>
        </ol></nav>
        <h1><?= e($department['name']) ?></h1>
    </section>
    <div class="detail-layout">
        <section aria-labelledby="overview">
            <?php if ($department['image_path']): ?>
                <figure class="detail-media"><img src="<?= e(image_url($department['image_path'])) ?>" alt="" width="1200" height="500"></figure>
            <?php endif; ?>
            <h2 id="overview">About the department</h2>
            <p class="pre-line"><?= e($department['description']) ?></p>
        </section>
        <aside class="card profile-card" aria-labelledby="department-contact">
            <h2 id="department-contact">Contact the department</h2>
            <dl>
                <?php if ($department['office_location']): ?><div><dt>Office</dt><dd><?= e($department['office_location']) ?></dd></div><?php endif; ?>
                <?php if ($department['contact_email']): ?><div><dt>Email</dt><dd><a href="mailto:<?= e($department['contact_email']) ?>"><?= e($department['contact_email']) ?></a></dd></div><?php endif; ?>
            </dl>
            <div class="button-row"><a class="btn btn-secondary" href="<?= e(url('enquiry.php')) ?>">Admission enquiry</a></div>
        </aside>
    </div>
    <section class="section" aria-labelledby="department-courses">
        <div class="section-head">
            <h2 id="department-courses">Courses</h2>
            <?php if ($courses): ?><a href="<?= e(url('courses.php?department=' . rawurlencode($department['slug']))) ?>">View in catalog</a><?php endif; ?>
        </div>
        <?php if (!$courses): ?>
            <p>No courses are currently listed for this department.</p>
        <?php else: ?>
            <div class="course-grid">
                <?php foreach ($courses as $course): require VIEW_DIR . '/course-card.php'; endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="section-tight" aria-labelledby="department-faculty">
        <div class="section-head">
            <h2 id="department-faculty">Faculty</h2>
            <a href="<?= e(url('faculty.php?department=' . rawurlencode($department['slug']))) ?>">View in faculty directory</a>
        </div>
        <?php if (!$faculty): ?>
            <p>No faculty profiles are currently listed for this department.</p>
        <?php else: ?>
            <div class="course-grid">
                <?php foreach ($faculty as $member): require VIEW_DIR . '/faculty-card.php'; endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
