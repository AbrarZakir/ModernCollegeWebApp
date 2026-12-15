<?php
/** Exercise publishing dates, public visibility, and the event lifecycle. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !isset($address, $testName)) {
    exit;
}

$newsEdit = '/admin/catalog-edit.php?section=news';
$eventsEdit = '/admin/catalog-edit.php?section=events';
$newsRoute = '/article.php?slug=student-research-day';
$eventRoute = '/event.php?slug=orientation-session';
$publicCookies = [];

check(request_page($newsEdit, $studentCookies)['status'] === 403
    && request_page($eventsEdit, $studentCookies, ['status' => 'published'])['status'] === 403, 'publishing requires a staff account');
$editor = request_page($newsEdit, $staffCookies);
$csrf = hidden_value($editor['body'], '_csrf');
$article = [
    'title' => 'Student Research Day', 'slug' => 'student-research-day', 'excerpt' => '', 'body' => '',
    'image_path' => '', 'status' => 'draft', 'published_at' => '', '_csrf' => $csrf,
];
check(request_page($newsEdit, $staffCookies, array_diff_key($article, ['_csrf' => true]))['status'] === 419, 'news edits require CSRF');
$invalid = request_page($newsEdit, $staffCookies, array_replace($article, ['status' => 'published']));
check(str_contains($invalid['body'], 'Add a summary before publishing.') && str_contains($invalid['body'], 'Add article text before publishing.'),
    'empty article can be a draft but needs copy to publish');
check(request_page($newsEdit, $staffCookies, $article)['status'] === 303 && request_page($newsRoute, $publicCookies)['status'] === 404,
    'news draft is saved and private');
check(!str_contains(request_page('/news.php', $publicCookies)['body'], 'Student Research Day'), 'draft excluded from news archive');

$articleId = (int) db()->query("SELECT id FROM news WHERE slug = 'student-research-day'")->fetchColumn();
$editArticle = $newsEdit . '&id=' . $articleId;
$editor = request_page($editArticle, $staffCookies);
$article['revision'] = hidden_value($editor['body'], 'revision');
$article['excerpt'] = 'Open campus research presentations.';
$article['body'] = "Research & practical work.\n\nJoin the student presentations.";
$article['status'] = 'published';
$article['published_at'] = gmdate('Y-m-d\TH:i:s', time() + 86400);
check(request_page($editArticle, $staffCookies, $article)['status'] === 303, 'article can be scheduled in UTC');
check(request_page($newsRoute, $publicCookies)['status'] === 404
    && !str_contains(request_page('/', $publicCookies)['body'], 'Student Research Day'), 'scheduled article remains private');
$scheduled = request_page('/admin/catalog.php?section=news&visibility=scheduled', $staffCookies);
check(str_contains($scheduled['body'], 'Student Research Day') && str_contains($scheduled['body'], '>Scheduled<'),
    'staff can find scheduled articles');
check(request_page($editArticle, $staffCookies, array_replace($article, ['published_at' => '']))['status'] === 409,
    'stale publishing form cannot overwrite a schedule');
$editor = request_page($editArticle, $staffCookies);
$article['revision'] = hidden_value($editor['body'], 'revision');
$article['published_at'] = '';
check(request_page($editArticle, $staffCookies, $article)['status'] === 303, 'article publishes immediately when time is blank');
$live = request_page($newsRoute, $publicCookies);
check($live['status'] === 200 && str_contains($live['body'], 'Research &amp; practical work.')
    && str_contains($live['body'], '<p class="pre-line">Join the student presentations.</p>'), 'published article renders escaped paragraphs');
check(str_contains(request_page('/news.php', $publicCookies)['body'], $newsRoute)
    && str_contains(request_page('/', $publicCookies)['body'], $newsRoute), 'home and archive link to published article');

$futureStart = gmdate('Y-m-d\TH:i:s', time() + 3600);
$futureEnd = gmdate('Y-m-d\TH:i:s', time() + 7200);
$event = [
    'title' => 'Orientation Session', 'slug' => 'orientation-session', 'venue' => 'Hall A',
    'description' => 'Meet the admissions staff.', 'image_path' => '', 'starts_at' => $futureStart,
    'ends_at' => $futureEnd, 'status' => 'draft', '_csrf' => $csrf,
];
$invalid = request_page($eventsEdit, $staffCookies, array_replace($event, ['starts_at' => '2027-02-30T12:00']));
check(str_contains($invalid['body'], 'Enter a valid date and time in UTC.'), 'impossible date is rejected');
$invalid = request_page($eventsEdit, $staffCookies, array_replace($event, ['starts_at' => $futureEnd, 'ends_at' => $futureStart]));
check(str_contains($invalid['body'], 'The end time must be on or after the start time.'), 'event rejects an end before its start');
check(request_page($eventsEdit, $staffCookies, $event)['status'] === 303 && request_page($eventRoute, $publicCookies)['status'] === 404,
    'draft event is saved and private');
$eventId = (int) db()->query("SELECT id FROM events WHERE slug = 'orientation-session'")->fetchColumn();
$editEvent = $eventsEdit . '&id=' . $eventId;
$editor = request_page($editEvent, $staffCookies);
$event['revision'] = hidden_value($editor['body'], 'revision');
$event['status'] = 'published';
check(request_page($editEvent, $staffCookies, $event)['status'] === 303
    && str_contains(request_page('/events.php', $publicCookies)['body'], $eventRoute)
    && str_contains(request_page('/', $publicCookies)['body'], $eventRoute)
    && !str_contains(request_page('/events.php?when=past', $publicCookies)['body'], $eventRoute), 'published event appears in upcoming list and home');

$editor = request_page($editEvent, $staffCookies);
$event['revision'] = hidden_value($editor['body'], 'revision');
$event['status'] = 'cancelled';
check(request_page($editEvent, $staffCookies, $event)['status'] === 303
    && str_contains(request_page($eventRoute, $publicCookies)['body'], 'This event has been cancelled.')
    && str_contains(request_page('/events.php', $publicCookies)['body'], '>Cancelled<')
    && !str_contains(request_page('/', $publicCookies)['body'], $eventRoute), 'cancelled event shows public notice and leaves home promotion');

$editor = request_page($editEvent, $staffCookies);
$event['revision'] = hidden_value($editor['body'], 'revision');
$event['starts_at'] = gmdate('Y-m-d\TH:i:s', time() - 7200);
$event['ends_at'] = gmdate('Y-m-d\TH:i:s', time() - 3600);
check(request_page($editEvent, $staffCookies, $event)['status'] === 303
    && str_contains(request_page('/events.php?when=past', $publicCookies)['body'], $eventRoute)
    && !str_contains(request_page('/events.php', $publicCookies)['body'], $eventRoute), 'past event has its own archive and keeps its link');

$editor = request_page($editArticle, $staffCookies);
$article['revision'] = hidden_value($editor['body'], 'revision');
$article['status'] = 'draft';
check(request_page($editArticle, $staffCookies, $article)['status'] === 303
    && request_page($newsRoute, $publicCookies)['status'] === 404, 'putting published news back in draft removes public access');
