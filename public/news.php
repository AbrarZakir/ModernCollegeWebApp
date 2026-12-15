<?php
/** Public news archive. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$listing = published_news_page(filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);
$pageUrl = static fn (int $page): string => url('news.php?page=' . $page);
$title = 'College news';
$navActive = 'news';
$contentSection = 'news';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="<?= e(url()) ?>">Home</a></li><li aria-current="page">News</li></ol></nav>
        <h1>College news</h1>
    </section>
    <?php require VIEW_DIR . '/news-event-links.php'; ?>
    <?php if (!$listing['rows']): ?>
        <div class="empty-state"><p>There are no published articles yet.</p></div>
    <?php else: ?>
        <div class="course-grid">
            <?php foreach ($listing['rows'] as $item): ?>
                <article class="course-card">
                    <?php if ($item['image_path']): ?>
                        <div class="course-card-media"><img src="<?= e(image_url($item['image_path'])) ?>" alt="" width="600" height="225" loading="lazy"></div>
                    <?php endif; ?>
                    <div class="course-card-body">
                        <p class="feed-meta"><time datetime="<?= e(format_date($item['published_at'], 'c')) ?>"><?= e(format_date($item['published_at'])) ?></time></p>
                        <h2 class="course-card-title"><?= e($item['title']) ?></h2>
                        <p><?= e($item['excerpt']) ?></p>
                        <a class="btn btn-secondary" href="<?= e(url('article.php?slug=' . rawurlencode($item['slug']))) ?>">Read article<span class="visually-hidden">: <?= e($item['title']) ?></span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php require VIEW_DIR . '/content-pagination.php'; ?>
    <?php endif; ?>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
