<?php
/**
 * Integration checks against a disposable database, never the application DB.
 * Run with --integration; add --http to exercise actual pages and sessions.
 * Connection credentials come from the same DB_* environment variables as the app.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || !in_array('--integration', $argv, true)) {
    exit("Run from the terminal with --integration (optionally --http).\n");
}
require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/validation.php';
require __DIR__ . '/../app/auth.php';
require __DIR__ . '/../app/enquiries.php';
require __DIR__ . '/../app/admin-enquiries.php';

$settings = require __DIR__ . '/../app/config.php';
$c = $settings['db'];
$dsn = $c['socket'] !== '' ? "mysql:unix_socket={$c['socket']};charset=utf8mb4"
    : "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4";
$server = new PDO($dsn, $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$testName = 'college_test_' . bin2hex(random_bytes(6));
putenv('DB_NAME=' . $testName);
$checks = 0;
$web = null;
$webLog = null;
$sessionDir = null;

function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    $checks++;
    echo "PASS: $label\n";
}

function followup(int $id, string $status, ?int $owner, string $note = ''): array
{
    return ['status' => $status, 'handled_by' => $owner === null ? '' : (string) $owner,
        'note' => $note, 'revision' => enquiry_revision(admin_find_enquiry($id))];
}

try {
    $server->exec("CREATE DATABASE `$testName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
    $schema = preg_replace('/CREATE DATABASE IF NOT EXISTS college_website.*?;/s', '', $schema);
    $schema = str_replace('USE college_website;', '', $schema);
    db()->exec($schema);
    $password = 'Test-password-123!';
    $insert = db()->prepare('INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?)');
    foreach ([['First Admin', 'first@example.test', 'admin', 1], ['Second Admin', 'second@example.test', 'admin', 1],
        ['Test Student', 'student@example.test', 'user', 1], ['Inactive Admin', 'inactive@example.test', 'admin', 0]] as $person) {
        $insert->execute([$person[0], $person[1], password_hash($password, PASSWORD_DEFAULT), $person[2], $person[3]]);
    }
    db()->exec(str_replace('USE college_website;', '', file_get_contents(__DIR__ . '/../database/seed.sql')));
    $course = db()->query('SELECT id, department_id FROM courses ORDER BY id LIMIT 1')->fetch();
    $data = ['full_name' => 'Enquiry Student', 'phone' => '+8801700000000', 'email' => 'enquiry@example.test',
        'department_id' => $course['department_id'], 'course_id' => $course['id'],
        'previous_education' => 'Higher secondary', 'message' => '<script>alert("message")</script>'];
    create_enquiry($data, 3);
    $id = (int) db()->lastInsertId();
    $input = followup($id, 'contacted', 1, 'Discussed entry requirements.');
    check(save_enquiry_followup($id, 1, $input) === [], 'assign, contact and add note');
    $row = admin_find_enquiry($id);
    check($row['status'] === 'contacted' && (int) $row['handled_by'] === 1, 'status and owner persisted');
    check(count(admin_enquiry_history($id)) === 2, 'assignment and status/note have audit entries');
    check(isset(save_enquiry_followup($id, 1, $input)['_conflict']), 'duplicate POST rejected');
    check(count(admin_enquiry_history($id)) === 2, 'duplicate POST adds no history');
    $stale = followup($id, 'closed', 1);
    check(save_enquiry_followup($id, 2, followup($id, 'contacted', 1, 'A second admin added a note.')) === [], 'note-only save');
    check(isset(save_enquiry_followup($id, 1, $stale)['_conflict']), 'stale status update blocked after note-only change');
    check(admin_find_enquiry($id)['status'] === 'contacted', 'conflict preserves current status');
    check(isset(save_enquiry_followup($id, 1, followup($id, 'closed', null))['handled_by']), 'closed requires owner');
    check(isset(save_enquiry_followup($id, 1, followup($id, 'closed', 3))['handled_by']), 'student cannot own follow-up');
    check(isset(save_enquiry_followup($id, 1, followup($id, 'closed', 4))['handled_by']), 'inactive admin cannot own follow-up');
    check(isset(save_enquiry_followup($id, 3, followup($id, 'closed', 1))['_form']), 'student cannot act as staff');
    check(isset(save_enquiry_followup($id, 4, followup($id, 'closed', 1))['_form']), 'inactive admin cannot act');
    check(isset(save_enquiry_followup($id, 1, followup($id, 'contacted', 1))['_form']), 'empty unchanged save rejected');
    check(isset(save_enquiry_followup($id, 1, followup($id, 'unknown', 1))['status']), 'unknown status rejected');
    check(isset(save_enquiry_followup($id, 1, followup($id, 'contacted', 1, str_repeat('a', 2001)))['note']), 'oversized note rejected');
    $malformed = followup($id, 'contacted', 1);
    $malformed['note'] = ['bad'];
    $malformed['handled_by'] = ['1'];
    $errors = save_enquiry_followup($id, 1, $malformed);
    check(isset($errors['note'], $errors['handled_by']), 'array fields rejected safely');
    check(save_enquiry_followup($id, 1, followup($id, 'closed', 2, str_repeat('ব', 2000))) === [], 'maximum Unicode note and reassignment');
    check(admin_find_enquiry($id)['status'] === 'closed', 'close enquiry');
    check(save_enquiry_followup($id, 2, followup($id, 'new', null)) === [], 'reopen and unassign');
    check(admin_find_enquiry($id)['handled_by'] === null, 'unassignment persisted');
    $before = admin_find_enquiry($id);
    $historyCount = count(admin_enquiry_history($id));
    db()->exec("CREATE TRIGGER fail_test_note BEFORE INSERT ON enquiry_notes FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Test rollback'");
    try {
        save_enquiry_followup($id, 1, followup($id, 'closed', 1, 'Must roll back.'));
        throw new RuntimeException('Expected database error');
    } catch (PDOException $expected) {
        check(str_contains($expected->getMessage(), 'Test rollback'), 'simulated history write failure');
    }
    db()->exec('DROP TRIGGER fail_test_note');
    check(enquiry_revision(admin_find_enquiry($id)) === enquiry_revision($before)
        && count(admin_enquiry_history($id)) === $historyCount, 'failed history write rolls back status and ownership');
    check(save_enquiry_followup($id, 1, followup($id, 'contacted', 1, '<script>alert("private")</script>')) === [], 'plain-text note saved');
    $studentRows = enquiries_for_user(3);
    check(count($studentRows) === 1 && $studentRows[0]['status'] === 'contacted', 'student sees updated status');
    check(!isset($studentRows[0]['note'], $studentRows[0]['handled_by']), 'student query excludes private fields');
    check(enquiries_for_user(2) === [], 'enquiries restricted to their student');
    for ($n = 0; $n < 22; $n++) {
        create_enquiry(array_replace($data, ['full_name' => $n === 0 ? 'Literal 100%_! Student' : 'Other Student ' . $n]), null);
    }
    $first = admin_enquiry_list(admin_enquiry_filters([]));
    $second = admin_enquiry_list(admin_enquiry_filters(['page' => '2']));
    check($first['total'] === 23 && count($first['rows']) === 20 && count($second['rows']) === 3, 'server pagination');
    check(array_intersect(array_column($first['rows'], 'id'), array_column($second['rows'], 'id')) === [], 'stable pages do not overlap');
    check(admin_enquiry_list(admin_enquiry_filters(['page' => '999']))['page'] === 2, 'out-of-range page clamped');
    check(admin_enquiry_list(admin_enquiry_filters(['q' => '100%_!']))['total'] === 1, 'LIKE wildcard characters searched literally');
    check(admin_enquiry_list(admin_enquiry_filters(['q' => "' OR 1=1 --"]))['total'] === 0, 'search does not execute SQL input');
    check(admin_enquiry_list(admin_enquiry_filters(['status' => 'contacted', 'owner' => '1', 'department' => (string) $course['department_id']]))['total'] === 1, 'combined status, owner and department filters');
    check(admin_enquiry_list(admin_enquiry_filters(['owner' => 'unassigned']))['total'] === 22, 'unassigned filter');
    check(admin_enquiry_list(admin_enquiry_filters(['q' => $before['reference_no']]))['total'] === 1, 'reference search');
    db()->prepare('UPDATE departments SET is_active = 0 WHERE id = ?')->execute([$course['department_id']]);
    check(admin_enquiry_list(admin_enquiry_filters(['department' => (string) $course['department_id']]))['total'] === 23, 'inactive department history stays visible');
    check(create_enquiry($data, 3) === null, 'save rejects a department deactivated after validation');
    $studentRows = enquiries_for_user(3);
    check(count($studentRows) === 1 && !$studentRows[0]['course_visible'], 'student keeps history when its course becomes hidden');
    check(admin_enquiry_filters(['q' => [], 'page' => [], 'status' => []])['page'] === 1, 'malformed filters handled');
    check(isset(save_enquiry_followup(999999, 1, followup($id, 'new', null))['_form']), 'missing enquiry handled');

    if (in_array('--http', $argv, true)) {
        require __DIR__ . '/enquiry-management-http.php';
        require __DIR__ . '/student-profile-http.php';
        require __DIR__ . '/academics-http.php';
        require __DIR__ . '/shortlist-http.php';
        require __DIR__ . '/publishing-http.php';
    }
    echo "All $checks checks passed.\n";
} finally {
    if (is_resource($web)) {
        proc_terminate($web);
        proc_close($web);
    }
    if ($webLog && is_file($webLog)) {
        unlink($webLog);
    }
    if ($sessionDir && is_dir($sessionDir)) {
        foreach (glob($sessionDir . '/*') as $file) {
            unlink($file);
        }
        rmdir($sessionDir);
    }
    // The name is generated above, never accepted from the environment or input.
    $server->exec("DROP DATABASE IF EXISTS `$testName`");
}
