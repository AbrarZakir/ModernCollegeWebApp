<?php
/** Manage a private student shortlist. */
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/saved-courses.php';

$user = require_student();
$userId = (int) $user['id'];
header('Cache-Control: no-store');
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    abort(405);
}

$unavailable = false;
$courses = [];
try {
    if (is_post()) {
        verify_csrf();
        $id = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $action = $_POST['action'] ?? '';
        if (!$id || !in_array($action, ['save', 'remove'], true)) {
            abort(400, 'Choose a valid course and action.');
        }

        $return = 'account/saved.php';
        $slug = $_POST['course_slug'] ?? '';
        if (is_string($slug) && preg_match('/^[a-z0-9-]{1,180}$/D', $slug)) {
            $course = find_course_by_slug($slug);
            if ($course && (int) $course['id'] === $id) {
                $return = 'course.php?slug=' . rawurlencode($slug);
            }
        }

        if ($action === 'save') {
            $saved = save_student_course($userId, $id);
            flash('shortlist_notice', $saved ? 'Course saved.' : 'This course is currently unavailable.');
        } else {
            remove_student_saved_course($userId, $id);
            flash('shortlist_notice', 'Course removed from your shortlist.');
        }
        redirect($return);
    }

    $courses = student_saved_courses($userId);
} catch (PDOException $error) {
    if (db_error_code($error) !== 1146) {
        throw $error;
    }
    $unavailable = true;
    http_response_code(503);
}

$notice = take_flash('shortlist_notice');
$title = 'Saved courses';
require VIEW_DIR . '/header.php';
?>
<div class="container narrow">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol>
            <li><a href="<?= e(url()) ?>">Home</a></li>
            <li><a href="<?= e(url('account/')) ?>">My account</a></li>
            <li aria-current="page">Saved courses</li>
        </ol></nav>
        <h1>Saved courses</h1>
        <p class="lead">Keep a shortlist and choose up to three courses to compare.</p>
    </section>
    <?php if ($notice): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif; ?>
    <?php if ($unavailable): ?>
        <p class="notice">Saved courses are temporarily unavailable.</p>
    <?php elseif (!$courses): ?>
        <div class="empty-state">
            <h2>Your shortlist is empty</h2>
            <p>Open a course and select Save course to add it here.</p>
            <a class="btn btn-primary" href="<?= e(url('courses.php')) ?>">Browse courses</a>
        </div>
    <?php else: ?>
        <form id="shortlist-compare" method="get" action="<?= e(url('compare.php')) ?>"></form>
        <ul class="shortlist">
            <?php foreach ($courses as $course): ?>
                <li class="card info-card shortlist-row">
                    <div>
                        <h2>
                            <?php if ($course['available']): ?>
                                <a href="<?= e(url('course.php?slug=' . rawurlencode($course['slug']))) ?>"><?= e($course['name']) ?></a>
                            <?php else: ?>
                                <?= e($course['name']) ?>
                            <?php endif; ?>
                        </h2>
                        <p class="muted"><?= e($course['department_name']) ?></p>
                        <?php if ($course['available']): ?>
                            <label class="checkbox"><input type="checkbox" name="course[]" value="<?= e($course['slug']) ?>" form="shortlist-compare">
                                Compare<span class="visually-hidden"> <?= e($course['name']) ?></span>
                            </label>
                        <?php else: ?>
                            <span class="tag">Currently unavailable</span>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="<?= e(url('account/saved.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                        <button class="btn btn-secondary btn-sm" type="submit" name="action" value="remove">Remove<span class="visually-hidden"> <?= e($course['name']) ?></span></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="button-row">
            <button class="btn btn-primary" type="submit" form="shortlist-compare">Compare selected</button>
            <a class="btn btn-secondary" href="<?= e(url('courses.php')) ?>">Browse courses</a>
        </div>
    <?php endif; ?>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
