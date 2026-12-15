<?php
/** Compare two or three courses using the public catalog. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$requested = $_GET['course'] ?? [];
$choices = [];
$messages = [];
if (!is_array($requested) || !array_is_list($requested) || count($requested) > 3) {
    $messages[] = 'Choose up to three courses.';
}
foreach (is_array($requested) ? array_slice($requested, 0, 3) : [] as $choice) {
    if ($choice === '') {
        continue;
    }
    if (!is_string($choice) || !preg_match('/^[a-z0-9-]{1,180}$/D', $choice)) {
        $messages[] = 'One of the selections is invalid.';
    } elseif (in_array($choice, $choices, true)) {
        $messages[] = 'Choose different courses for the comparison.';
    } else {
        $choices[] = $choice;
    }
}

$selected = find_active_courses($choices);
if (count($selected) !== count($choices)) {
    $messages[] = 'One or more selected courses are currently unavailable.';
}
$choices = array_map('strval', array_keys($selected));
$courses = active_courses();
$viewer = current_user();
$title = 'Compare courses';
$navActive = 'academics';
$academicPage = 'compare';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="<?= e(url()) ?>">Home</a></li><li><a href="<?= e(url('courses.php')) ?>">Courses</a></li><li aria-current="page">Compare courses</li></ol></nav>
        <h1>Compare courses</h1>
        <p class="lead">Choose two or three courses to compare their fees, duration and entry requirements.</p>
    </section>
    <?php require VIEW_DIR . '/academic-links.php'; ?>
    <?php foreach (array_unique($messages) as $message): ?><p class="notice" role="status"><?= e($message) ?></p><?php endforeach; ?>
    <?php if (!$courses): ?>
        <div class="empty-state"><p>No courses are currently available to compare.</p></div>
    <?php else: ?>
        <form class="card info-card comparison-form" action="<?= e(url('compare.php')) ?>" method="get">
            <div class="course-grid">
                <?php for ($i = 0; $i < 3; $i++): ?>
                    <div class="field">
                        <label for="compare-<?= $i ?>">Course <?= $i + 1 ?></label>
                        <select name="course[]" id="compare-<?= $i ?>">
                            <option value="">Choose a course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= e($course['slug']) ?>"<?= ($choices[$i] ?? '') === $course['slug'] ? ' selected' : '' ?>><?= e($course['name'] . ' · ' . $course['department_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endfor; ?>
            </div>
            <button type="submit" class="btn btn-primary">Compare courses</button>
            <?php if ($viewer && $viewer['role'] === ROLE_USER): ?><a class="btn btn-secondary" href="<?= e(url('account/saved.php')) ?>">Saved courses</a><?php endif; ?>
        </form>
        <?php if (count($selected) >= 2): ?>
            <div class="comparison-scroll" role="region" aria-label="Course comparison" tabindex="0">
                <table class="comparison-table">
                    <caption class="visually-hidden">Selected course comparison</caption>
                    <thead><tr>
                        <th scope="col">Course</th>
                        <?php foreach ($selected as $course): ?><th scope="col"><a href="<?= e(url('course.php?slug=' . rawurlencode($course['slug']))) ?>"><?= e($course['name']) ?></a></th><?php endforeach; ?>
                    </tr></thead>
                    <tbody>
                        <?php foreach (['department_name' => 'Department', 'level' => 'Level', 'duration_months' => 'Duration',
                            'tuition_fee' => 'Published tuition', 'qualification' => 'Qualification', 'eligibility' => 'Eligibility',
                            'study_areas' => 'Study areas'] as $key => $fieldLabel): ?>
                            <tr>
                                <th scope="row"><?= e($fieldLabel) ?></th>
                                <?php foreach ($selected as $course): ?>
                                    <?php $value = match ($key) {
                                        'level' => COURSE_LEVELS[$course['level']],
                                        'duration_months' => format_duration((int) $course[$key]),
                                        'tuition_fee' => format_fee($course) ?: 'Ask the admissions office',
                                        default => $course[$key] ?: 'See course details',
                                    }; ?>
                                    <td class="pre-line"><?= e($value) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr><th scope="row">Admissions</th>
                            <?php foreach ($selected as $course): ?><td>
                                <a href="<?= e(url('enquiry.php?course=' . rawurlencode($course['slug']))) ?>">Enquire<span class="visually-hidden"> about <?= e($course['name']) ?></span></a>
                            </td><?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
