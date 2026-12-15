<?php
/**
 * Read queries for home-page content managed by admins: hero slides,
 * news, events and testimonials. Every function returns [] when its table
 * is empty, and the home page then hides that section or shows fallback text.
 */

declare(strict_types=1);

const PUBLIC_NEWS = "status = 'published' AND published_at <= UTC_TIMESTAMP()";
const PUBLIC_EVENTS = "status IN ('published', 'cancelled')";
const CONTENT_PAGE_SIZE = 9;

/** Active hero carousel slides in display order. */
function hero_slides(): array
{
    return db()->query(
        'SELECT heading, subheading, image_path, alt_text, cta_label, cta_url
           FROM hero_slides WHERE is_active = 1
          ORDER BY display_order, id'
    )->fetchAll();
}

/** Latest published news articles. */
function latest_news(int $limit = 2): array
{
    return db()->query(
        'SELECT title, slug, excerpt, published_at FROM news WHERE ' . PUBLIC_NEWS
        . ' ORDER BY published_at DESC, id DESC LIMIT ' . (int) $limit
    )->fetchAll();
}

/** Published events that have not finished yet, soonest first. */
function upcoming_events(int $limit = 2): array
{
    return db()->query(
        "SELECT title, slug, description, venue, starts_at, ends_at
           FROM events WHERE status = 'published' AND ends_at >= UTC_TIMESTAMP()
          ORDER BY starts_at, id
          LIMIT " . (int) $limit
    )->fetchAll();
}

/** Inputs here are fixed query fragments chosen by the two public list functions. */
function content_page(string $columns, string $source, string $order, int $requestedPage): array
{
    $total = (int) db()->query('SELECT COUNT(*) FROM ' . $source)->fetchColumn();
    $pages = max(1, (int) ceil($total / CONTENT_PAGE_SIZE));
    $page = min(max(1, $requestedPage), $pages);
    $offset = ($page - 1) * CONTENT_PAGE_SIZE;
    $rows = db()->query('SELECT ' . $columns . ' FROM ' . $source . ' ORDER BY ' . $order
        . ' LIMIT ' . CONTENT_PAGE_SIZE . ' OFFSET ' . $offset)->fetchAll();
    return ['rows' => $rows, 'page' => $page, 'pages' => $pages];
}

function published_news_page(int $page): array
{
    return content_page('title, slug, excerpt, image_path, published_at',
        'news WHERE ' . PUBLIC_NEWS, 'published_at DESC, id DESC', $page);
}

function public_events_page(bool $past, int $page): array
{
    $range = $past ? 'ends_at < UTC_TIMESTAMP()' : 'ends_at >= UTC_TIMESTAMP()';
    $order = $past ? 'ends_at DESC, id DESC' : 'starts_at, id';
    return content_page('title, slug, description, venue, starts_at, ends_at, image_path, status',
        'events WHERE ' . PUBLIC_EVENTS . ' AND ' . $range, $order, $page);
}

function find_published_news(string $slug): ?array
{
    $query = db()->prepare('SELECT title, slug, excerpt, body, image_path, published_at FROM news
        WHERE slug = ? AND ' . PUBLIC_NEWS);
    $query->execute([$slug]);
    return $query->fetch() ?: null;
}

function find_public_event(string $slug): ?array
{
    $query = db()->prepare('SELECT title, slug, description, venue, starts_at, ends_at, image_path, status,
        (ends_at < UTC_TIMESTAMP()) AS is_past FROM events WHERE slug = ? AND ' . PUBLIC_EVENTS);
    $query->execute([$slug]);
    return $query->fetch() ?: null;
}

/** Active testimonials for the student-voices carousel, featured first. */
function home_testimonials(int $limit = 5): array
{
    return db()->query(
        'SELECT t.student_name, t.graduation_year, t.quote, c.name AS course_name
           FROM testimonials t
           LEFT JOIN courses c ON c.id = t.course_id
          WHERE t.is_active = 1
          ORDER BY t.is_featured DESC, t.display_order, t.id
          LIMIT ' . (int) $limit
    )->fetchAll();
}

/**
 * Image paths in the database are relative to public/ (e.g.
 * "assets/img/hero-campus.svg"). Full URLs are passed through unchanged.
 */
function image_url(string $path): string
{
    return preg_match('#^https?://#i', $path) ? $path : url($path);
}
