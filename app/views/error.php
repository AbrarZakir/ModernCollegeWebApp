<?php
/** Error page used by abort(). Expects $status, $title and $message. */

declare(strict_types=1);

$description = $title;
require __DIR__ . '/header.php';
?>
<div class="container narrow error-page">
    <span class="pill">Error <?= (int) $status ?></span>
    <h1><?= e($title) ?></h1>
    <p class="lead pre-line"><?= e($message) ?></p>
    <p class="button-row">
        <a class="btn btn-primary" href="<?= e(url()) ?>">Go to the home page</a>
        <a class="btn btn-secondary" href="<?= e(url('courses.php')) ?>">Browse courses</a>
    </p>
</div>
<?php require __DIR__ . '/footer.php'; ?>
