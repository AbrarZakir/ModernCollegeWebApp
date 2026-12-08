<?php
/**
 * One course card, as in the wireframes: department label, course name,
 * "4 years · Undergraduate" and a full-width "View course" button.
 *
 * Expects $course (a row from active_courses()). Optional:
 *   $withImage  true on the home page: adds the image area on top
 *   $hidden     true hides the card (catalog filtering without JavaScript)
 * data-* attributes let courses.js search, filter and sort in the browser.
 */

declare(strict_types=1);

$hidden ??= false;
$withImage ??= false;
$link = url('course.php?slug=' . rawurlencode($course['slug']));
$titleId = 'course-' . e($course['slug']);
?>
<article class="course-card" aria-labelledby="<?= $titleId ?>"
         data-name="<?= e($course['name']) ?>"
         data-department="<?= e($course['department_slug']) ?>"
         data-duration="<?= (int) $course['duration_months'] ?>"
         <?= $hidden ? 'hidden' : '' ?>>
    <?php if ($withImage): ?>
        <div class="course-card-media">
            <?php if (!empty($course['image_path'])): ?>
                <img src="<?= e(image_url($course['image_path'])) ?>" alt="" loading="lazy" width="600" height="225">
            <?php else: ?>
                <span aria-hidden="true"><?= e(course_initials($course['department_name'])) ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="course-card-body">
        <p class="label-caps"><?= e($course['department_name']) ?></p>
        <h3 class="course-card-title" id="<?= $titleId ?>"><?= e($course['name']) ?></h3>
        <p class="course-card-meta">
            <?= e(format_duration((int) $course['duration_months'])) ?> &middot; <?= e(COURSE_LEVELS[$course['level']] ?? $course['level']) ?>
        </p>
        <a class="btn btn-secondary btn-block" href="<?= e($link) ?>">
            View course<span class="visually-hidden">: <?= e($course['name']) ?></span>
        </a>
    </div>
</article>
