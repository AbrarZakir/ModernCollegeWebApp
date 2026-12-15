<?php
/**
 * Admission enquiries (Feature: Admission Enquiry Form).
 *
 * Anyone can send an enquiry. When a signed-in student sends one, it is
 * linked to their account (user_id) and appears on their "My account" page.
 */

declare(strict_types=1);

const ENQUIRY_STATUSES = [
    'new'       => 'Received',
    'contacted' => 'Contacted',
    'closed'    => 'Closed',
];

/**
 * Validate the enquiry form. Returns [clean data, errors by field].
 * Also confirms that the course exists, is active, and belongs to the
 * chosen department, so the database's composite foreign key never has
 * to reject the insert.
 */
function validate_enquiry(array $in): array
{
    $data = [
        'full_name'          => trim((string) ($in['full_name'] ?? '')),
        'phone'              => trim((string) ($in['phone'] ?? '')),
        'email'              => mb_strtolower(trim((string) ($in['email'] ?? ''))),
        'department_id'      => filter_var($in['department_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
        'course_id'          => filter_var($in['course_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
        'previous_education' => trim((string) ($in['previous_education'] ?? '')),
        'message'            => trim((string) ($in['message'] ?? '')),
    ];
    $errors = [];

    $errors += validate_name($data['full_name'], 'full_name');
    $errors += validate_phone($data['phone'], 'phone');
    $errors += validate_email($data['email'], 'email');

    if ($data['department_id'] === false) {
        $errors['department_id'] = 'Choose a department.';
    }
    if ($data['course_id'] === false) {
        $errors['course_id'] = 'Choose a course.';
    }
    if (!isset($errors['department_id']) && !isset($errors['course_id'])) {
        $stmt = db()->prepare(
            'SELECT c.department_id FROM courses c JOIN departments d ON d.id = c.department_id
              WHERE c.id = ? AND c.is_active = 1 AND d.is_active = 1'
        );
        $stmt->execute([$data['course_id']]);
        $courseDepartment = $stmt->fetchColumn();
        if ($courseDepartment === false) {
            $errors['course_id'] = 'This course is no longer available. Please choose another.';
        } elseif ((int) $courseDepartment !== $data['department_id']) {
            $errors['course_id'] = 'This course is not offered by the chosen department.';
        }
    }

    $errors += validate_length($data['previous_education'], 'previous_education', 2, 1000,
        'Tell us about your previous education.');
    $errors += validate_length($data['message'], 'message', 0, 2000, '');

    $data['message'] = $data['message'] === '' ? null : $data['message']; // optional -> NULL
    return [$data, $errors];
}

/** Public reference such as ENQ-2026-7K3F9Q (matches chk_enquiries_reference). */
function new_enquiry_reference(): string
{
    return sprintf('ENQ-%s-%s', gmdate('Y'), strtoupper(bin2hex(random_bytes(3))));
}

/** Save a validated enquiry. Returns null if the course is no longer available. */
function create_enquiry(array $data, ?int $userId): ?string
{
    $stmt = db()->prepare(
        'INSERT INTO admission_enquiries
            (reference_no, user_id, full_name, phone, email,
             preferred_department_id, course_id, previous_education, message)
         SELECT ?, ?, ?, ?, ?, d.id, c.id, ?, ?
           FROM courses c JOIN departments d ON d.id = c.department_id
          WHERE d.id = ? AND c.id = ? AND d.is_active = 1 AND c.is_active = 1'
    );
    // A random reference can, very rarely, repeat. Try again with a new one.
    for ($attempt = 1; ; $attempt++) {
        $reference = new_enquiry_reference();
        try {
            $stmt->execute([
                $reference, $userId, $data['full_name'], $data['phone'], $data['email'],
                $data['previous_education'], $data['message'], $data['department_id'], $data['course_id'],
            ]);
            return $stmt->rowCount() === 1 ? $reference : null;
        } catch (PDOException $e) {
            $duplicateReference = db_error_code($e) === 1062 && str_contains($e->getMessage(), 'uq_enquiries_reference');
            if (!$duplicateReference || $attempt >= 5) {
                throw $e;
            }
        }
    }
}

/** A student's own enquiries, newest first. */
function enquiries_for_user(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT e.reference_no, e.status, e.created_at, e.updated_at,
                c.name AS course_name, c.slug AS course_slug, d.name AS department_name,
                (c.is_active = 1 AND d.is_active = 1) AS course_visible
           FROM admission_enquiries e
           JOIN courses c     ON c.id = e.course_id
           JOIN departments d ON d.id = e.preferred_department_id
          WHERE e.user_id = ?
          ORDER BY e.created_at DESC, e.id DESC'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/** Departments and their courses for the two linked drop-downs. */
function enquiry_form_options(): array
{
    $rows = db()->query(
        'SELECT d.id AS department_id, d.name AS department_name,
                c.id AS course_id, c.name AS course_name, c.slug AS course_slug
           FROM departments d
           JOIN courses c ON c.department_id = d.id AND c.is_active = 1
          WHERE d.is_active = 1
          ORDER BY d.name, c.name'
    )->fetchAll();

    $departments = [];
    foreach ($rows as $row) {
        $id = (int) $row['department_id'];
        $departments[$id] ??= ['id' => $id, 'name' => $row['department_name'], 'courses' => []];
        $departments[$id]['courses'][] = [
            'id' => (int) $row['course_id'], 'name' => $row['course_name'], 'slug' => $row['course_slug'],
        ];
    }
    return array_values($departments);
}
