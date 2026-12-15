<?php
/** Form control used by the course and department editors. */
declare(strict_types=1);

$type = $field['type'] ?? 'text';
$required = !empty($field['required']);
$readonly = !empty($field['readonly']);
$hint = $field['hint'] ?? '';
$attrs = ' id="' . e($key) . '" name="' . e($key) . '"'
    . ($required && !$readonly ? ' required' : '')
    . field_aria($errors, $key, $hint !== '' || $changed);
$maxlength = isset($field['max']) && $type !== 'integer' ? ' maxlength="' . (int) $field['max'] . '"' : '';
?>
<div class="field<?= !empty($field['wide']) ? ' field-full' : '' ?>">
    <label for="<?= e($key) ?>"><?= e($field['label']) ?><?= $required && !$readonly ? ' <span aria-hidden="true">*</span>' : '' ?></label>
    <?php if ($type === 'select'): ?>
        <select<?= $attrs ?>>
            <?php if ($required && !array_key_exists($value, $field['options'])): ?>
                <option value="">Choose <?= e(strtolower($field['label'])) ?></option>
            <?php elseif (!$required && !array_key_exists('', $field['options'])): ?>
                <option value="">None</option>
            <?php endif; ?>
            <?php foreach ($field['options'] as $option => $optionLabel): ?>
                <option value="<?= e((string) $option) ?>"<?= $value === (string) $option ? ' selected' : '' ?>><?= e($optionLabel) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'textarea'): ?>
        <textarea<?= $attrs . $maxlength ?> rows="<?= (int) ($field['rows'] ?? 4) ?>"><?= e($value) ?></textarea>
    <?php elseif ($type === 'datetime'): ?>
        <input type="datetime-local"<?= $attrs ?> value="<?= e($value) ?>" step="1">
    <?php else: ?>
        <input type="<?= $type === 'email' ? 'email' : 'text' ?>"<?= $attrs . $maxlength ?> value="<?= e($value) ?>"
            <?= $type === 'integer' ? 'inputmode="numeric"' : ($type === 'fee' ? 'inputmode="decimal"' : '') ?>
            <?= $readonly ? 'readonly' : '' ?>>
    <?php endif; ?>
    <?php if ($hint !== '' || $changed): ?>
        <p class="field-hint pre-line" id="<?= e($key) ?>-hint"><?= e($hint) ?><?php if ($changed): ?>
            <strong>Current saved value:</strong> <?= e(($field['options'][$current] ?? $current) ?: ($current === '0' ? '0' : 'Empty')) ?>
        <?php endif; ?></p>
    <?php endif; ?>
    <?= field_error($errors, $key) ?>
</div>
