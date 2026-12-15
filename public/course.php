<?php
/** Course details (wireframe 03): course.php?slug=bsc-computer-science */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/saved-courses.php';

$slug = $_GET['slug'] ?? '';
$course = is_string($slug) && preg_match('/^[a-z0-9-]{1,180}$/D', $slug) ? find_course_by_slug($slug) : null;
if ($course === null) {
    abort(404, 'This course does not exist or is no longer offered.');
}
$fee = format_fee($course);
$enquireUrl = url('enquiry.php?course=' . rawurlencode($course['slug']));
$viewer = current_user();
$savedCourse = $viewer && $viewer['role'] === ROLE_USER ? student_has_saved_course((int) $viewer['id'], (int) $course['id']) : null;
$shortlistNotice = take_flash('shortlist_notice');
$compareUrl = url('compare.php?' . http_build_query(['course' => [$course['slug']]]));

$title = $course['name'];
$description = $course['short_description'];
$navActive = 'academics';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="<?= e(url()) ?>">Home</a></li>
                <li><a href="<?= e(url('courses.php')) ?>">Courses</a></li>
                <li aria-current="page"><?= e($course['name']) ?></li>
            </ol>
        </nav>
        <h1><?= e($course['name']) ?></h1>
        <p class="lead"><?= e($course['short_description']) ?></p>
        <p class="pill-row">
            <a class="pill" href="<?= e(url('department.php?slug=' . rawurlencode($course['department_slug']))) ?>"><?= e($course['department_name']) ?></a>
            <span class="pill"><?= e(COURSE_LEVELS[$course['level']] ?? '') ?></span>
        </p>
    </section>

    <?php if ($shortlistNotice): ?><p class="notice" role="status"><?= e($shortlistNotice) ?></p><?php endif; ?>
    <div class="detail-layout">
        <article>
            <figure class="detail-media">
                <?php if (!empty($course['image_path'])): ?>
                    <img src="<?= e(image_url($course['image_path'])) ?>" alt="" width="1200" height="500">
                <?php else: ?>
                    <span aria-hidden="true"><?= e(course_initials($course['department_name'])) ?></span>
                <?php endif; ?>
            </figure>

            <section class="detail-section" aria-labelledby="overview">
                <h2 id="overview">Overview</h2>
                <p class="pre-line"><?= e($course['description']) ?></p>
            </section>

            <?php if ($areas = lines($course['study_areas'])): ?>
                <section class="detail-section" aria-labelledby="study">
                    <h2 id="study">What you will study</h2>
                    <ul class="bullet-list">
                        <?php foreach ($areas as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($careers = lines($course['career_paths'])): ?>
                <section class="detail-section" aria-labelledby="careers">
                    <h2 id="careers">Career pathways</h2>
                    <ul class="bullet-list">
                        <?php foreach ($careers as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </article>

        <aside class="card glance" aria-labelledby="glance-title">
            <h2 id="glance-title">At a glance</h2>
            <dl>
                <div><dt>Duration</dt><dd><?= e(format_duration((int) $course['duration_months'])) ?></dd></div>
                <div><dt>Qualification</dt><dd><?= e($course['qualification']) ?></dd></div>
                <div><dt>Tuition fee</dt><dd><?= e($fee ?: 'Ask the admissions office') ?></dd></div>
                <?php if ($course['seat_capacity']): ?>
                    <div><dt>Advertised intake</dt><dd><?= (int) $course['seat_capacity'] ?> students</dd></div>
                <?php endif; ?>
                <div><dt>Eligibility</dt><dd><?= e($course['eligibility']) ?></dd></div>
            </dl>
            <a class="btn btn-primary btn-block" href="<?= e($enquireUrl) ?>">Enquire about this course</a>
            <p class="small muted">An enquiry is a request for information, not an application.</p>
            <div class="course-actions">
                <a href="<?= e($compareUrl) ?>">Compare with another course</a>
                <?php if ($savedCourse !== null): ?>
                    <form method="post" action="<?= e(url('account/saved.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                        <input type="hidden" name="course_slug" value="<?= e($course['slug']) ?>">
                        <button class="btn btn-secondary btn-sm" type="submit" name="action" value="<?= $savedCourse ? 'remove' : 'save' ?>"><?= $savedCourse ? 'Remove from saved courses' : 'Save course' ?></button>
                    </form>
                    <?php if ($savedCourse): ?><a href="<?= e(url('account/saved.php')) ?>">View saved courses</a><?php endif; ?>
                <?php elseif (!$viewer): ?>
                    <a href="<?= e(url('login.php?next=' . rawurlencode(url('course.php?slug=' . rawurlencode($course['slug']))))) ?>">Sign in to save this course</a>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <section class="question-band section" aria-labelledby="questions">
        <h2 id="questions">Have questions about this program?</h2>
        <a class="btn btn-primary" href="<?= e($enquireUrl) ?>">Admission enquiry</a>
    </section>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
