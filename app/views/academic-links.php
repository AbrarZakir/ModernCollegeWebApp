<?php
/** Navigation between academic pages. */
declare(strict_types=1);
?>
<nav class="subnav" aria-label="Academics">
    <ul>
        <?php foreach (['courses' => 'Courses', 'departments' => 'Departments', 'faculty' => 'Faculty', 'compare' => 'Compare courses'] as $academicKey => $academicLabel): ?>
            <li><a href="<?= e(url($academicKey . '.php')) ?>"<?= $academicPage === $academicKey ? ' aria-current="page"' : '' ?>><?= e($academicLabel) ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
