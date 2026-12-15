# Feature implementation roadmap

Work proceeds one feature at a time. Each feature includes the database rules, server-side
permissions and validation, matching public/admin layouts, meaningful checks and updated docs.

| Order | Feature | State | Scope |
| --- | --- | --- | --- |
| 1 | Admin enquiry management | Implemented | Inbox, search, filters, pagination, details, assignment, status, private history, conflict protection |
| 2 | Course and department management | Implemented | Admin search, filters, create, edit, visibility and featuring; public pages use the same records |
| 3 | Student profile editing | Implemented | Name and optional phone updates, refreshed enquiry prefill and preserved enquiry snapshots |
| 4 | Department and faculty pages | Implemented | Public department/course/faculty relationships, directory filter and staff management |
| 5 | Saved courses and comparison | Implemented | Private student shortlist and public comparison of up to three courses |
| 6 | News and event management | Implemented | Drafts, scheduled news, public archives and detail pages, and event cancellations |
| 7 | Admission checklist | Planned | Explicitly informational preparation tasks, saved student progress |

## Shared implementation rules

- Reuse `app/bootstrap.php`, role guards, PDO, escaping, CSRF, flash messages and existing form helpers.
- Use the shared CSS variables, typography, cards, forms, responsive tables and light/dark styles.
- Protect admin routes on the server. Students access only their own records; staff notes remain private.
- Validate on the server even when JavaScript provides immediate feedback. Core workflows work without JavaScript.
- Use POST for changes and redirect after success. Retain input on validation or conflict errors.
- Preserve historical data: deactivate referenced content; do not delete it during normal maintenance.
- Save related changes atomically. Detect stale edits where one person's update could overwrite another's.
- Keep `database/schema.sql` authoritative. Future structural changes need an explicit migration for existing installations,
  an updated fresh-install schema, database documentation and synchronized diagrams.
- Finish the feature's integration checks and documentation before marking it implemented. Keep unbuilt menu sections marked Soon.

See [Enquiry management](enquiry-management.md), [Catalog management](catalog-management.md)
and [Publishing](publishing.md) for behavior and verification. Existing databases can
enable student bookmarks with [the saved-courses migration](../database/migrations/001-saved-courses.sql).
