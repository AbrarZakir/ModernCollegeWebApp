<?php
/**
 * Account links shown in the utility bar and in the phone menu:
 * "Sign in / Register" for guests, "My account (or Admin panel) / Sign out"
 * when signed in. Expects $viewer (current user or null).
 */

declare(strict_types=1);
?>
<?php if ($viewer): ?>
    <a href="<?= e(url(home_for($viewer))) ?>"><?= $viewer['role'] === ROLE_ADMIN ? 'Admin panel' : 'My account' ?></a>
    <form method="post" action="<?= e(url('logout.php')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="link-button">Sign out</button>
    </form>
<?php else: ?>
    <a href="<?= e(url('login.php')) ?>">Sign in</a>
    <a href="<?= e(url('register.php')) ?>">Register</a>
<?php endif; ?>
