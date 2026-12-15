<?php
/** Included by enquiry-management.php --integration --http; same disposable DB. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || !isset($testName, $checks)) {
    exit;
}
$listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$listener) {
    throw new RuntimeException($error);
}
$address = stream_socket_get_name($listener, false);
fclose($listener);
$sessionDir = sys_get_temp_dir() . '/' . $testName . '_sessions';
mkdir($sessionDir, 0700);
$webLog = tempnam(sys_get_temp_dir(), 'enquiry-http-');
$web = proc_open([PHP_BINARY, '-d', 'session.save_path=' . $sessionDir, '-S', $address,
    '-t', realpath(__DIR__ . '/../public')],
    [0 => ['pipe', 'r'], 1 => ['file', $webLog, 'a'], 2 => ['file', $webLog, 'a']], $pipes);
if (!is_resource($web)) {
    throw new RuntimeException('Could not start test web server.');
}
fclose($pipes[0]);
for ($attempt = 0; $attempt < 50; $attempt++) {
    $socket = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
    if ($socket) {
        fclose($socket);
        break;
    }
    usleep(100000);
}

function request_page(string $path, array &$cookies, ?array $post = null): array
{
    global $address;
    $headers = ['Cookie: ' . implode('; ', $cookies)];
    if ($post !== null) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    $context = stream_context_create(['http' => ['method' => $post === null ? 'GET' : 'POST',
        'header' => implode("\r\n", $headers), 'content' => $post === null ? '' : http_build_query($post),
        'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10]]);
    $body = file_get_contents('http://' . $address . $path, false, $context);
    $status = (int) explode(' ', $http_response_header[0])[1];
    foreach ($http_response_header as $header) {
        if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $header, $match)) {
            $cookies[$match[1]] = $match[1] . '=' . $match[2];
        }
    }
    return ['status' => $status, 'body' => (string) $body, 'headers' => $http_response_header];
}

function hidden_value(string $body, string $name): string
{
    if (!preg_match('/name="' . preg_quote($name, '/') . '" value="([^"]*)"/', $body, $match)) {
        throw new RuntimeException('Missing hidden field: ' . $name);
    }
    return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
}

$guest = [];
check(request_page('/admin/enquiries.php', $guest)['status'] === 303, 'guest inbox redirects to login');
check(request_page('/admin/enquiry.php?id=' . $id, $guest)['status'] === 303, 'guest detail redirects to login');
foreach (['student' => 'student@example.test', 'staff' => 'first@example.test'] as $role => $email) {
    $cookies = [];
    $login = request_page('/login.php', $cookies);
    $response = request_page('/login.php', $cookies, ['_csrf' => hidden_value($login['body'], '_csrf'),
        'email' => $email, 'password' => $password]);
    check($response['status'] === 303, $role . ' signs in through real form');
    if ($role === 'student') {
        check(request_page('/admin/enquiries.php', $cookies)['status'] === 403, 'student inbox access denied');
        check(request_page('/admin/enquiry.php?id=' . $id, $cookies)['status'] === 403, 'student detail access denied');
        check(request_page('/admin/enquiry.php?id=' . $id, $cookies, followup($id, 'closed', 1))['status'] === 403, 'student POST denied');
        $account = request_page('/account/', $cookies);
        check($account['status'] === 200 && str_contains($account['body'], 'Contacted')
            && !str_contains($account['body'], 'alert(&quot;private&quot;)'), 'student page shows status without private notes');
        continue;
    }
    $inbox = request_page('/admin/enquiries.php', $cookies);
    check($inbox['status'] === 200 && str_contains($inbox['body'], '23 enquiries found'), 'admin inbox renders');
    check(request_page('/admin/enquiry.php?id=999999', $cookies)['status'] === 404, 'missing detail is 404');
    check(request_page('/admin/enquiry.php?id[]=1', $cookies)['status'] === 404, 'malformed ID is 404');
    check(request_page('/admin/enquiries.php?q[]=bad&page[]=1', $cookies)['status'] === 200, 'malformed filter request renders safely');
    $detail = request_page('/admin/enquiry.php?id=' . $id, $cookies);
    check($detail['status'] === 200 && str_contains($detail['body'], '&lt;script&gt;alert(&quot;private&quot;)')
        && !str_contains($detail['body'], '<script>alert('), 'notes and enquiry messages escaped');
    check(in_array('Cache-Control: no-store', $detail['headers'], true), 'private detail is not cached');
    $input = followup($id, 'closed', 1, 'HTTP follow-up');
    check(request_page('/admin/enquiry.php?id=' . $id, $cookies, $input)['status'] === 419, 'missing CSRF token rejected');
    $input['_csrf'] = hidden_value($detail['body'], '_csrf');
    $invalid = array_replace($input, ['handled_by' => '', 'note' => 'Preserve my draft.']);
    $response = request_page('/admin/enquiry.php?id=' . $id, $cookies, $invalid);
    check(str_contains($response['body'], 'Preserve my draft.') && str_contains($response['body'], 'aria-invalid="true"'), 'validation retains draft with accessible field error');
    check(request_page('/admin/enquiry.php?id=' . $id, $cookies, $input)['status'] === 303, 'successful save redirects');
    check(admin_find_enquiry($id)['status'] === 'closed', 'HTTP save updates database');
    check(request_page('/admin/enquiry.php?id=' . $id, $cookies, $input)['status'] === 409, 'repeated HTTP save conflicts');
    $response = request_page('/admin/enquiry.php?id=' . $id, $cookies, $invalid);
    check($response['status'] === 409 && str_contains($response['body'], 'Preserve my draft.')
        && str_contains($response['body'], ENQUIRY_CONFLICT_MESSAGE), 'stale invalid form reports conflict and retains draft');
    $response = request_page('/admin/enquiry.php?id=' . $id, $cookies);
    check(str_contains($response['body'], 'Follow-up saved.'), 'success confirmation rendered');
}
