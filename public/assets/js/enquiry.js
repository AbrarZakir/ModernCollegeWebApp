/**
 * Admission enquiry form: linked Department -> Course drop-downs.
 *
 * Without JavaScript the course list shows every course, grouped by
 * department. With it:
 *   - the course list is disabled until a department is chosen
 *   - it then lists only that department's courses
 *   - changing the department clears a course that no longer fits
 *   - a course preselected by the server (?course=slug) is kept
 */
(function () {
    'use strict';

    var department = document.getElementById('department_id');
    var course = document.getElementById('course_id');
    var hint = document.querySelector('[data-course-hint]');
    if (!department || !course) return;

    // Read every course from the server-rendered <optgroup> elements once.
    var coursesByDepartment = {};
    course.querySelectorAll('optgroup').forEach(function (group) {
        coursesByDepartment[group.getAttribute('data-department')] =
            Array.prototype.map.call(group.querySelectorAll('option'), function (option) {
                return { value: option.value, label: option.textContent };
            });
    });

    function renderCourses(keepValue) {
        var list = coursesByDepartment[department.value] || [];
        course.innerHTML = '';
        course.appendChild(new Option(department.value ? 'Select a course' : 'Select department first', ''));
        list.forEach(function (item) {
            course.appendChild(new Option(item.label, item.value, false, item.value === keepValue));
        });
        course.disabled = !department.value;
        if (hint) hint.hidden = !!department.value;
    }

    renderCourses(course.value);

    department.addEventListener('change', function () {
        renderCourses(course.value); // keeps the course only if it belongs to the new department
        if (department.value && !course.value) {
            course.removeAttribute('aria-invalid');
            var error = document.getElementById('course_id-error');
            if (error) error.textContent = '';
        }
    });
})();
