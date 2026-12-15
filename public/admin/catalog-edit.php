<?php
/** Create and edit staff-managed records using the same form layout. */
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
$admin = require_admin();
require __DIR__ . '/../../app/admin-catalog.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    abort(405);
}
$section = catalog_input($_GET, 'section');
if (!isset(CATALOG_SECTIONS[$section])) {
    abort(404);
}
$id = null;
$entry = null;
if (array_key_exists('id', $_GET)) {
    $id = filter_var(catalog_input($_GET, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $entry = $id ? catalog_row($section, $id) : null;
    if ($entry === null) {
        abort(404);
    }
}

$recordLabel = CATALOG_SECTIONS[$section];
$groups = catalog_fields($section, $entry);
$errors = [];
if (is_post()) {
    verify_csrf();
    try {
        [, $errors] = save_catalog_record($section, $entry, (int) $admin['id'], $groups, $_POST);
        if (!$errors) {
            flash('catalog_saved_' . $section, $recordLabel . ($entry === null ? ' added.' : ' updated.'));
            redirect(catalog_admin_url($section));
        }
    } catch (PDOException $error) {
        error_log((string) $error);
        http_response_code(503);
        $errors['_form'] = 'The save failed. Your draft is below so you can try again.';
    }
    if ($id !== null) {
        $entry = catalog_row($section, $id);
        if ($entry === null) {
            abort(404);
        }
        if (!hash_equals(catalog_revision($entry), catalog_input($_POST, 'revision'))) {
            $errors['_conflict'] = CATALOG_CONFLICT;
            $groups = catalog_fields($section, $entry);
            http_response_code(409);
        }
    }
}
$values = catalog_edit_values($groups, $_POST, $entry, is_post());
$listPath = catalog_admin_url($section);
$title = ($entry === null ? 'Add ' : 'Edit ') . strtolower($recordLabel);
$adminActive = $section;
$scripts = ['forms.js'];
$departmentOptions = $groups['Course essentials']['department_id']['options']
    ?? $groups['Faculty details']['department_id']['options'] ?? null;
require VIEW_DIR . '/admin-header.php';
?>
<p><a href="<?= e(url($listPath)) ?>">← All <?= e($section) ?></a></p>
<h1><?= e($title) ?></h1>
<?php if ($entry): ?><p class="lead"><?= e($entry['name'] ?? $entry['full_name'] ?? $entry['title']) ?></p><?php endif; ?>

<?php if ($departmentOptions === []): ?>
    <p class="notice">Create a department before adding a <?= e(strtolower($recordLabel)) ?>. <a href="<?= e(url(catalog_admin_url('departments', edit: true))) ?>">Add department</a></p>
<?php else: ?>
    <form method="post" action="<?= e(url(catalog_admin_url($section, $id, edit: true))) ?>" class="admin-editor" data-validate novalidate>
        <?= csrf_field() ?>
        <?php if ($entry): ?><input type="hidden" name="revision" value="<?= e(catalog_revision($entry)) ?>"><?php endif; ?>
        <div class="form-alert" role="alert" data-form-alert<?= $errors ? '' : ' hidden' ?>>
            <?= e($errors['_conflict'] ?? $errors['_form'] ?? ($errors ? 'Please correct the highlighted fields.' : '')) ?>
        </div>
        <?php foreach ($groups as $heading => $fields): ?>
            <fieldset class="card admin-editor-group">
                <legend><?= e($heading) ?></legend>
                <div class="form-grid">
                    <?php foreach ($fields as $key => $field): ?>
                        <?php
                        $value = $values[$key];
                        $current = $entry === null ? '' : (string) ($entry[$key] ?? '');
                        $changed = isset($errors['_conflict']) && $current !== $value;
                        require VIEW_DIR . '/catalog-editor-field.php';
                        ?>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endforeach; ?>
        <div class="button-row">
            <button type="submit" class="btn btn-primary" data-loading-text="Saving…">Save <?= e(strtolower($recordLabel)) ?></button>
            <a class="btn btn-secondary" href="<?= e(url($listPath)) ?>">Cancel</a>
        </div>
    </form>
<?php endif; ?>
<?php require VIEW_DIR . '/admin-footer.php'; ?>
