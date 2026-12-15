# Course and department management

The admin sidebar opens searchable lists for **Courses** and **Departments**. Search by name
or URL slug, filter by visibility and, for courses, filter by department. Lists show 20 records
per page and preserve filters as you page through results. A department's course count links
to its staff course list.

## Create and edit

1. Add a department with a name, URL slug and description. Contact email, office location and
   an existing project image are optional.
2. Add a course in the department. Set its level, qualification, duration, short description,
   overview and eligibility. Enter study areas and career pathways one per line.
3. For published tuition, fill in the amount, fee basis and three-letter currency code
   together. A zero fee is valid. Advertised intake describes the full intake size.
4. Choose visibility and, for courses, whether to include the record among featured programs.
   The home page displays up to three featured courses from active departments.
5. Save the record. Use **Edit** to change it later. URL slugs stay fixed after creation so
   saved links stay valid.

Image choices come from `public/assets/img/`. An older image value can be kept or replaced
with an available project image. All fields work with a regular form submission. Validation
errors preserve the draft. If a record changes during editing, the editor shows the current
values beside the differences so staff can review the draft before saving again.

## Department pages and faculty

Visitors can open the department directory from Courses, then view a department's
description, contact information, active courses and staff. The faculty directory can
filter by department. Staff maintain names, designations, qualifications, biographies
and optional public contact details from **Faculty** in the admin sidebar. Lower
display-order values appear first within a department.

Deactivating a department also hides its public page and faculty profiles. Reactivating it
restores individually active profiles. The sample seed includes four fictional faculty
profiles for fresh installations.

## Visibility and history

| Course | Department | Result |
| --- | --- | --- |
| Active | Active | Course appears in the catalog, detail page and enquiry form |
| Active | Inactive | Course appears in the admin list as **Hidden by department** |
| Inactive | Either | Course appears in the admin list as **Inactive** |

Reactivating a department restores visibility for its active courses. An existing enquiry
continues to show its reference, course name and status. The student account displays the
course name as plain text while the course page is unavailable. The enquiry save rechecks
that its course still belongs to the chosen department and that both are active.

Staff can change the department of a course that has no enquiries. A course with enquiries
stays in its original department to preserve the recorded course-and-department pair.
To offer it in another department, create a course there and deactivate the old record.

## Implementation

- `app/admin-catalog.php` defines the editor fields, validates them against schema rules, and
  handles search, filtering, pagination and writes. It uses the existing course level labels.
- `public/admin/catalog.php` and `public/admin/catalog-edit.php` require an admin session.
  Edits use POST, a CSRF token and a redirect on success.
- Each save verifies the administrator and records their ID. Edits compare a revision
  under a row lock. Duplicate names and slugs, and invalid changes to a course's department,
  return field errors. Existing installations can use the editors with the current schema.

## Verification

- Add a department, then add an active featured course. Verify the catalog, public detail
  and enquiry form show the same name, level and department.
- Set the department inactive. Verify the public detail returns 404, the course is absent
  from the catalog and enquiry choices, and the staff list finds it under **Hidden by
  department**. Reactivate the department and verify the course returns.
- Submit an enquiry for the course, then attempt to move the course to another department.
  Verify the edit is rejected and the enquiry still appears for staff and the student.
- Try a duplicate name, duplicate slug, partial fee and duration above 120 months.
  Verify each field error keeps the remaining draft.
- Open a record in two tabs. Save one, then submit the other. Verify the editor reports
  the conflict and keeps the draft.
- Check phone and desktop layouts, both colour themes and a save with JavaScript disabled.
