<?php
/** Read a published news article. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$slug = $_GET['slug'] ?? '';
$article = is_string($slug) && preg_match('/^[a-z0-9-]{1,220}$/D', $slug) ? find_published_news($slug) : null;
if ($article === null) {
    abort(404, 'This article is unavailable.');
}
$title = $article['title'];
$description = $article['excerpt'];
$navActive = 'news';
require VIEW_DIR . '/header.php';
?>
<article class="container narrow">
    <header class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol>
            <li><a href="<?= e(url()) ?>">Home</a></li><li><a href="<?= e(url('news.php')) ?>">News</a></li><li aria-current="page"><?= e($article['title']) ?></li>
        </ol></nav>
        <p class="feed-meta"><time datetime="<?= e(format_date($article['published_at'], 'c')) ?>"><?= e(format_date($article['published_at'])) ?></time></p>
        <h1><?= e($article['title']) ?></h1>
        <p class="lead"><?= e($article['excerpt']) ?></p>
    </header>
    <?php if ($article['image_path']): ?>
        <figure class="detail-media"><img src="<?= e(image_url($article['image_path'])) ?>" alt="" width="1200" height="500"></figure>
    <?php endif; ?>
    <?php foreach (preg_split('/\R\s*\R/u', trim($article['body']), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $paragraph): ?>
        <p class="pre-line"><?= e($paragraph) ?></p>
    <?php endforeach; ?>
    <div class="button-row"><a class="btn btn-secondary" href="<?= e(url('news.php')) ?>">All news</a></div>
</article>
<?php require VIEW_DIR . '/footer.php'; ?>
