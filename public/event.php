<?php
/** Public event details and cancellation notices. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$slug = $_GET['slug'] ?? '';
$event = is_string($slug) && preg_match('/^[a-z0-9-]{1,220}$/D', $slug) ? find_public_event($slug) : null;
if ($event === null) {
    abort(404, 'This event is unavailable.');
}
$eventList = url($event['is_past'] ? 'events.php?when=past' : 'events.php');
$title = $event['title'];
$description = mb_strimwidth($event['description'], 0, 160, '…');
$navActive = 'news';
require VIEW_DIR . '/header.php';
?>
<div class="container">
    <header class="page-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><ol>
            <li><a href="<?= e(url()) ?>">Home</a></li><li><a href="<?= e($eventList) ?>">Events</a></li><li aria-current="page"><?= e($event['title']) ?></li>
        </ol></nav>
        <h1><?= e($event['title']) ?></h1>
        <?php if ($event['status'] === 'cancelled'): ?><p class="notice">This event has been cancelled.</p><?php endif; ?>
    </header>
    <div class="detail-layout">
        <section aria-labelledby="event-overview">
            <?php if ($event['image_path']): ?>
                <figure class="detail-media"><img src="<?= e(image_url($event['image_path'])) ?>" alt="" width="1200" height="500"></figure>
            <?php endif; ?>
            <h2 id="event-overview">About the event</h2>
            <p class="pre-line"><?= e($event['description']) ?></p>
        </section>
        <aside class="card profile-card" aria-labelledby="event-details">
            <h2 id="event-details">When and where</h2>
            <dl>
                <div><dt>Starts</dt><dd><time datetime="<?= e(format_date($event['starts_at'], 'c')) ?>"><?= e(format_date($event['starts_at'], 'j M Y, H:i T')) ?></time></dd></div>
                <div><dt>Ends</dt><dd><time datetime="<?= e(format_date($event['ends_at'], 'c')) ?>"><?= e(format_date($event['ends_at'], 'j M Y, H:i T')) ?></time></dd></div>
                <div><dt>Venue</dt><dd><?= e($event['venue']) ?></dd></div>
            </dl>
        </aside>
    </div>
</div>
<?php require VIEW_DIR . '/footer.php'; ?>
