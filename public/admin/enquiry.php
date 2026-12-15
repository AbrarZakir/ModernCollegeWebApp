<?php
/** Private enquiry details and follow-up history (wireframe 19). */
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
$admin = require_admin();
require __DIR__ . '/../../app/admin-enquiries.php';
header('Cache-Control: no-store');

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    abort(405);
}
$id = filter_var(enquiry_input($_GET, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$enquiry = $id ? admin_find_enquiry($id) : null;
if (!$enquiry) {
    abort(404, 'This enquiry does not exist.');
}
$errors = [];
$revision = enquiry_revision($enquiry);
$successKey = 'enquiry_saved_' . $id;
$old = ['status' => $enquiry['status'], 'handled_by' => (string) ($enquiry['handled_by'] ?? ''), 'note' => ''];
if (is_post()) {
    verify_csrf();
    foreach (array_keys($old) as $key) {
        $old[$key] = enquiry_input($_POST, $key);
    }
    try {
        $errors = save_enquiry_followup($id, (int) $admin['id'], $_POST);
        if (!$errors) {
            flash($successKey, 'Follow-up saved.');
            redirect('admin/enquiry.php?id=' . $id);
        }
    } catch (PDOException $error) {
        error_log((string) $error);
        http_response_code(503);
        $errors['_form'] = 'The follow-up could not be saved. Your entries are kept below. Please try again.';
    }
    // Show current details alongside preserved input after errors or conflicts.
    $enquiry = admin_find_enquiry($id);
    if (!$enquiry) {
        abort(404, 'This enquiry no longer exists.');
    }
    $revision = enquiry_revision($enquiry);
    $submittedRevision = enquiry_input($_POST, 'revision');
    // Validation can fail before the service checks the revision. Tell the
    // admin about a stale draft before offering a fresh revision in that case.
    if (isset($errors['_conflict'])
        || (preg_match('/^[a-f0-9]{64}$/', $submittedRevision) && !hash_equals($revision, $submittedRevision))) {
        $errors['_conflict'] = ENQUIRY_CONFLICT_MESSAGE;
        http_response_code(409);
    }
}
$history = admin_enquiry_history($id);
$staff = enquiry_staff();
$success = is_post() ? null : take_flash($successKey);
$title = 'Enquiry ' . $enquiry['reference_no'];
$adminActive = 'enquiries';
$scripts = ['forms.js'];
require VIEW_DIR . '/admin-header.php';
?>
<p><a href="<?= e(url('admin/enquiries.php')) ?>">← All enquiries</a></p>
<h1><?= e($enquiry['reference_no']) ?></h1>
<p class="lead">Received <?= e(format_date($enquiry['created_at'], 'j M Y, H:i')) ?> · <?= $enquiry['user_id'] ? 'Student account' : 'Guest enquiry' ?></p>
<?php if ($success): ?><p class="notice notice-success" role="status"><?= e($success) ?></p><?php endif; ?>

<div class="admin-enquiry-layout">
    <section class="card profile-card" aria-labelledby="details-title">
        <h2 id="details-title">Enquiry details</h2>
        <dl>
            <div><dt>Name</dt><dd><?= e($enquiry['full_name']) ?></dd></div>
            <div><dt>Email</dt><dd><a href="mailto:<?= e($enquiry['email']) ?>"><?= e($enquiry['email']) ?></a></dd></div>
            <div><dt>Phone</dt><dd><?= e($enquiry['phone']) ?></dd></div>
            <div><dt>Department</dt><dd><?= e($enquiry['department_name']) ?></dd></div>
            <div><dt>Course</dt><dd><?= e($enquiry['course_name']) ?></dd></div>
            <div><dt>Previous education</dt><dd class="pre-line"><?= e($enquiry['previous_education']) ?></dd></div>
            <div><dt>Message</dt><dd class="pre-line"><?= e($enquiry['message'] ?? 'No message provided.') ?></dd></div>
            <div><dt>Current status</dt><dd><span class="status status-<?= e($enquiry['status']) ?>"><?= e(ADMIN_ENQUIRY_STATUSES[$enquiry['status']]) ?></span></dd></div>
            <div><dt>Currently assigned to</dt><dd><?= e($enquiry['handler_name'] ?? 'Unassigned') ?></dd></div>
        </dl>
    </section>
    <section class="card profile-card" aria-labelledby="followup-title">
        <h2 id="followup-title">Update follow-up</h2>
        <form method="post" action="<?= e(url('admin/enquiry.php?id=' . $id)) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="revision" value="<?= e($revision) ?>">
            <div class="form-alert" role="alert" data-form-alert<?= $errors ? '' : ' hidden' ?>><?= e($errors['_conflict'] ?? $errors['_form'] ?? ($errors ? 'Please correct the highlighted fields.' : '')) ?></div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" required<?= field_aria($errors, 'status', true) ?>>
                    <?php if (!isset(ADMIN_ENQUIRY_STATUSES[$old['status']])): ?><option value="" selected>Choose a status</option><?php endif; ?>
                    <?php foreach (ADMIN_ENQUIRY_STATUSES as $value => $label): ?><option value="<?= e($value) ?>"<?= $old['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
                <p class="field-hint" id="status-hint">Students see New as “Received”. You can reopen a closed enquiry.</p>
                <?= field_error($errors, 'status') ?>
            </div>
            <div class="field">
                <label for="handled_by">Assigned to</label>
                <select id="handled_by" name="handled_by"<?= field_aria($errors, 'handled_by', true) ?>>
                    <option value="">Unassigned</option>
                    <?php if ($old['handled_by'] !== '' && !in_array($old['handled_by'], array_map('strval', array_column($staff, 'id')), true)): ?>
                        <option value="<?= e($old['handled_by']) ?>" selected>Unavailable administrator — select another</option>
                    <?php endif; ?>
                    <?php foreach ($staff as $person): ?><option value="<?= (int) $person['id'] ?>"<?= $old['handled_by'] === (string) $person['id'] ? ' selected' : '' ?>><?= e($person['full_name']) ?><?= (int) $person['id'] === (int) $admin['id'] ? ' (you)' : '' ?></option><?php endforeach; ?>
                </select>
                <p class="field-hint" id="handled_by-hint">Contacted and closed enquiries need an active administrator.</p>
                <?= field_error($errors, 'handled_by') ?>
            </div>
            <div class="field">
                <label for="note">Private note <span class="optional">(optional)</span></label>
                <textarea id="note" name="note" rows="6" maxlength="2000" data-counter<?= field_aria($errors, 'note', true) ?>><?= e($old['note']) ?></textarea>
                <p class="field-hint" id="note-hint">Up to 2,000 characters. Notes are never shown to students.</p>
                <?= field_error($errors, 'note') ?>
            </div>
            <button type="submit" class="btn btn-primary" data-loading-text="Saving…">Save follow-up</button>
        </form>
    </section>
    <section class="enquiry-history" aria-labelledby="history-title">
        <h2 id="history-title">Private follow-up history</h2>
        <?php if (!$history): ?>
            <p>No follow-up recorded yet.</p>
        <?php else: ?>
            <ol class="history-list">
                <?php foreach ($history as $entry): ?>
                    <li class="card">
                        <p><strong><?= e($entry['author_name']) ?></strong> <span class="small muted"><?= e(format_date($entry['created_at'], 'j M Y, H:i:s')) ?></span></p>
                        <?php if ($entry['new_status'] !== null): ?>
                            <p>Status: <?= e(ADMIN_ENQUIRY_STATUSES[$entry['old_status']]) ?> → <?= e(ADMIN_ENQUIRY_STATUSES[$entry['new_status']]) ?></p>
                        <?php endif; ?>
                        <?php if ($entry['note'] !== null): ?><p class="pre-line"><?= e($entry['note']) ?></p><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>
<?php require VIEW_DIR . '/admin-footer.php'; ?>
