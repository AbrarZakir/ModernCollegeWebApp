<?php
/** One public faculty profile. */
declare(strict_types=1);
?>
<article class="card info-card" aria-labelledby="faculty-<?= (int) $member['id'] ?>">
    <?php if ($member['photo_path']): ?>
        <img class="faculty-photo" src="<?= e(image_url($member['photo_path'])) ?>" alt="" width="96" height="96" loading="lazy">
    <?php endif; ?>
    <h3 id="faculty-<?= (int) $member['id'] ?>"><?= e($member['full_name']) ?></h3>
    <p class="muted"><?= e($member['designation']) ?></p>
    <?php if ($showFacultyDepartment): ?>
        <p><a href="<?= e(url('department.php?slug=' . rawurlencode($member['department_slug']))) ?>"><?= e($member['department_name']) ?></a></p>
    <?php endif; ?>
    <p class="pre-line"><?= e($member['qualifications']) ?></p>
    <?php if ($member['specialization']): ?><p><strong>Specialization</strong><br><?= e($member['specialization']) ?></p><?php endif; ?>
    <?php if ($member['bio']): ?><p class="pre-line"><?= e($member['bio']) ?></p><?php endif; ?>
    <?php if ($member['email']): ?><p><a href="mailto:<?= e($member['email']) ?>"><?= e($member['email']) ?></a></p><?php endif; ?>
</article>
