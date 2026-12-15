<?php
/** Student-owned course shortlists. */
declare(strict_types=1);

/** Null means the shortlist table is waiting for its migration. */
function student_has_saved_course(int $studentId, int $courseId): ?bool
{
    try {
        $query = db()->prepare('SELECT 1 FROM saved_courses WHERE user_id = ? AND course_id = ?');
        $query->execute([$studentId, $courseId]);
        return (bool) $query->fetchColumn();
    } catch (PDOException $error) {
        if (db_error_code($error) === 1146) {
            return null;
        }
        throw $error;
    }
}

function student_saved_courses(int $studentId): array
{
    $query = db()->prepare(
        'SELECT c.id, c.name, c.slug, d.name AS department_name,
                (c.is_active = 1 AND d.is_active = 1) AS available
           FROM saved_courses s
           JOIN courses c ON c.id = s.course_id
           JOIN departments d ON d.id = c.department_id
          WHERE s.user_id = ?
          ORDER BY s.saved_at DESC, c.name, c.id'
    );
    $query->execute([$studentId]);
    return $query->fetchAll();
}

/** Save once, and check visibility in the write so a stale form cannot add a hidden course. */
function save_student_course(int $studentId, int $courseId): bool
{
    $query = db()->prepare(
        'INSERT INTO saved_courses (user_id, course_id)
         SELECT u.id, c.id
           FROM users u JOIN courses c ON c.id = ?
           JOIN departments d ON d.id = c.department_id
          WHERE u.id = ? AND u.role = ? AND u.is_active = 1 AND c.is_active = 1 AND d.is_active = 1
         ON DUPLICATE KEY UPDATE saved_at = saved_courses.saved_at'
    );
    $query->execute([$courseId, $studentId, ROLE_USER]);
    if ($query->rowCount() > 0) {
        return true;
    }
    // The same bookmark may already exist. Check whether it is still available.
    $query = db()->prepare(
        'SELECT 1 FROM saved_courses s
           JOIN users u ON u.id = s.user_id
           JOIN courses c ON c.id = s.course_id
           JOIN departments d ON d.id = c.department_id
          WHERE s.user_id = ? AND s.course_id = ? AND u.role = ? AND u.is_active = 1
            AND c.is_active = 1 AND d.is_active = 1'
    );
    $query->execute([$studentId, $courseId, ROLE_USER]);
    return (bool) $query->fetchColumn();
}

function remove_student_saved_course(int $studentId, int $courseId): void
{
    $query = db()->prepare(
        'DELETE s FROM saved_courses s JOIN users u ON u.id = s.user_id
          WHERE s.user_id = ? AND s.course_id = ? AND u.role = ? AND u.is_active = 1'
    );
    $query->execute([$studentId, $courseId, ROLE_USER]);
}
