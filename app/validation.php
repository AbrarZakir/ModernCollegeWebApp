<?php
/**
 * Field rules shared by the registration and enquiry forms.
 * Each returns [] when valid or [field => message] when not. The limits
 * match the CHECK constraints in database/schema.sql, and the browser runs
 * the same checks first (public/assets/js/forms.js).
 */

declare(strict_types=1);

function validate_name(string $value, string $field): array
{
    $length = mb_strlen($value);
    if ($length === 0) {
        return [$field => 'Enter your full name.'];
    }
    if ($length < 2 || $length > 100) {
        return [$field => 'Use between 2 and 100 characters.'];
    }
    return [];
}

function validate_email(string $value, string $field): array
{
    if ($value === '') {
        return [$field => 'Enter your email address.'];
    }
    if (strlen($value) > 254 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
        return [$field => 'Enter a valid email address, like name@example.com.'];
    }
    return [];
}

/** Allows spaces, dashes, brackets, dots and a leading +; needs 7-15 digits. */
function validate_phone(string $value, string $field): array
{
    if ($value === '') {
        return [$field => 'Enter your phone number.'];
    }
    $digits = preg_replace('/\D/', '', $value);
    if (!preg_match('/^\+?[0-9\s().-]+$/', $value) || strlen($digits) < 7 || strlen($digits) > 15
        || mb_strlen($value) > 30) {
        return [$field => 'Enter a valid phone number with 7 to 15 digits.'];
    }
    return [];
}

function validate_length(string $value, string $field, int $min, int $max, string $emptyMessage): array
{
    $length = mb_strlen($value);
    if ($length === 0 && $min > 0) {
        return [$field => $emptyMessage];
    }
    if ($length < $min) {
        return [$field => "Use at least $min characters."];
    }
    if ($length > $max) {
        return [$field => "Use $max characters or fewer (currently $length)."];
    }
    return [];
}
