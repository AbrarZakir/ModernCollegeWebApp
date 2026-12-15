# Admin enquiry management

Implemented screens: wireframe 18 (inbox) and 19 (details/follow-up). The existing sidebar,
dashboard, student account, form helpers and responsive styles are reused.

## Workflow

1. Sign in as an admin. Open **Admission enquiries**, or select a reference on the dashboard.
2. Search by student name, email or reference. Combine status, department and owner filters.
   Unassigned is a separate owner option. Inactive departments remain available for historical enquiries.
3. Open a reference to see the contact details, course, education, original message and private history.
4. Select an active admin and status. Contacted and Closed require an owner. New may be unassigned.
   Any status can move to any other status, allowing closed enquiries to be reopened.
5. Optionally add a private note of up to 2,000 Unicode characters. Notes, assignments and statuses
   can be changed independently. An unchanged form with no note is rejected.
6. Save. A successful save redirects to the details page and displays confirmation.

The inbox is ordered by creation time and ID descending, with 20 rows per page. Pagination
preserves filters. Search treats `%`, `_` and `!` literally. Core behavior works without JavaScript.

Students see the stored status through the existing My enquiries query: `new` is labelled
**Received**, followed by **Contacted** and **Closed**. Staff assignments and history are never
included in that query. The original enquiry is a snapshot; staff cannot edit the submitted details here.

## Integrity and concurrent editing

`save_enquiry_followup()` validates inputs, starts a transaction and locks the enquiry with
`SELECT ... FOR UPDATE`. It compares the submitted revision with the current status, owner,
update timestamp and latest note ID. Including the note ID detects multiple saves within a second.
It also checks and locks the active admin accounts involved before recording the update.

An assignment change creates a plain-text history entry with old/new names and staff IDs.
A status change and optional note create a second entry. All rows and the enquiry update commit
together. Failure rolls everything back. There is no history editing or deletion interface.

A stale or repeated submission returns HTTP 409 without writing. The submitted draft is retained;
the details/history show the latest committed values and the form gets a fresh revision. Review
those values before deliberately saving again. CSRF is checked independently of the revision.

GET displays details; POST saves them. Other methods return 405 on the details route. Guests
redirect to login, students receive 403, missing IDs return 404 and invalid CSRF returns 419.
Inbox/detail responses use `Cache-Control: no-store`. Unexpected database write failures are logged
and show a retry message with the draft retained when the database remains readable.

## Files

| File | Responsibility |
| --- | --- |
| `app/admin-enquiries.php` | Filters, pagination, staff queries, validation, revision checks and atomic writes |
| `public/admin/enquiries.php` | Inbox and filter form |
| `public/admin/enquiry.php` | Protected details, follow-up form and history |
| `app/views/admin-header.php` | Shared navigation and optional page scripts |
| `public/admin/index.php` | Links from recent enquiries to follow-up |
| `public/assets/css/style.css` | Responsive filters, detail columns and history |
| `tests/enquiry-management.php` | Disposable-database integration checks |
| `tests/enquiry-management-http.php` | Real HTTP, session and authorization checks |

## Automated verification

With MariaDB running and PHP's PDO MySQL/mbstring extensions available:

```bash
/Applications/XAMPP/xamppfiles/bin/php tests/enquiry-management.php --integration --http
python3 -B scripts/check-schema-sync.py
```

The test runner uses the app's `DB_HOST`, `DB_PORT`, `DB_SOCKET`, `DB_USER` and `DB_PASS`
environment variables. It generates its own `college_test_<random>` database name, imports
the schema and fictional fixtures, and drops that database in `finally`. It does not use or
alter the configured application database. The connection needs permission to create/drop
the disposable database and create a trigger for the forced-rollback check.

`--http` starts a temporary PHP server on an available loopback port, with its own session
directory, and stops it after the checks. Omitting it runs database/service checks only.
The test folder is denied browser access under Apache. An interrupted process may leave a
test database or temporary files; normal completion and assertion failures clean them up.

Coverage includes combined filters, literal search characters, pagination, inactive departments,
assignment and reassignment, reopening, note-only updates, Unicode limits, invalid owners/actors,
duplicate and stale saves, forced rollback, student isolation, escaping, CSRF, role guards,
HTTP redirects, missing records, malformed parameters and preservation of draft input.

The HTTP run also checks student profile editing, including access, optional phone clearing,
validation, stale drafts, prefill on future enquiries and preservation of earlier enquiries.
It covers department and faculty visibility, the shortlist upgrade and student isolation,
comparison limits, publishing schedules, private drafts and public event cancellations.

## Manual checks

- Check inbox and detail layouts at phone and desktop widths, in light and dark themes.
- Navigate fields and links with the keyboard; errors should be linked to fields and focused.
- Disable JavaScript and save a valid follow-up; validation and redirects should still work.
- Open the same enquiry in two browser tabs. Save one, then submit the other. Review the conflict
  message, preserved draft and current history before saving again.
- Confirm a student's My enquiries shows the new status and no private notes or assignments.

## Scope

No migration is required: this uses `admission_enquiries`, `enquiry_notes` and `users` as defined.
The feature does not send email, edit submitted contact details, export enquiries or manage staff accounts.
