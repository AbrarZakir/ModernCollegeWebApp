<?php
/** Validation and persistence for student contact details. */
declare(strict_types=1);

function validate_student_profile(array $input): array
{
    $details = ['full_name' => '', 'phone' => null];
    $errors = [];
    foreach (array_keys($details) as $key) {
        $value = $input[$key] ?? null;
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            $errors[$key] = $key === 'full_name'
                ? 'Enter your full name as text.'
                : 'Enter a phone number or leave the field blank.';
            continue;
        }

        $value = trim($value);
        if ($key === 'full_name') {
            $details[$key] = $value;
            $errors += validate_name($value, $key);
        } elseif ($value !== '') {
            $details[$key] = $value;
            $errors += validate_phone($value, $key);
        }
    }
    return [$details, $errors];
}

/** Only editable contact details affect the revision. */
function student_profile_revision(array $details): string
{
    return hash('sha256', serialize([$details['full_name'], $details['phone']]));
}

/**
 * Check the active student and revision while holding a row lock. On a
 * conflict, return the latest details for review alongside the draft.
 */
function save_student_profile(int $studentId, array $details, string $revision): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare(
            'SELECT full_name, phone FROM users WHERE id = ? AND role = ? AND is_active = 1 FOR UPDATE'
        );
        $query->execute([$studentId, ROLE_USER]);
        $current = $query->fetch();
        if (!$current || !hash_equals(student_profile_revision($current), $revision)) {
            $pdo->rollBack();
            return ['saved' => false, 'current' => $current ?: null];
        }

        $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')
            ->execute([$details['full_name'], $details['phone'], $studentId]);
        $pdo->commit();
        return ['saved' => true, 'current' => $details];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
