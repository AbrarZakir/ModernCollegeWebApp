<?php
/** Browse upcoming or past college events. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$past = ($_GET['when'] ?? '') === 'past';
$listing = public_events_page($past, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);
$pageUrl = static fn (int $page): string => url('events.php?' . http_build_query(['when' => $past ? 'past' : 'upcoming', 'page' => $page]));
$title = $past ? 'Past events' : 'Upcoming events';
$contentSection = $past ? 'past' : 'events';
$navActive = 'news';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <section class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="<?= e(url()) ?>">Home</a></li><li aria-current="page">Events</li></ol></nav>
        <h1><?= e($title) ?></h1>
    </section>
    <?php require VIEW_DIR . '/news-event-links.php'; ?>
    <?php if (!$listing['rows']): ?>
        <div class="empty-state"><p>There are no <?= $past ? 'past' : 'upcoming' ?> events to display.</p></div>
    <?php else: ?>
        <div class="course-grid">
            <?php foreach ($listing['rows'] as $event): ?>
                <article class="course-card">
                    <?php if ($event['image_path']): ?>
                        <div class="course-card-media"><img src="<?= e(image_url($event['image_path'])) ?>" alt="" width="600" height="225" loading="lazy"></div>
                    <?php endif; ?>
                    <div class="course-card-body">
                        <p class="feed-meta"><time datetime="<?= e(format_date($event['starts_at'], 'c')) ?>"><?= e(format_date($event['starts_at'], 'j M Y, H:i T')) ?></time> · <?= e($event['venue']) ?></p>
                        <?php if ($event['status'] === 'cancelled'): ?><p><span class="tag">Cancelled</span></p><?php endif; ?>
                        <h2 class="course-card-title"><?= e($event['title']) ?></h2>
                        <p><?= e(mb_strimwidth($event['description'], 0, 240, '…')) ?></p>
                        <a class="btn btn-secondary" href="<?= e(url('event.php?slug=' . rawurlencode($event['slug']))) ?>">View event<span class="visually-hidden">: <?= e($event['title']) ?></span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php require VIEW_DIR . '/content-pagination.php'; ?>
    <?php endif; ?>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
