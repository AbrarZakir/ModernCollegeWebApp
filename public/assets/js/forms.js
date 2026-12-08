/**
 * Client-side form validation for every <form data-validate>.
 *
 * Rules come from the HTML itself (required, minlength, maxlength,
 * type="email") plus:
 *   data-phone        7-15 digits; spaces, dashes, brackets and a leading + allowed
 *   data-match="id"   must equal another field (confirm password)
 *   data-counter      shows a live character count for textareas
 * The server repeats every check (app/validation.php), so these rules only
 * give faster, friendlier feedback.
 *
 * On submit with errors: each message appears under its field, the field
 * is marked aria-invalid, and focus moves to the first problem. On a valid
 * submit the button shows its data-loading-text and is disabled, so a
 * double click cannot send the form twice.
 */
(function () {
    'use strict';

    var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var PHONE_CHARS = /^\+?[0-9\s().-]+$/;

    function labelText(field) {
        var label = document.querySelector('label[for="' + field.id + '"]');
        return label ? label.textContent.replace('*', '').replace('(optional)', '').trim().toLowerCase() : 'this field';
    }

    /** Returns an error message, or '' when the field is valid. */
    function validate(field) {
        var value = field.type === 'password' ? field.value : field.value.trim();
        var length = value.length;

        if (field.required && length === 0) {
            if (field.tagName === 'SELECT') return 'Choose a ' + labelText(field).replace('preferred ', '') + '.';
            if (field.type === 'email') return 'Enter your email address.';
            if (field.type === 'password') return 'Enter a password.';
            if (field.type === 'tel') return 'Enter your phone number.';
            if (field.id === 'full_name') return 'Enter your full name.';
            return 'Enter your ' + labelText(field) + '.';
        }
        if (length === 0) return '';

        if (field.type === 'email' && !EMAIL.test(value)) {
            return 'Enter a valid email address, like name@example.com.';
        }
        if (field.hasAttribute('data-phone')) {
            var digits = value.replace(/\D/g, '').length;
            if (!PHONE_CHARS.test(value) || digits < 7 || digits > 15) {
                return 'Enter a valid phone number with 7 to 15 digits.';
            }
        }
        var min = parseInt(field.getAttribute('minlength'), 10);
        if (min && length < min) return 'Use at least ' + min + ' characters.';
        var max = parseInt(field.getAttribute('maxlength'), 10);
        if (max && length > max) return 'Use ' + max + ' characters or fewer.';

        var matchId = field.getAttribute('data-match');
        if (matchId) {
            var other = document.getElementById(matchId);
            if (other && other.value !== field.value) return 'The passwords do not match.';
        }
        return '';
    }

    function showError(field, message) {
        var box = field.form.querySelector('[data-error-for="' + field.name + '"]');
        if (box) box.textContent = message;
        if (message) {
            field.setAttribute('aria-invalid', 'true');
        } else {
            field.removeAttribute('aria-invalid');
        }
    }

    function checkField(field) {
        var message = validate(field);
        showError(field, message);
        return message === '';
    }

    function fieldsOf(form) {
        return Array.prototype.filter.call(form.elements, function (el) {
            return /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName)
                && el.type !== 'hidden' && el.type !== 'checkbox' && el.name !== 'website';
        });
    }

    function setupCounter(field) {
        var max = parseInt(field.getAttribute('maxlength'), 10);
        if (!max) return;
        var counter = document.createElement('p');
        counter.className = 'char-count';
        counter.setAttribute('aria-hidden', 'true'); // the limit is also announced by the error message
        field.insertAdjacentElement('afterend', counter);
        function update() { counter.textContent = field.value.length + ' / ' + max; }
        field.addEventListener('input', update);
        update();
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var alertBox = form.querySelector('[data-form-alert]') || form.parentElement.querySelector('[data-form-alert]');
        var submit = form.querySelector('[type="submit"]');

        fieldsOf(form).forEach(function (field) {
            // Validate once the visitor leaves a field; after that, re-check as they type.
            field.addEventListener('blur', function () {
                if (field.value !== '' || field.hasAttribute('aria-invalid')) checkField(field);
            });
            field.addEventListener('input', function () {
                if (field.hasAttribute('aria-invalid')) checkField(field);
            });
            field.addEventListener('change', function () {
                if (field.tagName === 'SELECT') checkField(field);
            });
            if (field.hasAttribute('data-counter')) setupCounter(field);
        });

        form.addEventListener('submit', function (event) {
            var invalid = fieldsOf(form).filter(function (field) {
                return !field.disabled && !checkField(field);
            });
            if (invalid.length) {
                event.preventDefault();
                if (alertBox) {
                    alertBox.textContent = invalid.length === 1
                        ? 'Please correct the highlighted field.'
                        : 'Please correct the ' + invalid.length + ' highlighted fields.';
                    alertBox.hidden = false;
                }
                invalid[0].focus();
                return;
            }
            // Valid: show a sending state and block a second click.
            if (submit && submit.getAttribute('data-loading-text')) {
                submit.textContent = submit.getAttribute('data-loading-text');
            }
            if (submit) {
                submit.setAttribute('aria-busy', 'true');
                setTimeout(function () { submit.disabled = true; }, 0); // after the browser collects the form data
            }
        });

        // Coming back with the Back button: re-enable the button.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted && submit) {
                submit.disabled = false;
                submit.removeAttribute('aria-busy');
            }
        });

        // Focus the first field the server marked as invalid.
        var serverInvalid = form.querySelector('[aria-invalid="true"]');
        if (serverInvalid) serverInvalid.focus();
    });

    /* "Show password" checkboxes: data-show-password="id1 id2" */
    document.querySelectorAll('[data-show-password]').forEach(function (box) {
        box.addEventListener('change', function () {
            box.getAttribute('data-show-password').split(' ').forEach(function (id) {
                var input = document.getElementById(id);
                if (input) input.type = box.checked ? 'text' : 'password';
            });
        });
    });
})();
