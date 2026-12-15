<?php
/**
 * Read queries for the course catalog (Feature: Courses and Departments).
 * Public pages only ever show active courses whose department is active.
 */

declare(strict_types=1);

const COURSE_LEVELS = [
    'diploma'       => 'Diploma',
    'undergraduate' => 'Undergraduate',
    'postgraduate'  => 'Postgraduate',
];

/** Catalog sort options (?sort=...) and page size, matching courses.js. */
const COURSE_SORTS = [
    'name'      => 'Course name A–Z',
    'name-desc' => 'Course name Z–A',
    'duration'  => 'Shortest first',
];
const COURSES_PER_PAGE = 6;

/** Active departments with their number of active courses. */
function active_departments(): array
{
    return db()->query(
        'SELECT d.id, d.name, d.slug, d.description, d.image_path, COUNT(c.id) AS course_count
           FROM departments d
           LEFT JOIN courses c ON c.department_id = d.id AND c.is_active = 1
          WHERE d.is_active = 1
          GROUP BY d.id, d.name, d.slug, d.description, d.image_path
          ORDER BY d.name'
    )->fetchAll();
}

/** All active courses for the catalog, or only featured ones for the home page. */
function active_courses(bool $featuredOnly = false, ?int $departmentId = null): array
{
    $sql = 'SELECT c.id, c.name, c.slug, c.level, c.short_description, c.duration_months,
                   c.qualification, c.is_featured, c.image_path,
                   d.id AS department_id, d.name AS department_name, d.slug AS department_slug
              FROM courses c
              JOIN departments d ON d.id = c.department_id
             WHERE c.is_active = 1 AND d.is_active = 1'
         . ($featuredOnly ? ' AND c.is_featured = 1' : '')
         . ($departmentId !== null ? ' AND d.id = ?' : '')
         . ' ORDER BY d.name, c.name';
    $query = db()->prepare($sql);
    $query->execute($departmentId === null ? [] : [$departmentId]);
    return $query->fetchAll();
}

function find_active_department(string $slug): ?array
{
    $query = db()->prepare('SELECT id, name, slug, description, image_path, office_location, contact_email
        FROM departments WHERE slug = ? AND is_active = 1');
    $query->execute([$slug]);
    return $query->fetch() ?: null;
}

function active_faculty(?int $departmentId = null): array
{
    $query = db()->prepare(
        'SELECT f.id, f.full_name, f.designation, f.qualifications, f.specialization, f.bio, f.email, f.photo_path,
                d.name AS department_name, d.slug AS department_slug
           FROM faculty f JOIN departments d ON d.id = f.department_id
          WHERE f.is_active = 1 AND d.is_active = 1'
        . ($departmentId !== null ? ' AND d.id = ?' : '')
        . ' ORDER BY d.name, f.display_order, f.full_name, f.id'
    );
    $query->execute($departmentId === null ? [] : [$departmentId]);
    return $query->fetchAll();
}

/** One active course by its URL slug, with department details. */
function find_course_by_slug(string $slug): ?array
{
    return find_active_courses([$slug])[$slug] ?? null;
}

/** Look up public detail records keyed by slug, in the requested order. */
function find_active_courses(array $slugs): array
{
    if (!$slugs) {
        return [];
    }
    $parameters = implode(', ', array_fill(0, count($slugs), '?'));
    $stmt = db()->prepare(
        'SELECT c.*, d.name AS department_name, d.slug AS department_slug,
                d.contact_email AS department_email, d.office_location AS department_office
           FROM courses c
           JOIN departments d ON d.id = c.department_id
          WHERE c.slug IN (' . $parameters . ') AND c.is_active = 1 AND d.is_active = 1'
    );
    $stmt->execute($slugs);
    $bySlug = array_column($stmt->fetchAll(), null, 'slug');
    $ordered = [];
    foreach ($slugs as $slug) {
        if (isset($bySlug[$slug])) {
            $ordered[$slug] = $bySlug[$slug];
        }
    }
    return $ordered;
}

/** Other active courses in the same department. */
function related_courses(array $course, int $limit = 3): array
{
    $stmt = db()->prepare(
        'SELECT c.name, c.slug, c.level, c.short_description, c.duration_months, c.qualification,
                d.id AS department_id, d.name AS department_name, d.slug AS department_slug
           FROM courses c JOIN departments d ON d.id = c.department_id
          WHERE c.department_id = ? AND c.id <> ? AND c.is_active = 1
          ORDER BY c.is_featured DESC, c.name
          LIMIT ' . (int) $limit
    );
    $stmt->execute([$course['department_id'], $course['id']]);
    return $stmt->fetchAll();
}

/**
 * Case- and accent-insensitive "contains" used by the server-side filter.
 * public/assets/js/courses.js applies the same rule live in the browser.
 */
function course_matches(array $course, string $query, string $departmentSlug): bool
{
    if ($departmentSlug !== '' && $course['department_slug'] !== $departmentSlug) {
        return false;
    }
    if ($query === '') {
        return true;
    }
    return str_contains(fold_text($course['name']), fold_text($query));
}

function fold_text(string $text): string
{
    $text = mb_strtolower($text);
    if (class_exists('Normalizer')) {
        $text = preg_replace('/\p{Mn}/u', '', Normalizer::normalize($text, Normalizer::FORM_D));
    }
    return $text;
}

/** Fee line such as "USD 1,200.00 per semester", or '' when no fee is published. */
function format_fee(array $course): string
{
    if ($course['tuition_fee'] === null) {
        return '';
    }
    $basis = ['semester' => 'per semester', 'year' => 'per year', 'total' => 'in total'];
    return $course['currency_code'] . ' ' . number_format((float) $course['tuition_fee'], 2)
        . ' ' . ($basis[$course['fee_basis']] ?? '');
}

/** Sort catalog rows the same way courses.js does. */
function sort_courses(array $courses, string $sort): array
{
    usort($courses, static function (array $a, array $b) use ($sort): int {
        $byName = strcasecmp($a['name'], $b['name']);
        return match ($sort) {
            'name-desc' => -$byName,
            'duration'  => ((int) $a['duration_months'] <=> (int) $b['duration_months']) ?: $byName,
            default     => $byName,
        };
    });
    return $courses;
}

/** Placeholder artwork text: initials of the main words ("Arts and Humanities" -> "AH"). */
function course_initials(string $departmentName): string
{
    $words = preg_split('/\s+/', preg_replace('/[^\p{L}\s]/u', '', $departmentName));
    $words = array_filter($words, static fn (string $w): bool => preg_match('/^\p{Lu}/u', $w) === 1);
    return implode('', array_map(static fn (string $w): string => mb_substr($w, 0, 1), array_slice($words, 0, 2)));
}
