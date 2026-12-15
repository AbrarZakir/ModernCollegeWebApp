# College Website Database Design

The `college_website` database stores accounts, the academic catalog, admission enquiries and all content the admin panel manages. It has **15 tables** and supports **two roles**: `admin` (college staff) and `user` (a student who signs up).

| File | Purpose |
| --- | --- |
| `database/schema.sql` | The executable definition. Import this. |
| `docs/college-expanded-schema.mmd` | Mermaid ER source for the diagrams (hand-edited, kept in step with the SQL) |
| `docs/college-expanded-schema.dbml` | Generated for [dbdiagram.io](https://dbdiagram.io) with all 32 references |
| `docs/college-expanded-schema.drawio` | Generated, editable in diagrams.net |
| `docs/college-schema.png` / `.svg` | Generated one-page overview of every table |

## Database configuration

| Setting | Value |
| --- | --- |
| Database | `college_website` |
| Primary target | MariaDB 10.4 or newer through XAMPP (tested on 10.4.28) |
| MySQL | Not tested. The slug, currency and reference-number CHECK rules use MariaDB regular-expression behaviour and may need adjusting for MySQL 8. |
| Storage engine | InnoDB (transactions and foreign keys) |
| Character set / collation | `utf8mb4` / `utf8mb4_unicode_ci` (international names; case-insensitive email and slug uniqueness) |
| Identifiers | `INT UNSIGNED AUTO_INCREMENT` |
| Time | Every PHP connection runs `SET time_zone = '+00:00'`; timestamps are stored in UTC and formatted for display in PHP |
| SQL mode | Strict mode on application connections, so oversized or invalid values are rejected instead of truncated |
| Timestamps | `created_at` is set on insert; `updated_at` refreshes automatically (`ON UPDATE CURRENT_TIMESTAMP`) |

## Roles

All sign-ins use the single `users` table. The `role` column decides what a person can do.

| Capability | Guest (not signed in) | `user` (student) | `admin` (staff) |
| --- | :---: | :---: | :---: |
| Browse courses, departments, news, events, gallery | ✓ | ✓ | ✓ |
| Submit an admission enquiry | ✓ | ✓ (form prefilled) | — |
| See own enquiries and their status ("My enquiries") | — | ✓ | — |
| Compare available courses | ✓ | ✓ | ✓ |
| Manage own saved courses | — | ✓ | — |
| Edit own name and optional phone | — | ✓ | — |
| Recover a forgotten password (planned) | — | ✓ | ✓ |
| View and follow up all enquiries, write private notes | — | — | ✓ |
| Manage departments, courses, faculty, news, events, gallery, testimonials, achievements, hero slides | — | — | ✓ |
| Edit site settings (contact details, map) | — | — | ✓ |
| Create other admin accounts | — | — | ✓ |

Rules the PHP application must follow:

- **Sign-up always creates `role = 'user'`.** Never read the role from a submitted form.
- Every admin page checks `role = 'admin'` on the server, not only by hiding links.
- Columns that record staff actions (`handled_by`, `enquiry_notes.created_by`, every `created_by` and `updated_by`) must point to an admin. A foreign key can only guarantee the user exists, so the application checks the role before saving.
- A student sees only enquiries where `user_id` is their own id.
- `is_active = 0` blocks sign-in without deleting the account or its history.

## Entity relationships

```mermaid
erDiagram
    users ||--o{ password_resets : requests
    users |o--o{ admission_enquiries : "submits (student)"
    users |o--o{ admission_enquiries : "handles (admin)"
    users ||--o{ enquiry_notes : "writes (admin)"
    departments ||--o{ courses : offers
    departments ||--o{ faculty : employs
    departments ||--o{ admission_enquiries : receives
    departments |o--o{ achievements : recognizes
    courses ||--o{ admission_enquiries : interests
    courses |o--o{ testimonials : features
    users ||--o{ saved_courses : saves
    courses ||--o{ saved_courses : shortlisted_as
    admission_enquiries ||--o{ enquiry_notes : logs
```

Not drawn: `created_by` and `updated_by` on the nine content tables, plus `site_settings.updated_by`. All of them reference `users.id`. Column-level detail is in `docs/college-expanded-schema.mmd` and the generated diagrams.

## Tables at a glance

| Group | Table | Holds | Feature it serves |
| --- | --- | --- | --- |
| Accounts | `users` | Everyone who signs in, with role | Admin panel, student accounts |
| Accounts | `password_resets` | One-time reset tokens (hashed) | "Forgot password" |
| Academics | `departments` | Academic departments | Department filter, department pages, enquiry form |
| Academics | `courses` | Course catalog | Course cards, live search, details page, featured courses |
| Academics | `faculty` | Teaching staff | Faculty directory |
| Academics | `saved_courses` | Private student shortlist | Saved courses and comparison |
| Admissions | `admission_enquiries` | Enquiry form submissions | Admission enquiry form, "My enquiries", admin enquiry list |
| Admissions | `enquiry_notes` | Staff follow-up history | Enquiry details and follow-up |
| Content | `news` | Articles | Home feed, news archive and article pages |
| Content | `events` | Dated events | Home feed, upcoming/past directories and event pages |
| Content | `gallery_images` | Campus photos | Gallery with lightbox and category filter |
| Content | `testimonials` | Student quotes | Testimonials carousel |
| Content | `achievements` | Student achievements | Achievements section |
| Content | `hero_slides` | Home carousel slides | Hero image slider with auto-play |
| Settings | `site_settings` | College-wide key/value settings | Contact page, footer, embedded map |

Dark/light mode is saved in the browser's `localStorage`, and CSRF tokens and form feedback live in the PHP session. Neither needs a table.

## Table reference

`PK` = primary key, `FK` = foreign key, `UQ` = unique. Columns are required (`NOT NULL`) unless the Null column says Yes.

### users

| Column | Type | Key | Null | Default | Notes |
| --- | --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | auto | |
| `full_name` | VARCHAR(100) | | No | | 2–100 characters |
| `email` | VARCHAR(254) | UQ | No | | Sign-in name; unique ignoring case. Store lowercase. |
| `phone` | VARCHAR(30) | | Yes | NULL | Used to prefill the enquiry form |
| `password_hash` | VARCHAR(255) | | No | | From PHP `password_hash()`; never store plain text |
| `role` | ENUM('admin','user') | | No | `user` | |
| `is_active` | BOOLEAN | | No | 1 | 0 blocks sign-in |
| `last_login_at` | DATETIME | | Yes | NULL | |
| `created_at`, `updated_at` | TIMESTAMP | | No | now | `updated_at` refreshes automatically |

Students edit `full_name` and the optional `phone` from **My account → Edit profile**.
An empty phone is stored as `NULL`. The editor takes the account ID from the session and
checks the active student record and its contact details under a row lock before saving.
New enquiry forms prefill these values. Previously submitted enquiries keep their copies.

### password_resets

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `user_id` | INT UNSIGNED | FK → users | No | Deleted with the user (CASCADE) |
| `token_hash` | CHAR(64) | UQ | No | SHA-256 hex of the emailed token; the raw token is never stored |
| `expires_at` | DATETIME | | No | Suggested: 60 minutes after creation |
| `used_at` | DATETIME | | Yes | Set when used; a used or expired token is rejected |
| `created_at` | TIMESTAMP | | No | |

### departments

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `name` | VARCHAR(100) | UQ | No | |
| `slug` | VARCHAR(120) | UQ | No | Lowercase URL form, e.g. `computer-science` (checked by pattern) |
| `description` | TEXT | | No | |
| `image_path` | VARCHAR(255) | | Yes | Path to an existing project image |
| `office_location` | VARCHAR(150) | | Yes | |
| `contact_email` | VARCHAR(254) | | Yes | |
| `is_active` | BOOLEAN | | No | Default 1 |
| `created_by` / `updated_by` | INT UNSIGNED | FK → users | No / Yes | Admin who created / last edited |
| `created_at`, `updated_at` | TIMESTAMP | | No | |

### courses

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | `(id, department_id)` is also unique for the enquiry composite key |
| `department_id` | INT UNSIGNED | FK → departments | No | A course name is unique within its department |
| `name` | VARCHAR(150) | | No | |
| `slug` | VARCHAR(180) | UQ | No | Used by `course.php?slug=…` |
| `level` | ENUM('diploma','undergraduate','postgraduate') | | No | For filters and badges |
| `short_description` | VARCHAR(300) | | No | Course card text |
| `description` | TEXT | | No | |
| `duration_months` | SMALLINT UNSIGNED | | No | 1–120; display as "4 years" in PHP |
| `qualification` | VARCHAR(100) | | No | e.g. Bachelor of Science |
| `eligibility`, `study_areas`, `career_paths` | TEXT | | No | Plain text, one item per line |
| `tuition_fee` | DECIMAL(10,2) | | Yes | Not negative |
| `fee_basis` | ENUM('semester','year','total') | | Yes | Fee amount, basis and currency are all set or all empty |
| `currency_code` | CHAR(3) | | Yes | Upper-case ISO code, e.g. `USD` |
| `seat_capacity` | SMALLINT UNSIGNED | | Yes | Advertised intake, **not** live seats available |
| `image_path` | VARCHAR(255) | | Yes | |
| `is_featured` | BOOLEAN | | No | Default 0; featured on Home |
| `is_active` | BOOLEAN | | No | Default 1 |
| `created_by` / `updated_by` | INT UNSIGNED | FK → users | No / Yes | |
| `created_at`, `updated_at` | TIMESTAMP | | No | |

### faculty

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `department_id` | INT UNSIGNED | FK → departments | No | |
| `full_name` | VARCHAR(100) | | No | |
| `designation` | VARCHAR(100) | | No | e.g. Associate Professor |
| `qualifications` | TEXT | | No | |
| `specialization` | VARCHAR(255) | | Yes | |
| `bio` | TEXT | | Yes | |
| `email` | VARCHAR(254) | | Yes | |
| `photo_path` | VARCHAR(255) | | Yes | |
| `display_order` | SMALLINT UNSIGNED | | No | Default 0; lower shows first |
| `is_active` | BOOLEAN | | No | Default 1 |
| `created_by` / `updated_by`, `created_at`, `updated_at` | | | | As above |

### saved_courses

| Column | Type | Key | Notes |
| --- | --- | --- | --- |
| `user_id` | INT UNSIGNED | PK (composite), FK → users | The application uses the active student from the session |
| `course_id` | INT UNSIGNED | PK (composite), FK → courses | One bookmark per student and course |
| `saved_at` | TIMESTAMP | | The initial save time |

Removing a bookmark deletes only the link. Both foreign keys cascade on deletion, and
deactivation keeps existing links so they can be removed or restored to use when reactivated.
The public comparison reads active courses and departments directly. To upgrade an older
installation, select the existing database and import `database/migrations/001-saved-courses.sql`.

### admission_enquiries

A request for information. It is not an application, a confirmed enrollment or a reserved seat.

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | Internal only; never shown publicly |
| `reference_no` | VARCHAR(20) | UQ | No | Shown to the visitor, format `ENQ-YYYY-XXXXXX` (see below) |
| `user_id` | INT UNSIGNED | FK → users | Yes | Set when a signed-in student submits; NULL for guests |
| `full_name` | VARCHAR(100) | | No | 2–100 characters |
| `phone` | VARCHAR(30) | | No | Text, keeping `+` and leading zeros |
| `email` | VARCHAR(254) | | No | |
| `preferred_department_id` | INT UNSIGNED | FK → departments | No | |
| `course_id` | INT UNSIGNED | FK (composite) | No | Must belong to `preferred_department_id` |
| `previous_education` | TEXT | | No | 2–1,000 characters |
| `message` | TEXT | | Yes | Up to 2,000 characters; store empty as NULL |
| `status` | ENUM('new','contacted','closed') | | No | Default `new` |
| `handled_by` | INT UNSIGNED | FK → users | Yes | Admin who owns the follow-up; required once status leaves `new` |
| `created_at`, `updated_at` | TIMESTAMP | | No | |

Name, email and phone are copied onto the enquiry even for signed-in students, so the enquiry still shows what was submitted if they later edit their profile. Email and phone are not unique, because one person may enquire more than once.

### enquiry_notes

Rows are only ever added, never edited. Each row is a private note, a status change, or both. Together they give the follow-up history shown on the admin enquiry-details screen.

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `enquiry_id` | INT UNSIGNED | FK → admission_enquiries | No | Deleted with its enquiry (CASCADE) |
| `created_by` | INT UNSIGNED | FK → users | No | Admin who wrote it |
| `note` | TEXT | | Yes | 1–2,000 characters |
| `old_status`, `new_status` | ENUM('new','contacted','closed') | | Yes | Both set (and different) for a status change, or both empty |
| `created_at` | TIMESTAMP | | No | |

Change status and write the history row in one transaction:

Implemented in `app/admin-enquiries.php` and `public/admin/enquiry.php`.
The application locks the enquiry, checks a revision derived from the current status,
owner, update timestamp and latest history ID, then validates that the acting staff
member and selected owner are active admins. Assignment changes are recorded as a
separate plain-text history note, including old/new staff names and IDs. Status changes
and the optional staff note form another row in the same transaction. No columns or
migrations were needed. Notes remain append-only and are excluded from student queries.
See [Enquiry management](enquiry-management.md) for conflict handling and verification.

```sql
START TRANSACTION;
UPDATE admission_enquiries SET status = :new, handled_by = :admin_id WHERE id = :id;
INSERT INTO enquiry_notes (enquiry_id, created_by, note, old_status, new_status)
VALUES (:id, :admin_id, :note, :old, :new);
COMMIT;
```

### news

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `title` | VARCHAR(200) | | No | |
| `slug` | VARCHAR(220) | UQ | No | |
| `excerpt` | VARCHAR(500) | | No | Listing summary |
| `body` | LONGTEXT | | No | |
| `image_path` | VARCHAR(255) | | Yes | |
| `status` | ENUM('draft','published') | | No | Default `draft` |
| `published_at` | DATETIME | | Yes | Required when status is `published` |
| `created_by` (author) / `updated_by`, `created_at`, `updated_at` | | | | |

### events

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `title` | VARCHAR(200) | | No | |
| `slug` | VARCHAR(220) | UQ | No | |
| `description` | TEXT | | No | |
| `venue` | VARCHAR(255) | | No | |
| `starts_at`, `ends_at` | DATETIME | | No | `ends_at` cannot be before `starts_at` |
| `image_path` | VARCHAR(255) | | Yes | |
| `status` | ENUM('draft','published','cancelled') | | No | Default `draft`. Upcoming or past is worked out from the dates. |
| `created_by` / `updated_by`, `created_at`, `updated_at` | | | | |

The [publishing editors](publishing.md) enter dates in UTC. The current time determines
when scheduled news becomes public and when events move to the past directory. Public
event pages support both Published and Cancelled. The home feed includes Published events
whose end time has yet to pass.

### gallery_images

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `title` | VARCHAR(150) | | No | |
| `image_path` | VARCHAR(255) | | No | |
| `alt_text` | VARCHAR(255) | | No | Required for accessibility (at least 3 characters) |
| `caption` | TEXT | | Yes | Shown in the lightbox |
| `category` | ENUM('campus','classrooms','laboratories','library','activities') | | No | Gallery filter |
| `display_order` | SMALLINT UNSIGNED | | No | Default 0 |
| `is_active` | BOOLEAN | | No | Default 1 |
| `created_by` / `updated_by`, `created_at`, `updated_at` | | | | |

### testimonials

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `course_id` | INT UNSIGNED | FK → courses | Yes | Optional course the student studied |
| `student_name` | VARCHAR(100) | | No | |
| `graduation_year` | SMALLINT UNSIGNED | | Yes | 1950–2100 |
| `quote` | TEXT | | No | 10–1,000 characters |
| `photo_path` | VARCHAR(255) | | Yes | |
| `display_order` | SMALLINT UNSIGNED | | No | Carousel order, default 0 |
| `is_featured`, `is_active` | BOOLEAN | | No | Defaults 0 and 1 |
| `created_by` / `updated_by`, `created_at`, `updated_at` | | | | |

### achievements

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `department_id` | INT UNSIGNED | FK → departments | Yes | Optional |
| `student_name` | VARCHAR(100) | | No | |
| `title` | VARCHAR(200) | | No | |
| `description` | TEXT | | No | |
| `achievement_date` | DATE | | No | |
| `image_path` | VARCHAR(255) | | Yes | |
| `is_featured`, `is_active` | BOOLEAN | | No | Defaults 0 and 1 |
| `created_by` / `updated_by`, `created_at`, `updated_at` | | | | |

### hero_slides

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | PK | No | |
| `heading` | VARCHAR(120) | | No | |
| `subheading` | VARCHAR(255) | | Yes | |
| `image_path` | VARCHAR(255) | | No | |
| `alt_text` | VARCHAR(255) | | No | |
| `cta_label` | VARCHAR(40) | | Yes | Button text; label and URL are both set or both empty |
| `cta_url` | VARCHAR(255) | | Yes | Site-relative link, e.g. `/courses` |
| `display_order` | SMALLINT UNSIGNED | | No | Auto-play order |
| `is_active` | BOOLEAN | | No | Default 1 |
| `created_by` / `updated_by`, `created_at`, `updated_at` | | | | |

### site_settings

| Column | Type | Key | Null | Notes |
| --- | --- | --- | --- | --- |
| `setting_key` | VARCHAR(60) | PK | No | Lowercase with underscores |
| `setting_value` | TEXT | | No | Empty string when not set |
| `label` | VARCHAR(150) | | No | Field label on the admin settings form |
| `updated_by` | INT UNSIGNED | FK → users | Yes | |
| `updated_at` | TIMESTAMP | | No | |

Expected keys. Insert them once after import and fill in the real values:

```sql
INSERT INTO site_settings (setting_key, setting_value, label) VALUES
  ('college_name',     '', 'College name'),
  ('contact_address',  '', 'Postal address'),
  ('contact_phone',    '', 'Main phone (used by the Call button)'),
  ('contact_email',    '', 'Main email (used by the Email button)'),
  ('admissions_phone', '', 'Admissions phone'),
  ('admissions_email', '', 'Admissions email'),
  ('office_hours',     '', 'Office hours'),
  ('map_embed_url',    '', 'Google Maps embed URL'),
  ('facebook_url',     '', 'Facebook page'),
  ('instagram_url',    '', 'Instagram page'),
  ('linkedin_url',     '', 'LinkedIn page'),
  ('youtube_url',      '', 'YouTube channel');
```

## Keys and integrity rules

| Rule | How the database enforces it |
| --- | --- |
| Unique sign-in | `users.email` is unique, ignoring case |
| Only known roles and statuses | ENUM columns reject any other value in strict mode |
| Course matches department | Enquiry `(course_id, preferred_department_id)` references course `(id, department_id)` |
| Followed-up enquiries have an owner | CHECK: status `new`, or `handled_by` is set |
| Meaningful history rows | CHECK: a note, a status change, or both; old and new status must differ |
| Published news has a date | CHECK: `status = 'draft' OR published_at IS NOT NULL` |
| Events end after they start | CHECK: `ends_at >= starts_at` |
| Complete fee information | CHECK: amount, basis and currency all set or all empty; fee not negative; currency is 3 upper-case letters |
| Clean URLs | CHECK: slugs match `^[a-z0-9]+(-[a-z0-9]+)*$` (lowercase, hyphen-separated) |
| Valid booleans | CHECK: `is_active` and `is_featured` are 0 or 1 |
| Text lengths | CHECK constraints on names, phone, email, education, message, notes, quotes and alt text |

**Delete policy.** Records are deactivated (`is_active = 0`), not deleted, during normal maintenance.

| Foreign key | On delete | Why |
| --- | --- | --- |
| Almost all | RESTRICT | A referenced department, course or admin cannot disappear from under its records |
| `password_resets.user_id` | CASCADE | Tokens are useless without their user |
| `saved_courses.user_id` and `saved_courses.course_id` | CASCADE | Remove orphaned bookmarks if either referenced record is deleted |
| `enquiry_notes.enquiry_id` | CASCADE | Removing a spam enquiry removes its notes |
| `admission_enquiries.user_id` | SET NULL | Deleting a student account keeps their enquiries as guest enquiries |

Deactivating a department does not deactivate its courses. Public queries and form validation must require both the department and the course to be active. A course that already has enquiries cannot move to another department, because the composite key would break. Create a new course and deactivate the old one instead.

The [catalog editors](catalog-management.md) use these rules and write the administrator ID
to `created_by` or `updated_by`. They keep slugs fixed after creation, validate the complete
fee group, and use a row lock and revision check when editing. Enquiry insertion checks the
current course and department visibility in the same SQL statement that writes the enquiry.
Staff and students retain access to their enquiry history when a course is inactive.

## Indexes

Primary keys, unique constraints and foreign keys get indexes automatically. These extra indexes support specific pages:

| Table | Index | Used by |
| --- | --- | --- |
| `users` | `(role, is_active)` | Admin user list |
| `password_resets` | `(user_id, expires_at)` | Finding a user's valid tokens |
| `departments` | `(is_active, name)` | Department list and filter |
| `courses` | `(department_id, is_active)` | Courses of a department |
| `courses` | `(is_active, is_featured)` | Featured courses on Home |
| `courses` | `(is_active, level)` | Level filter |
| `faculty` | `(department_id, is_active, display_order)` | Faculty directory |
| `admission_enquiries` | `(user_id, created_at)` | "My enquiries", newest first |
| `admission_enquiries` | `(status, created_at)` | Admin list filtered by status |
| `admission_enquiries` | `(preferred_department_id, created_at)` | Admin list filtered by department |
| `admission_enquiries` | `(course_id, preferred_department_id)` | Composite key; enquiries per course |
| `enquiry_notes` | `(enquiry_id, created_at)` | Follow-up history |
| `news` | `(status, published_at)` | Latest news |
| `events` | `(status, starts_at)` | Upcoming events |
| `gallery_images` | `(is_active, category, display_order)` | Gallery and category filter |
| `testimonials` | `(is_active, is_featured, display_order)` | Testimonials carousel |
| `achievements` | `(is_active, achievement_date)` | Achievements section |
| `hero_slides` | `(is_active, display_order)` | Home slider |

The live course search runs in JavaScript over the rendered catalog, so no full-text index is needed.

## Validation: database and PHP

The database is the last line of defence. PHP validates first so visitors get clear error messages beside each field.

| Check | Database | PHP |
| --- | --- | --- |
| Required fields | NOT NULL | Reject missing or blank values |
| Name | 2–100 trimmed characters | Same limits, using `mb_strlen` |
| Email | Contains `@`; up to 254 characters | `filter_var($email, FILTER_VALIDATE_EMAIL)`; store lowercase |
| Phone | 7–30 characters | 7–15 digits after removing spaces, dashes, brackets and a leading `+` |
| Course and department | Composite foreign key | Both exist **and** are active |
| Message | NULL or at most 2,000 characters | Trim; convert empty to NULL |
| Password | Hash only | At least 8 characters; `password_hash()` / `password_verify()` |
| Role | ENUM | Never taken from user input |
| Request protection | — | POST only, CSRF token, honeypot field, short submission cooldown, `session_regenerate_id()` on sign-in |

**Enquiry reference numbers.** Generate the reference in PHP before inserting. If the insert fails with duplicate-key error 1062, generate a new one and retry:

```php
$reference = sprintf('ENQ-%s-%s', date('Y'), strtoupper(bin2hex(random_bytes(3))));
```

**Password reset tokens.** Email `$token = bin2hex(random_bytes(32))` in the link, and store only `hash('sha256', $token)`. Accept a token only if it is unused and not expired, then set `used_at`.

## Import and first-time setup

1. Start MySQL in the XAMPP control panel and open phpMyAdmin.
2. Import `database/schema.sql`. It creates `college_website` if needed. A second import stops with "table already exists" and changes nothing. Later structural changes go in separate migration scripts.
3. **Create the first admin.** Everything else needs an admin to exist, because content tables record `created_by`. From the project folder:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php database/create-admin.php "Site Administrator" admin@example.edu
   ```
   The script asks for the password (hidden while typing) and stores only its hash.
4. Import `database/seed.sql` for demonstration data: the `site_settings` keys with sample values, four departments and twelve courses (all fictional). For a real site, insert the `site_settings` keys listed above with your own values instead.
6. Connect from PHP with PDO: `charset=utf8mb4`, `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, strict SQL mode, and `SET time_zone = '+00:00'`. Use prepared statements for every query.

```sql
-- Save an enquiry (PDO parameters, bound in PHP after validation)
INSERT INTO admission_enquiries
    (reference_no, user_id, full_name, phone, email,
     preferred_department_id, course_id, previous_education, message)
VALUES
    (:reference_no, :user_id, :full_name, :phone, :email,
     :department_id, :course_id, :previous_education, :message);

-- "My enquiries" for the signed-in student
SELECT e.reference_no, c.name AS course, d.name AS department, e.status, e.created_at
FROM admission_enquiries e
JOIN courses c     ON c.id = e.course_id
JOIN departments d ON d.id = e.preferred_department_id
WHERE e.user_id = :current_user_id
ORDER BY e.created_at DESC;
```

## Keeping the files in step

`database/schema.sql` is the authority. After changing it, update `docs/college-expanded-schema.mmd` to match, then run:

```bash
python3 scripts/check-schema-sync.py          # fails and lists differences if the two disagree
python3 scripts/generate-expanded-dbml.py     # DBML, read straight from schema.sql
python3 scripts/generate-expanded-drawio.py   # draw.io, from the .mmd
python3 scripts/generate-schema-diagram.py    # PNG and SVG overview (needs Pillow)
```

## What changed from the earlier designs

The project previously had two conflicting designs: a 3-table `schema.sql` with no accounts, and a 10-table plan with a single-role `admins` table. This version replaces both.

| Change | Reason |
| --- | --- |
| `admins` → `users` with `role` ENUM('admin','user') | Students can sign up; one sign-in for everyone |
| Added `password_resets` | Students need self-service password recovery |
| `admission_enquiries.user_id` (nullable) | Links a student's enquiries to their account; guests can still enquire |
| `admission_enquiries.reference_no` | A reference the visitor can quote; the internal id stays hidden |
| `admin_note` → `enquiry_notes` table | A full history of notes and status changes, with who and when |
| Added `hero_slides` | The home-page slider had no data source |
| Added `site_settings` | The Contact page address, phone, email and map had no data source |
| Added `courses.level` | Level filter and badges |
| VARCHAR statuses and categories → ENUM | Only valid values can be stored |
| `author_id` and mixed names → `created_by` / `updated_by` on every content table | Consistent audit trail; testimonials and achievements had none |
| `updated_at` now `ON UPDATE CURRENT_TIMESTAMP` | No longer relies on the application remembering to set it |
| New CHECK rules (event dates, published date, fee completeness, slug format, enquiry owner, and others) | Invalid combinations are rejected by the database itself |
| `faculty.name` → `full_name`; `display_order` → SMALLINT UNSIGNED; `seat_capacity` → SMALLINT UNSIGNED | Consistent naming and tighter types |
