<?php
/** Exercise student shortlists, public comparison, and legacy schema rollout. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !isset($address, $testName)) {
    exit;
}

// This database is disposable. Re-create only the new table via the actual upgrade file.
$definition = db()->query('SHOW CREATE TABLE saved_courses')->fetch()['Create Table'];
db()->exec('DROP TABLE saved_courses');
$courseChoices = db()->query(
    'SELECT c.id, c.slug, c.name, d.id AS department_id FROM courses c JOIN departments d ON d.id = c.department_id
      WHERE c.is_active = 1 AND d.is_active = 1 ORDER BY c.id LIMIT 4'
)->fetchAll();
[$firstCourse, $secondCourse, $thirdCourse, $fourthCourse] = $courseChoices;
$coursePath = '/course.php?slug=' . $firstCourse['slug'];
$shortlistPath = '/account/saved.php';
check(request_page($coursePath, $studentCookies)['status'] === 200, 'course still works before shortlist migration');
check(request_page($shortlistPath, $studentCookies)['status'] === 503, 'missing shortlist migration has a friendly unavailable state');
$migration = file_get_contents(__DIR__ . '/../database/migrations/001-saved-courses.sql');
db()->exec($migration);
db()->exec($migration);
check(db()->query('SHOW CREATE TABLE saved_courses')->fetch()['Create Table'] === $definition, 'repeatable migration matches the fresh-install table');

$empty = request_page($shortlistPath, $studentCookies);
check(str_contains($empty['body'], 'Your shortlist is empty'), 'student shortlist starts empty');
$publicViewer = [];
check(request_page($shortlistPath, $publicViewer)['status'] === 303, 'guest shortlist requires sign-in');
$form = request_page($coursePath, $studentCookies);
$csrf = hidden_value($form['body'], '_csrf');
$input = ['course_id' => (string) $firstCourse['id'], 'course_slug' => $firstCourse['slug'], 'action' => 'save', '_csrf' => $csrf];
check(request_page($shortlistPath, $studentCookies, array_diff_key($input, ['_csrf' => true]))['status'] === 419,
    'shortlist changes require CSRF');
check(request_page($shortlistPath, $studentCookies, $input)['status'] === 303
    && request_page($shortlistPath, $studentCookies, $input)['status'] === 303
    && (int) db()->query('SELECT COUNT(*) FROM saved_courses WHERE user_id = 3')->fetchColumn() === 1, 'saving a course twice makes one bookmark');
check(str_contains(request_page($coursePath, $studentCookies)['body'], 'Remove from saved courses'),
    'course detail reflects current bookmark');

$otherEmail = 'shortlist-other@example.test';
db()->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES ('Other Student', ?, ?, 'user')")
    ->execute([$otherEmail, password_hash($password, PASSWORD_DEFAULT)]);
$otherCookies = [];
$form = request_page('/login.php', $otherCookies);
request_page('/login.php', $otherCookies, ['_csrf' => hidden_value($form['body'], '_csrf'), 'email' => $otherEmail, 'password' => $password]);
$otherForm = request_page($coursePath, $otherCookies);
request_page($shortlistPath, $otherCookies, array_replace($input, ['_csrf' => hidden_value($otherForm['body'], '_csrf'), 'action' => 'remove']));
check(str_contains(request_page($shortlistPath, $otherCookies)['body'], 'Your shortlist is empty')
    && str_contains(request_page($shortlistPath, $studentCookies)['body'], $firstCourse['name']), 'shortlists are scoped to the signed-in student');

$compare = '/compare.php?' . http_build_query(['course' => [$firstCourse['slug'], $secondCourse['slug'], $thirdCourse['slug']]]);
$result = request_page($compare, $publicViewer);
check($result['status'] === 200 && str_contains($result['body'], 'Selected course comparison')
    && str_contains($result['body'], 'Published tuition') && str_contains($result['body'], 'Eligibility'),
    'guest comparison works for three selected courses');
$duplicate = '/compare.php?' . http_build_query(['course' => [$firstCourse['slug'], $firstCourse['slug']]]);
$result = request_page($duplicate, $publicViewer);
check(str_contains($result['body'], 'Choose different courses') && !str_contains($result['body'], 'Selected course comparison'),
    'one course cannot be compared to itself');
$tooMany = '/compare.php?' . http_build_query(['course' => array_column($courseChoices, 'slug')]);
check(str_contains(request_page($tooMany, $publicViewer)['body'], 'Choose up to three courses'), 'comparison enforces the three-course limit');

db()->prepare('UPDATE courses SET is_active = 0 WHERE id = ?')->execute([$firstCourse['id']]);
check(str_contains(request_page($shortlistPath, $studentCookies)['body'], 'Currently unavailable')
    && str_contains(request_page($compare, $publicViewer)['body'], 'selected courses are currently unavailable'),
    'hidden courses stay removable and are excluded from comparison');
request_page($shortlistPath, $studentCookies, array_replace($input, ['action' => 'remove']));
request_page($shortlistPath, $studentCookies, $input);
check(str_contains(request_page($shortlistPath, $studentCookies)['body'], 'Your shortlist is empty')
    && (int) db()->query('SELECT COUNT(*) FROM saved_courses WHERE user_id = 3')->fetchColumn() === 0,
    'hidden courses can be removed and cannot be added again while unavailable');
db()->prepare('UPDATE courses SET is_active = 1 WHERE id = ?')->execute([$firstCourse['id']]);
