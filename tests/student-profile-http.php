<?php
/** Exercises profile edits and their relationship to enquiries in the disposable HTTP suite. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || !isset($address, $testName)) {
    exit;
}

$path = '/account/profile.php';
$guestCookies = [];
$guestResponse = request_page($path, $guestCookies);
check($guestResponse['status'] === 303 && in_array('Location: /login.php?next=%2Faccount%2Fprofile.php', $guestResponse['headers'], true),
    'guest profile redirects to sign-in with a return link');

$staffCookies = [];
$login = request_page('/login.php', $staffCookies);
request_page('/login.php', $staffCookies, [
    '_csrf' => hidden_value($login['body'], '_csrf'), 'email' => 'first@example.test', 'password' => $password,
]);
$staffResponse = request_page($path, $staffCookies, ['full_name' => 'Unexpected name', 'phone' => '']);
check($staffResponse['status'] === 303 && in_array('Location: /admin/', $staffResponse['headers'], true),
    'staff profile POST redirects to their dashboard');

$studentCookies = [];
$login = request_page('/login.php', $studentCookies);
request_page('/login.php', $studentCookies, [
    '_csrf' => hidden_value($login['body'], '_csrf'), 'email' => 'student@example.test', 'password' => $password,
]);
$account = request_page('/account/', $studentCookies);
check($account['status'] === 200 && str_contains($account['body'], 'href="/account/profile.php"'),
    'student can reach the editor from My account');

$form = request_page($path, $studentCookies);
check($form['status'] === 200 && str_contains($form['body'], 'value="Test Student"')
    && in_array('Cache-Control: no-store', $form['headers'], true), 'profile editor loads the signed-in student and disables caching');

$enquiryBefore = admin_find_enquiry($id);
$loginBefore = db()->query('SELECT email, password_hash, role, is_active FROM users WHERE id = 3')->fetch();
$input = [
    'full_name' => '  নুসরাত রহমান  ',
    'phone' => '  01700-000001  ',
    '_csrf' => hidden_value($form['body'], '_csrf'),
    'revision' => hidden_value($form['body'], 'revision'),
];
$missingCsrf = request_page($path, $studentCookies, array_diff_key($input, ['_csrf' => true]));
check($missingCsrf['status'] === 419, 'profile write requires CSRF token');

$invalid = request_page($path, $studentCookies, array_replace($input, ['phone' => '555']));
check($invalid['status'] === 200 && str_contains($invalid['body'], 'Enter a valid phone number')
    && str_contains($invalid['body'], 'value="নুসরাত রহমান"')
    && str_contains($invalid['body'], 'aria-describedby="phone-hint phone-error" aria-invalid="true"'),
    'invalid phone displays an accessible error and keeps the name draft');
$invalid = request_page($path, $studentCookies, array_replace($input, ['full_name' => ['invalid'], 'phone' => ['invalid']]));
check(str_contains($invalid['body'], 'Enter your full name as text.')
    && str_contains($invalid['body'], 'Enter a phone number or leave the field blank.'), 'array input is rejected for both fields');
check(db()->query('SELECT full_name FROM users WHERE id = 3')->fetchColumn() === 'Test Student',
    'invalid profile requests leave the account intact');

$save = request_page($path, $studentCookies, $input + ['id' => 2, 'email' => 'other@example.test']);
check($save['status'] === 303 && in_array('Location: /account/', $save['headers'], true),
    'a valid profile save redirects to My account');
$account = request_page('/account/', $studentCookies);
check(str_contains($account['body'], 'Profile updated.') && str_contains($account['body'], 'নুসরাত রহমান')
    && str_contains($account['body'], '01700-000001'), 'account displays the saved Unicode name and phone with its leading zero');
check(db()->query('SELECT email, password_hash, role, is_active FROM users WHERE id = 3')->fetch() === $loginBefore
    && db()->query('SELECT full_name FROM users WHERE id = 2')->fetchColumn() === 'Second Admin',
    'editing contact details preserves the account identity and other people’s profiles');

$enquiry = request_page('/enquiry.php', $studentCookies);
check($enquiry['status'] === 200 && str_contains($enquiry['body'], 'value="নুসরাত রহমান"')
    && str_contains($enquiry['body'], 'value="01700-000001"'), 'future enquiry form prefills saved profile details');
$available = db()->query('SELECT c.id, c.department_id FROM courses c JOIN departments d ON d.id = c.department_id
    WHERE c.is_active = 1 AND d.is_active = 1 LIMIT 1')->fetch();
$newEnquiry = request_page('/enquiry.php', $studentCookies, [
    '_csrf' => hidden_value($enquiry['body'], '_csrf'), 'full_name' => 'নুসরাত রহমান',
    'email' => $loginBefore['email'], 'phone' => '01700-000001', 'previous_education' => 'Higher secondary',
    'department_id' => (string) $available['department_id'], 'course_id' => (string) $available['id'],
]);
$latest = db()->query('SELECT full_name, phone FROM admission_enquiries WHERE user_id = 3 ORDER BY id DESC LIMIT 1')->fetch();
check($newEnquiry['status'] === 303 && $latest === ['full_name' => 'নুসরাত রহমান', 'phone' => '01700-000001'],
    'new enquiry saves the updated contact details');
$enquiryAfter = admin_find_enquiry($id);
check($enquiryAfter['full_name'] === $enquiryBefore['full_name'] && $enquiryAfter['phone'] === $enquiryBefore['phone']
    && $enquiryAfter['email'] === $enquiryBefore['email'], 'earlier enquiries preserve submitted contact details');

$stale = request_page($path, $studentCookies, array_replace($input, ['full_name' => 'Older draft', 'phone' => '']));
check($stale['status'] === 409 && str_contains($stale['body'], 'value="Older draft"')
    && str_contains($stale['body'], 'Saved name</dt><dd>নুসরাত রহমান'), 'stale edit preserves the draft and shows saved values');
check(db()->query('SELECT full_name FROM users WHERE id = 3')->fetchColumn() === 'নুসরাত রহমান',
    'a stale draft cannot overwrite saved contact details');
$input['revision'] = hidden_value($stale['body'], 'revision');
$clearPhone = request_page($path, $studentCookies, array_replace($input, ['phone' => '']));
check($clearPhone['status'] === 303 && db()->query('SELECT phone FROM users WHERE id = 3')->fetchColumn() === null,
    'clearing the optional phone stores NULL');
$enquiry = request_page('/enquiry.php', $studentCookies);
check(preg_match('/id="phone"[^>]+value=""/', $enquiry['body']) === 1, 'cleared phone is blank on a future enquiry');
