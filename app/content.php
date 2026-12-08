<?php
/**
 * Read queries for home-page content managed by admins: hero slides,
 * news, events and testimonials. Every function returns [] when its table
 * is empty, and the home page then hides that section or shows fallback text.
 */

declare(strict_types=1);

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
        "SELECT title, slug, excerpt, published_at
           FROM news WHERE status = 'published' AND published_at <= UTC_TIMESTAMP()
          ORDER BY published_at DESC
          LIMIT " . (int) $limit
    )->fetchAll();
}

/** Published events that have not finished yet, soonest first. */
function upcoming_events(int $limit = 2): array
{
    return db()->query(
        "SELECT title, slug, description, venue, starts_at, ends_at
           FROM events WHERE status = 'published' AND ends_at >= UTC_TIMESTAMP()
          ORDER BY starts_at
          LIMIT " . (int) $limit
    )->fetchAll();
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
