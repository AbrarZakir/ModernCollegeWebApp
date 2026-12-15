<?php
/** Catalog queries, editor fields, validation and saves for staff. */
declare(strict_types=1);

const CATALOG_SECTIONS = [
    'courses' => 'Course', 'departments' => 'Department', 'faculty' => 'Faculty profile',
    'news' => 'News article', 'events' => 'Event',
];
const CATALOG_PAGE_SIZE = 20;
const CATALOG_CONFLICT = 'This record changed while you were editing. Review the current values and your draft before saving again.';

function catalog_input(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function catalog_admin_url(string $section, ?int $id = null, bool $edit = false): string
{
    $page = $edit ? 'catalog-edit.php' : 'catalog.php';
    return 'admin/' . $page . '?' . http_build_query(['section' => $section, 'id' => $id]);
}

function catalog_departments(): array
{
    return db()->query('SELECT id, name, is_active FROM departments ORDER BY name')->fetchAll();
}

function catalog_has_department(string $section): bool
{
    return in_array($section, ['courses', 'faculty'], true);
}

function catalog_visibility_options(string $section): array
{
    return match ($section) {
        'news' => ['published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Draft'],
        'events' => ['published' => 'Published', 'cancelled' => 'Cancelled', 'draft' => 'Draft'],
        'courses', 'faculty' => ['active' => 'Active on website', 'inactive' => 'Inactive', 'hidden' => 'Hidden by department'],
        default => ['active' => 'Active on website', 'inactive' => 'Inactive'],
    };
}

function catalog_images(?string $current): array
{
    $images = ['' => 'No image'];
    $directory = PUBLIC_DIR . '/assets/img';
    foreach (scandir($directory) ?: [] as $file) {
        if ($file !== 'favicon.svg' && preg_match('/^[a-z0-9_.-]+\.(svg|png|jpe?g|webp|gif|avif)$/i', $file)
            && is_file($directory . '/' . $file) && !is_link($directory . '/' . $file)) {
            $images['assets/img/' . $file] = $file;
        }
    }
    if ($current !== null && !array_key_exists($current, $images)) {
        $images[$current] = 'Keep current image';
    }
    return $images;
}

/** The field definitions are shared by the editor and the server validator. */
function catalog_fields(string $section, ?array $entry): array
{
    $name = CATALOG_SECTIONS[$section];
    $image = ['label' => 'Image', 'type' => 'select', 'options' => catalog_images($entry['image_path'] ?? null)];
    if (in_array($section, ['news', 'events'], true)) {
        $isNews = $section === 'news';
        $identity = [
            'title' => ['label' => 'Title', 'required' => true, 'min' => 2, 'max' => 200],
            'slug' => ['label' => 'URL slug', 'type' => 'slug', 'required' => true, 'max' => 220,
                'readonly' => $entry !== null, 'hint' => $entry === null
                    ? 'Use lowercase letters, numbers and hyphens between words.'
                    : 'This URL stays the same when you change the title.'],
        ];
        $status = ['label' => 'Status', 'type' => 'select', 'required' => true, 'default' => 'draft',
            'options' => $isNews ? ['draft' => 'Draft', 'published' => 'Published']
                : ['draft' => 'Draft', 'published' => 'Published', 'cancelled' => 'Cancelled (public notice)']];
        if ($isNews) {
            return [
                'Article' => $identity + [
                    'excerpt' => ['label' => 'Summary', 'type' => 'textarea', 'store_empty' => true, 'max' => 500,
                        'rows' => 2, 'wide' => true, 'hint' => 'Required to publish. Shown in news listings.'],
                    'body' => ['label' => 'Article text', 'type' => 'textarea', 'store_empty' => true,
                        'rows' => 9, 'wide' => true, 'hint' => 'Required to publish. Blank lines separate paragraphs.'],
                    'image_path' => $image,
                ],
                'Publishing' => [
                    'status' => $status,
                    'published_at' => ['label' => 'Publication time (UTC)', 'type' => 'datetime',
                        'hint' => 'Leave blank to publish now, or set a future time to schedule the article. Drafts are private.'],
                ],
            ];
        }
        return [
            'Event' => $identity + [
                'venue' => ['label' => 'Venue', 'required' => true, 'max' => 255],
                'image_path' => $image,
                'description' => ['label' => 'Description', 'type' => 'textarea', 'required' => true, 'rows' => 6, 'wide' => true],
            ],
            'Schedule and publishing' => [
                'starts_at' => ['label' => 'Starts (UTC)', 'type' => 'datetime', 'required' => true],
                'ends_at' => ['label' => 'Ends (UTC)', 'type' => 'datetime', 'required' => true],
                'status' => $status + ['hint' => 'Drafts are private. Cancelled events display a notice in the public event directory.'],
            ],
        ];
    }
    $active = ['label' => 'Visibility', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'],
        'required' => true, 'default' => '1'];
    $identity = [
        'name' => ['label' => "$name name", 'required' => true, 'min' => 2, 'max' => $section === 'courses' ? 150 : 100],
        'slug' => ['label' => 'URL slug', 'type' => 'slug', 'required' => true, 'max' => $section === 'courses' ? 180 : 120,
            'readonly' => $entry !== null, 'hint' => $entry ? 'This URL stays the same when you rename the record.'
                : 'Use lowercase letters, numbers and hyphens, such as computer-science.'],
    ];
    $description = ['label' => 'Description', 'type' => 'textarea', 'required' => true, 'wide' => true];
    if ($section === 'departments') {
        return [
            'Department details' => $identity + [
                'office_location' => ['label' => 'Office location', 'max' => 150],
                'contact_email' => ['label' => 'Contact email', 'type' => 'email', 'max' => 254],
                'description' => $description,
            ],
            'Appearance and visibility' => [
                'image_path' => $image,
                'is_active' => $active + ['hint' => 'An inactive department hides its page, courses and faculty from the website.'],
            ],
        ];
    }

    $departments = [];
    foreach (catalog_departments() as $department) {
        $departments[$department['id']] = $department['name'] . ($department['is_active'] ? '' : ' (inactive)');
    }
    $departmentField = ['label' => 'Department', 'type' => 'select', 'required' => true, 'options' => $departments];

    if ($section === 'faculty') {
        return [
            'Faculty details' => [
                'full_name' => ['label' => 'Full name', 'required' => true, 'min' => 2, 'max' => 100],
                'department_id' => $departmentField,
                'designation' => ['label' => 'Designation', 'required' => true, 'max' => 100],
                'specialization' => ['label' => 'Specialization', 'max' => 255],
                'qualifications' => ['label' => 'Qualifications', 'type' => 'textarea', 'required' => true, 'wide' => true],
                'bio' => ['label' => 'Biography', 'type' => 'textarea', 'wide' => true],
                'email' => ['label' => 'Public email', 'type' => 'email', 'max' => 254],
                'photo_path' => ['label' => 'Portrait', 'type' => 'select', 'options' => catalog_images($entry['photo_path'] ?? null)],
            ],
            'Visibility' => [
                'is_active' => $active + ['hint' => 'The profile and its department must both be active to appear on the website.'],
                'display_order' => ['label' => 'Display order', 'type' => 'integer', 'required' => true,
                    'min' => 0, 'max' => 65535, 'default' => '0', 'hint' => 'Lower numbers appear first within the department.'],
            ],
        ];
    }

    return [
        'Course essentials' => $identity + [
            'department_id' => $departmentField + [
                'hint' => 'Courses with past enquiries must stay in their original department.'],
            'level' => ['label' => 'Level', 'type' => 'select', 'required' => true, 'options' => COURSE_LEVELS],
            'qualification' => ['label' => 'Qualification', 'required' => true, 'max' => 100],
            'duration_months' => ['label' => 'Duration (months)', 'type' => 'integer', 'required' => true, 'min' => 1, 'max' => 120],
        ],
        'Course content' => [
            'short_description' => ['label' => 'Short description', 'type' => 'textarea', 'required' => true,
                'max' => 300, 'rows' => 2, 'wide' => true, 'hint' => 'Shown on course cards.'],
            'description' => $description,
            'eligibility' => ['label' => 'Eligibility', 'type' => 'textarea', 'required' => true, 'wide' => true],
            'study_areas' => ['label' => 'Study areas', 'type' => 'textarea', 'hint' => 'Enter one item per line.', 'store_empty' => true],
            'career_paths' => ['label' => 'Career pathways', 'type' => 'textarea', 'hint' => 'Enter one item per line.', 'store_empty' => true],
        ],
        'Fees and intake' => [
            'tuition_fee' => ['label' => 'Tuition fee', 'type' => 'fee', 'hint' => 'Enter an amount, fee basis and currency together.'],
            'fee_basis' => ['label' => 'Fee basis', 'type' => 'select', 'options' => ['semester' => 'Per semester', 'year' => 'Per year', 'total' => 'Total']],
            'currency_code' => ['label' => 'Currency code', 'type' => 'currency', 'max' => 3, 'hint' => 'Use a three-letter code such as BDT.'],
            'seat_capacity' => ['label' => 'Advertised intake', 'type' => 'integer', 'min' => 1, 'max' => 65535],
        ],
        'Appearance and visibility' => [
            'image_path' => $image,
            'is_active' => $active + ['hint' => 'The course and its department must both be active to appear on the website.'],
            'is_featured' => ['label' => 'Feature on the home page', 'type' => 'select', 'required' => true,
                'options' => ['0' => 'No', '1' => 'Yes'], 'default' => '0'],
        ],
    ];
}

function catalog_row(string $section, int $id, bool $forUpdate = false): ?array
{
    if (!isset(CATALOG_SECTIONS[$section])) {
        throw new InvalidArgumentException('Unknown catalog section.');
    }
    $query = db()->prepare("SELECT * FROM $section WHERE id = ?" . ($forUpdate ? ' FOR UPDATE' : ''));
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function catalog_revision(array $entry): string
{
    return hash('sha256', serialize($entry));
}

/** Search all records, including inactive ones, using a bound, literal search. */
function catalog_admin_list(string $section, array $input): array
{
    if (!isset(CATALOG_SECTIONS[$section])) {
        throw new InvalidArgumentException('Unknown catalog section.');
    }
    $search = mb_substr(catalog_input($input, 'q'), 0, 100);
    $visibility = catalog_input($input, 'visibility');
    $visibility = isset(catalog_visibility_options($section)[$visibility]) ? $visibility : '';
    $hasDepartment = catalog_has_department($section);
    $isFaculty = $section === 'faculty';
    $isPublishing = in_array($section, ['news', 'events'], true);
    $departmentId = $hasDepartment ? max(0, (int) filter_var(catalog_input($input, 'department'), FILTER_VALIDATE_INT)) : 0;
    $page = max(1, (int) filter_var(catalog_input($input, 'page'), FILTER_VALIDATE_INT));
    $from = " FROM $section r" . ($hasDepartment ? ' JOIN departments d ON d.id = r.department_id' : '');
    $name = $isFaculty ? 'r.full_name' : ($isPublishing ? 'r.title' : 'r.name');
    $searchColumn = $isFaculty ? 'r.designation' : 'r.slug';
    $conditions = [];
    $params = [];

    if ($search !== '') {
        $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $conditions[] = "($name LIKE ? ESCAPE '!' OR $searchColumn LIKE ? ESCAPE '!')";
        $params = [$term, $term];
    }
    if ($departmentId > 0) {
        $conditions[] = 'r.department_id = ?';
        $params[] = $departmentId;
    }
    if ($visibility === 'active') {
        $conditions[] = $hasDepartment ? 'r.is_active = 1 AND d.is_active = 1' : 'r.is_active = 1';
    } elseif ($visibility === 'inactive') {
        $conditions[] = 'r.is_active = 0';
    } elseif ($visibility === 'hidden') {
        $conditions[] = 'r.is_active = 1 AND d.is_active = 0';
    } elseif ($section === 'news' && $visibility === 'published') {
        $conditions[] = "r.status = 'published' AND r.published_at <= UTC_TIMESTAMP()";
    } elseif ($visibility === 'scheduled') {
        $conditions[] = "r.status = 'published' AND r.published_at > UTC_TIMESTAMP()";
    } elseif ($visibility !== '') {
        $conditions[] = 'r.status = ?';
        $params[] = $visibility;
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $count = db()->prepare('SELECT COUNT(*)' . $from . $where);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / CATALOG_PAGE_SIZE));
    $page = min($page, $pages);
    $offset = ($page - 1) * CATALOG_PAGE_SIZE;
    $columns = match ($section) {
        'courses' => 'r.is_active, r.slug, r.level, r.is_featured, d.name AS department_name, d.is_active AS department_active',
        'faculty' => 'r.is_active, r.designation, d.name AS department_name, d.is_active AS department_active',
        'departments' => 'r.is_active, r.slug, (SELECT COUNT(*) FROM courses c WHERE c.department_id = r.id) AS course_count',
        'news' => "r.slug, r.status, r.published_at AS date, (r.status = 'published' AND r.published_at <= UTC_TIMESTAMP()) AS is_public",
        'events' => "r.slug, r.status, r.starts_at AS date, (r.status IN ('published', 'cancelled')) AS is_public",
    };
    $query = db()->prepare("SELECT r.id, $name AS name, $columns" . $from . $where
        . " ORDER BY $name, r.id LIMIT " . CATALOG_PAGE_SIZE . ' OFFSET ' . $offset);
    $query->execute($params);

    return ['rows' => $query->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages,
        'q' => $search, 'visibility' => $visibility, 'department' => $departmentId];
}

function validate_catalog_field(array $field, string $value): ?string
{
    if ($value === '') {
        return !empty($field['required']) ? 'This field is required.' : null;
    }
    $type = $field['type'] ?? 'text';
    if (!mb_check_encoding($value)) {
        return 'Enter valid text.';
    }
    if ($type === 'integer') {
        if (!preg_match('/^[0-9]{1,5}$/D', $value) || (int) $value < $field['min'] || (int) $value > $field['max']) {
            return "Enter a whole number from {$field['min']} to {$field['max']}.";
        }
        return null;
    }
    if ($type === 'select') {
        return array_key_exists($value, $field['options']) ? null : 'Choose an available option.';
    }
    if ($type === 'datetime') {
        return catalog_parse_utc($value) === null ? 'Enter a valid date and time in UTC.' : null;
    }
    if ($type === 'textarea' && strlen($value) > 65535) {
        return 'This text is too long. Shorten it and try again.';
    }
    $errors = validate_length($value, 'value', $field['min'] ?? 0, $field['max'] ?? 65535, '');
    if ($errors) {
        return $errors['value'];
    }

    return match ($type) {
        'slug' => preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $value) ? null : 'Use lowercase letters, numbers and hyphens between words.',
        'email' => validate_email($value, 'email')['email'] ?? null,
        'currency' => preg_match('/^[A-Z]{3}$/D', $value) ? null : 'Enter a three-letter currency code.',
        'fee' => preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/D', $value) ? null
            : 'Enter a non-negative amount with up to 8 digits before the decimal and 2 after it.',
        default => null,
    };
}

/** Validate the HTML datetime-local format without rolling invalid dates forward. */
function catalog_parse_utc(string $value): ?string
{
    if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}(:[0-9]{2})?$/D', $value)) {
        return null;
    }
    $format = strlen($value) === 16 ? 'Y-m-d\TH:i' : 'Y-m-d\TH:i:s';
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
    return $date && $date->format($format) === $value ? $date->format('Y-m-d H:i:s') : null;
}

function catalog_edit_values(array $groups, array $input, ?array $entry, bool $submitted): array
{
    $values = [];
    foreach ($groups as $fields) {
        foreach ($fields as $key => $field) {
            if ($submitted && empty($field['readonly'])) {
                $values[$key] = catalog_input($input, $key);
            } else {
                $values[$key] = (string) ($entry === null ? ($field['default'] ?? '') : ($entry[$key] ?? ''));
                if (($field['type'] ?? '') === 'datetime') {
                    $values[$key] = str_replace(' ', 'T', $values[$key]);
                }
            }
        }
    }
    return $values;
}

/** Only the field keys defined by catalog_fields() can become SQL columns. */
function save_catalog_record(string $section, ?array $entry, int $adminId, array $groups, array $input): array
{
    if (!isset(CATALOG_SECTIONS[$section])) {
        throw new InvalidArgumentException('Unknown catalog section.');
    }
    $errors = [];
    $values = catalog_edit_values($groups, $input, $entry, true);
    $data = [];
    foreach ($groups as $fields) {
        foreach ($fields as $key => $field) {
            $value = $values[$key];
            if (($field['type'] ?? '') === 'currency') {
                $value = strtoupper($value);
            }
            $error = isset($input[$key]) && !is_string($input[$key]) && empty($field['readonly'])
                ? 'Enter a single value.' : validate_catalog_field($field, $value);
            if ($error !== null) {
                $errors[$key] = $error;
            }
            $data[$key] = $value === '' && empty($field['store_empty']) ? null : $value;
            if (($field['type'] ?? '') === 'datetime' && $value !== '') {
                $data[$key] = catalog_parse_utc($value);
            }
        }
    }

    if ($section === 'courses') {
        $feeFields = ['tuition_fee', 'fee_basis', 'currency_code'];
        $feeValues = array_intersect_key($data, array_flip($feeFields));
        if (count(array_filter($feeValues, static fn ($value) => $value !== null)) > 0) {
            foreach ($feeValues as $key => $value) {
                if ($value === null && !isset($errors[$key])) {
                    $errors[$key] = 'Fill in all three fee fields, or leave all three blank.';
                }
            }
        }
    }
    if ($section === 'news' && $data['status'] === 'published') {
        foreach (['excerpt' => 'Add a summary before publishing.', 'body' => 'Add article text before publishing.'] as $key => $message) {
            if ($data[$key] === '' && !isset($errors[$key])) {
                $errors[$key] = $message;
            }
        }
        $data['published_at'] ??= gmdate('Y-m-d H:i:s');
    }
    if ($section === 'events' && $data['starts_at'] !== null && $data['ends_at'] !== null
        && $data['ends_at'] < $data['starts_at']) {
        $errors['ends_at'] = 'The end time must be on or after the start time.';
    }

    $id = $entry === null ? null : (int) $entry['id'];
    if ($entry !== null && !hash_equals(catalog_revision($entry), catalog_input($input, 'revision'))) {
        $errors['_conflict'] = CATALOG_CONFLICT;
    }
    if ($errors) {
        return [$id, $errors];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $actor = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin' AND is_active = 1 LOCK IN SHARE MODE");
        $actor->execute([$adminId]);
        if (!$actor->fetchColumn()) {
            $pdo->rollBack();
            return [$id, ['_form' => 'Your administrator account is no longer active. Sign in again.']];
        }
        if ($id !== null) {
            $current = catalog_row($section, $id, true);
            if ($current === null || !hash_equals(catalog_revision($entry), catalog_revision($current))) {
                $pdo->rollBack();
                return [$id, ['_conflict' => CATALOG_CONFLICT]];
            }
            if ($section === 'courses' && (int) $current['department_id'] !== (int) $data['department_id']) {
                $query = $pdo->prepare('SELECT 1 FROM admission_enquiries WHERE course_id = ? LIMIT 1');
                $query->execute([$id]);
                if ($query->fetchColumn()) {
                    $pdo->rollBack();
                    return [$id, ['department_id' => 'This course has past enquiries. Keep its original department, or create a new course in the other department.']];
                }
            }
        }

        if ($id === null) {
            $data['created_by'] = $adminId;
            $columns = implode(', ', array_keys($data));
            $placeholders = implode(', ', array_fill(0, count($data), '?'));
            $pdo->prepare("INSERT INTO $section ($columns) VALUES ($placeholders)")->execute(array_values($data));
            $id = (int) $pdo->lastInsertId();
        } else {
            $data['updated_by'] = $adminId;
            $assignments = implode(' = ?, ', array_keys($data)) . ' = ?';
            $pdo->prepare("UPDATE $section SET $assignments WHERE id = ?")->execute([...array_values($data), $id]);
        }
        $pdo->commit();
        return [$id, []];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error instanceof PDOException) {
            $message = $error->getMessage();
            if (db_error_code($error) === 1062) {
                if (in_array($section, ['courses', 'departments', 'news', 'events'], true)
                    && str_contains($message, "uq_{$section}_slug")) {
                    return [$id, ['slug' => 'This URL slug is already in use.']];
                }
                if (str_contains($message, 'uq_courses_department_name') || str_contains($message, 'uq_departments_name')) {
                    return [$id, ['name' => $section === 'courses' ? 'This department already has a course with this name.'
                        : 'A department with this name already exists.']];
                }
            }
            if (db_error_code($error) === 1451 && str_contains($message, 'fk_enquiries_course_department')) {
                return [$id, ['department_id' => 'This course now has an enquiry. Keep its original department.']];
            }
            if (db_error_code($error) === 1452 && (str_contains($message, 'fk_courses_department')
                || str_contains($message, 'fk_faculty_department'))) {
                return [$id, ['department_id' => 'This department is no longer available.']];
            }
        }
        throw $error;
    }
}
