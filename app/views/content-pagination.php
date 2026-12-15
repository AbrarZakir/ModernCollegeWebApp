<?php
/** Pagination for the public content listings. */
declare(strict_types=1);
?>
<?php if ($listing['pages'] > 1): ?>
    <nav class="pagination" aria-label="<?= e($title) ?> pages">
        <?php if ($listing['page'] > 1): ?><a rel="prev" href="<?= e($pageUrl($listing['page'] - 1)) ?>">Previous</a><?php endif; ?>
        <span aria-current="page">Page <?= $listing['page'] ?> of <?= $listing['pages'] ?></span>
        <?php if ($listing['page'] < $listing['pages']): ?><a rel="next" href="<?= e($pageUrl($listing['page'] + 1)) ?>">Next</a><?php endif; ?>
    </nav>
<?php endif; ?>
