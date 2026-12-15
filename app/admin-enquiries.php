<?php
/** Staff enquiry queries and atomic, append-only follow-up updates. */

declare(strict_types=1);

const ADMIN_ENQUIRY_STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'];
const ADMIN_ENQUIRIES_PER_PAGE = 20;
const ENQUIRY_CONFLICT_MESSAGE = 'This enquiry changed after you opened it. Review the current details and history before saving your draft again.';

/** Treat malformed array inputs as missing, never as strings or IDs. */
function enquiry_input(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function admin_enquiry_filters(array $input): array
{
    $status = enquiry_input($input, 'status');
    $owner = enquiry_input($input, 'owner');
    return [
        'q' => mb_substr(enquiry_input($input, 'q'), 0, 100),
        'status' => isset(ADMIN_ENQUIRY_STATUSES[$status]) ? $status : '',
        'department' => max(0, (int) filter_var(enquiry_input($input, 'department'), FILTER_VALIDATE_INT)),
        'owner' => $owner === 'unassigned' ? $owner : (string) max(0, (int) filter_var($owner, FILTER_VALIDATE_INT)),
        'page' => max(1, (int) filter_var(enquiry_input($input, 'page'), FILTER_VALIDATE_INT)),
    ];
}

/** Includes inactive departments: historical enquiries must remain findable. */
function admin_enquiry_departments(): array
{
    return db()->query('SELECT id, name, is_active FROM departments ORDER BY name')->fetchAll();
}

function enquiry_staff(bool $activeOnly = true): array
{
    return db()->query("SELECT id, full_name, is_active FROM users WHERE role = 'admin'"
        . ($activeOnly ? ' AND is_active = 1' : '') . ' ORDER BY full_name, id')->fetchAll();
}

/** Filter and paginate in SQL; user values are always bound parameters. */
function admin_enquiry_list(array $filters): array
{
    $where = [];
    $params = [];
    if ($filters['q'] !== '') {
        // Search for literal percent/underscore characters, not LIKE wildcards.
        $term = '%' . strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(e.reference_no LIKE ? ESCAPE '!' OR e.full_name LIKE ? ESCAPE '!' OR e.email LIKE ? ESCAPE '!')";
        array_push($params, $term, $term, $term);
    }
    foreach (['status' => 'e.status', 'department' => 'e.preferred_department_id'] as $key => $column) {
        if ($filters[$key] !== '' && $filters[$key] !== 0) {
            $where[] = "$column = ?";
            $params[] = $filters[$key];
        }
    }
    if ($filters['owner'] === 'unassigned') {
        $where[] = 'e.handled_by IS NULL';
    } elseif ((int) $filters['owner'] > 0) {
        $where[] = 'e.handled_by = ?';
        $params[] = (int) $filters['owner'];
    }
    $condition = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = db()->prepare('SELECT COUNT(*) FROM admission_enquiries e' . $condition);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / ADMIN_ENQUIRIES_PER_PAGE));
    $page = min($filters['page'], $pages);
    $offset = ($page - 1) * ADMIN_ENQUIRIES_PER_PAGE;
    $query = db()->prepare(
        'SELECT e.id, e.reference_no, e.full_name, e.email, e.status, e.created_at,
                c.name AS course_name, d.name AS department_name, u.full_name AS handler_name
           FROM admission_enquiries e
           JOIN courses c ON c.id = e.course_id
           JOIN departments d ON d.id = e.preferred_department_id
           LEFT JOIN users u ON u.id = e.handled_by' . $condition
        . ' ORDER BY e.created_at DESC, e.id DESC LIMIT ' . ADMIN_ENQUIRIES_PER_PAGE . ' OFFSET ' . $offset
    );
    $query->execute($params);
    return ['rows' => $query->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function admin_find_enquiry(int $id): ?array
{
    $query = db()->prepare(
        'SELECT e.*, c.name AS course_name, d.name AS department_name, u.full_name AS handler_name,
                (SELECT COALESCE(MAX(n.id), 0) FROM enquiry_notes n WHERE n.enquiry_id = e.id) AS last_note_id
           FROM admission_enquiries e
           JOIN courses c ON c.id = e.course_id
           JOIN departments d ON d.id = e.preferred_department_id
           LEFT JOIN users u ON u.id = e.handled_by WHERE e.id = ?'
    );
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function admin_enquiry_history(int $id): array
{
    $query = db()->prepare(
        'SELECT n.*, u.full_name AS author_name FROM enquiry_notes n
           JOIN users u ON u.id = n.created_by WHERE n.enquiry_id = ? ORDER BY n.id DESC'
    );
    $query->execute([$id]);
    return $query->fetchAll();
}

/** The history ID detects even note-only changes within the same second. */
function enquiry_revision(array $row): string
{
    return hash('sha256', implode(':', [$row['id'], $row['status'], $row['handled_by'] ?? '',
        $row['updated_at'], $row['last_note_id']]));
}

function validate_enquiry_followup(array $input): array
{
    $owner = enquiry_input($input, 'handled_by');
    $data = [
        'status' => enquiry_input($input, 'status'),
        'handled_by' => $owner === '' ? null : filter_var($owner, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
        'note' => enquiry_input($input, 'note'),
        'revision' => enquiry_input($input, 'revision'),
    ];
    $errors = [];
    if (!isset(ADMIN_ENQUIRY_STATUSES[$data['status']])) {
        $errors['status'] = 'Choose a valid status.';
    }
    if ($data['handled_by'] === false || ($owner === '' && $data['status'] !== 'new')) {
        $errors['handled_by'] = 'Assign an active administrator before marking this enquiry contacted or closed.';
    }
    if (isset($input['handled_by']) && !is_string($input['handled_by'])) {
        $errors['handled_by'] = 'Choose a valid administrator.';
    }
    if (isset($input['note']) && !is_string($input['note'])) {
        $errors['note'] = 'Enter a text note.';
    } else {
        $errors += validate_length($data['note'], 'note', 0, 2000, '');
    }
    if (!preg_match('/^[a-f0-9]{64}$/', $data['revision'])) {
        $errors['_form'] = 'The form is out of date. Reload this page before saving.';
    }
    return [$data, $errors];
}

/**
 * Lock the enquiry, check its revision and save ownership, status and history
 * together. A stale form (including a repeated POST) cannot overwrite changes.
 * Returns field errors; unexpected database errors roll back and propagate.
 */
function save_enquiry_followup(int $id, int $actorId, array $input): array
{
    [$data, $errors] = validate_enquiry_followup($input);
    if ($errors) {
        return $errors;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT * FROM admission_enquiries WHERE id = ? FOR UPDATE');
        $query->execute([$id]);
        $row = $query->fetch();
        if (!$row) {
            $pdo->rollBack();
            return ['_form' => 'This enquiry no longer exists. Return to the enquiry list.'];
        }
        $query = $pdo->prepare('SELECT COALESCE(MAX(id), 0) FROM enquiry_notes WHERE enquiry_id = ?');
        $query->execute([$id]);
        $row['last_note_id'] = $query->fetchColumn();
        if (!hash_equals(enquiry_revision($row), $data['revision'])) {
            $pdo->rollBack();
            return ['_conflict' => ENQUIRY_CONFLICT_MESSAGE];
        }
        // Keep the actor and assignee active admins until this transaction commits.
        $query = $pdo->prepare('SELECT id, full_name, role, is_active FROM users WHERE id IN (?, ?) ORDER BY id LOCK IN SHARE MODE');
        $query->execute([$actorId, $data['handled_by'] ?? $actorId]);
        $staff = [];
        foreach ($query->fetchAll() as $person) {
            if ($person['role'] === ROLE_ADMIN && $person['is_active']) {
                $staff[(int) $person['id']] = $person['full_name'];
            }
        }
        if (!isset($staff[$actorId])) {
            $errors['_form'] = 'Your administrator account is no longer active. Sign in again.';
        }
        if ($data['handled_by'] !== null && !isset($staff[$data['handled_by']])) {
            $errors['handled_by'] = 'Choose an active administrator. This account is no longer available.';
        }
        if ($errors) {
            $pdo->rollBack();
            return $errors;
        }
        $previousOwner = $row['handled_by'] === null ? null : (int) $row['handled_by'];
        $ownerChanged = $previousOwner !== $data['handled_by'];
        $statusChanged = $row['status'] !== $data['status'];
        if (!$ownerChanged && !$statusChanged && $data['note'] === '') {
            $pdo->rollBack();
            return ['_form' => 'Change the status or assignment, or add a private note before saving.'];
        }
        $pdo->prepare('UPDATE admission_enquiries SET status = ?, handled_by = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?')
            ->execute([$data['status'], $data['handled_by'], $id]);
        $insert = $pdo->prepare('INSERT INTO enquiry_notes (enquiry_id, created_by, note, old_status, new_status) VALUES (?, ?, ?, ?, ?)');
        if ($ownerChanged) {
            $previous = 'Unassigned';
            if ($previousOwner !== null) {
                $query = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
                $query->execute([$previousOwner]);
                $previous = $query->fetchColumn() . ' (#' . $previousOwner . ')';
            }
            $next = $data['handled_by'] === null ? 'Unassigned'
                : $staff[$data['handled_by']] . ' (#' . $data['handled_by'] . ')';
            $insert->execute([$id, $actorId, 'Assignment changed: ' . $previous . ' → ' . $next . '.', null, null]);
        }
        if ($statusChanged || $data['note'] !== '') {
            $insert->execute([$id, $actorId, $data['note'] === '' ? null : $data['note'],
                $statusChanged ? $row['status'] : null, $statusChanged ? $data['status'] : null]);
        }
        $pdo->commit();
        return [];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
