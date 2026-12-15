<?php
/** Department visibility and faculty editing through the real HTTP routes. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !isset($address, $testName)) {
    exit;
}

$departmentRow = db()->query("SELECT id, name, slug, contact_email FROM departments WHERE slug = 'computer-science'")->fetch();
db()->prepare('UPDATE departments SET is_active = 1 WHERE id = ?')->execute([$departmentRow['id']]);
$departmentPath = '/department.php?slug=computer-science';
$facultyPath = '/faculty.php?department=computer-science';
$publicCookies = [];
$directory = request_page('/departments.php', $publicCookies);
$overview = request_page($departmentPath, $publicCookies);
check(str_contains($directory['body'], 'href="' . $departmentPath . '"')
    && str_contains($overview['body'], $departmentRow['contact_email'])
    && str_contains($overview['body'], 'Dr. Amina Rahman')
    && str_contains($overview['body'], '/course.php?slug='), 'department connects its courses, contact details and faculty');
check(request_page('/department.php?slug[]=computer-science', $publicCookies)['status'] === 404,
    'malformed department route returns 404');
$directory = request_page($facultyPath, $publicCookies);
check(str_contains($directory['body'], 'Dr. Amina Rahman') && !str_contains($directory['body'], 'Nadia Sen'),
    'faculty directory filters by department');

$facultyEditor = '/admin/catalog-edit.php?section=faculty';
check(request_page($facultyEditor, $studentCookies)['status'] === 403, 'faculty editing requires staff');
$form = request_page($facultyEditor, $staffCookies);
$fields = [
    '_csrf' => hidden_value($form['body'], '_csrf'),
    'full_name' => 'Alex Faculty', 'department_id' => (string) $departmentRow['id'],
    'designation' => 'Lecturer', 'specialization' => 'Software design', 'qualifications' => 'MSc',
    'bio' => 'Teaches design & testing.', 'email' => 'alex@example.test', 'photo_path' => '',
    'is_active' => '1', 'display_order' => '0',
];
$invalid = request_page($facultyEditor, $staffCookies, array_replace($fields, ['department_id' => '999999']));
check(str_contains($invalid['body'], 'Choose an available option.'), 'faculty save validates its department');
check(request_page($facultyEditor, $staffCookies, $fields)['status'] === 303, 'staff adds a faculty profile');
$directory = request_page($facultyPath, $publicCookies);
check(str_contains($directory['body'], 'Alex Faculty') && str_contains($directory['body'], 'Teaches design &amp; testing.'),
    'public directory shows an escaped profile after save');

$memberId = (int) db()->query("SELECT id FROM faculty WHERE full_name = 'Alex Faculty'")->fetchColumn();
$editPath = $facultyEditor . '&id=' . $memberId;
$form = request_page($editPath, $staffCookies);
$fields['revision'] = hidden_value($form['body'], 'revision');
check(request_page($editPath, $staffCookies, array_replace($fields, ['is_active' => '0']))['status'] === 303,
    'staff deactivates a faculty profile');
check(!str_contains(request_page($facultyPath, $publicCookies)['body'], 'Alex Faculty'),
    'inactive faculty remains out of the directory');

db()->prepare('UPDATE departments SET is_active = 0 WHERE id = ?')->execute([$departmentRow['id']]);
check(request_page($departmentPath, $publicCookies)['status'] === 404
    && request_page($facultyPath, $publicCookies)['status'] === 404
    && !str_contains(request_page('/faculty.php', $publicCookies)['body'], 'Dr. Amina Rahman'), 'inactive department hides its page and faculty');
$hiddenFaculty = request_page('/admin/catalog.php?section=faculty&visibility=hidden', $staffCookies);
check(str_contains($hiddenFaculty['body'], 'Dr. Amina Rahman') && str_contains($hiddenFaculty['body'], '>Hidden by department<'),
    'staff can find faculty hidden by its department');
db()->prepare('UPDATE departments SET is_active = 1 WHERE id = ?')->execute([$departmentRow['id']]);
