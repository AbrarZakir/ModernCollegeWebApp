<?php
/** Public department directory. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$departments = active_departments();
$title = 'Departments';
$navActive = 'academics';
$academicPage = 'departments';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="<?= e(url()) ?>">Home</a></li><li aria-current="page">Departments</li></ol></nav>
        <h1>Departments</h1>
        <p class="lead">Explore our academic departments, their courses and teaching staff.</p>
    </section>
    <?php require VIEW_DIR . '/academic-links.php'; ?>
    <?php if (!$departments): ?>
        <div class="empty-state"><p>There are no departments to display yet.</p></div>
    <?php else: ?>
        <div class="course-grid">
            <?php foreach ($departments as $department): ?>
                <article class="course-card">
                    <?php if ($department['image_path']): ?>
                        <div class="course-card-media"><img src="<?= e(image_url($department['image_path'])) ?>" alt="" loading="lazy" width="600" height="225"></div>
                    <?php endif; ?>
                    <div class="course-card-body">
                        <h2 class="course-card-title"><?= e($department['name']) ?></h2>
                        <p class="muted"><?= (int) $department['course_count'] ?> <?= (int) $department['course_count'] === 1 ? 'course' : 'courses' ?></p>
                        <p class="pre-line"><?= e(mb_strimwidth($department['description'], 0, 240, '…')) ?></p>
                        <a class="btn btn-secondary" href="<?= e(url('department.php?slug=' . rawurlencode($department['slug']))) ?>">View department<span class="visually-hidden">: <?= e($department['name']) ?></span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
