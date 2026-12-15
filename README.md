# College Website

A responsive college website with student accounts, a searchable course catalog and an admission enquiry form.

The design follows the wireframes in `design/college-wireframes/`: the same page layouts, navigation and components, in the wireframes' neutral black-and-grey style, with a dark mode. All colours are variables at the top of `public/assets/css/style.css`, so a brand colour can be added later by changing `--primary`.

| Layer | Technology |
| --- | --- |
| Frontend | HTML, CSS and vanilla JavaScript (no frameworks, no build step, no CDN) |
| Backend | Plain PHP 8.1+ (no framework) |
| Database | MariaDB 10.4+ through PDO with prepared statements |
| Local server | XAMPP (Apache, MariaDB, phpMyAdmin) |

## What works today

| Area | What you can do | Main files |
| --- | --- | --- |
| **Accounts** | Students register and sign in; admins sign in through the same form. Each role has its own area, and pages check the role on the server. | `public/register.php`, `public/login.php`, `public/logout.php`, `app/auth.php` |
| **Feature: Courses and Departments** | Course cards, live search by course name, department filter, sorting, 6 courses per page, "No courses found" with Clear filters, and a course details page with an "At a glance" box. It also works with JavaScript turned off. | `public/courses.php`, `public/course.php`, `public/assets/js/courses.js`, `app/catalog.php` |
| **Departments and faculty** | Explore department profiles with courses, contact details and faculty. Staff can manage faculty profiles from the admin sidebar. | `public/departments.php`, `public/department.php`, `public/faculty.php`, `app/admin-catalog.php` |
| **Saved courses and comparison** | Students can keep a private shortlist. Anyone can compare two or three available courses and enquire directly from the comparison. | `public/account/saved.php`, `public/compare.php`, `app/saved-courses.php` |
| **News and events** | Staff draft, publish and schedule articles, and publish or cancel events. Visitors can read full articles and browse upcoming and past events. | `public/news.php`, `public/article.php`, `public/events.php`, `public/event.php`, `app/content.php` |
| **Feature: Admission Enquiry Form** | All seven required fields, browser and server validation with messages beside each field, a department → course list, a confirmation with a reference number, and "My enquiries" for students | `public/enquiry.php`, `public/enquiry-success.php`, `public/assets/js/forms.js`, `public/assets/js/enquiry.js`, `app/enquiries.php` |
| Student area | Edit your name and optional phone number and track your own enquiries | `public/account/`, `app/student-profile.php` |
| Admin area | Dashboard with totals and recent activity. Manage course and department records, assign enquiries, update statuses and add private follow-up notes. | `public/admin/`, `app/admin-catalog.php`, `app/admin-enquiries.php` |
| Home page | Hero with an auto-playing image slider (Pause / Prev / Next), introduction, featured programs, campus section, latest news, upcoming events and a student-testimonials carousel | `public/index.php`, `app/content.php` |
| Shared layout | Utility bar with a Light / Dark switch (saved in `localStorage`) and account links, sticky navigation with a phone "Menu", scroll animations, back-to-top button, footer with Call and Email buttons | `app/views/`, `public/assets/js/main.js`, `public/assets/css/style.css` |

## Getting started (XAMPP)

### 1. Put the project inside `htdocs`

Apache only serves files from its `htdocs` folder.

- **macOS:** move or copy the `391_Project` folder to `/Applications/XAMPP/htdocs/`.
- **Windows:** move or copy it to `C:\xampp\htdocs\`.

> **Why not leave it on the Desktop?** On macOS, Apache runs as a system user that cannot read your Desktop, so you would get *403 Forbidden*.

### 2. Start the servers

Open the XAMPP control panel (macOS: `manager-osx`; Windows: `xampp-control.exe`). Start **Apache** and **MySQL**.

### 3. Create the database

1. Open <http://localhost/phpmyadmin>.
2. Choose **Import** and select `database/schema.sql`, then click **Import**.

This creates the `college_website` database with all 15 tables. For an existing installation,
select the existing database in phpMyAdmin and import `database/migrations/001-saved-courses.sql`
to enable student shortlists. The migration adds one table and can be imported again.

### 4. Create the first admin account

Admins cannot sign up on the website. Every public sign-up becomes a student account. Open a terminal in the project folder and run:

```bash
# macOS
/Applications/XAMPP/xamppfiles/bin/php database/create-admin.php "Site Administrator" admin@example.edu

# Windows (Command Prompt)
C:\xampp\php\php.exe database\create-admin.php "Site Administrator" admin@example.edu
```

The script asks for a password (at least 8 characters) and stores only a secure hash of it.

### 5. Load the demo content

In phpMyAdmin, import these two files, in this order:

1. `database/seed.sql`: a fictional college ("Greenfield College") with 4 departments, 12 courses, 4 faculty profiles and the contact details shown in the footer.
2. `database/seed-home.sql`: home-page content (3 hero slides, news, upcoming events and student testimonials).

Without the second file the home page still works: it shows a single campus image and "coming soon" text for news and events, and hides the testimonials. Event dates are set relative to the import time, so the demo events are always upcoming.

The seed files record the admin as the creator of each row, so **step 4 must come first**. If you see `Column 'created_by' cannot be null`, create the admin and import again.

### 6. Open the site

<http://localhost/391_Project/> (this forwards to `/391_Project/public/`).

- Sign in as the admin from step 4. You land on the **Admin panel**.
- Click **Register** to create a student account. You land on **My account**.
- As a student, send an enquiry. It appears under **My enquiries** and on the admin dashboard.

### Settings

`app/config.php` holds the database login and other settings. The defaults match a fresh XAMPP install: user `root`, no password, database `college_website`. If your MySQL root user has a password, set it there, or set the `DB_PASS` environment variable.

| Setting | Default | Change it when |
| --- | --- | --- |
| `db.*` | `root` / no password @ `127.0.0.1:3306` | Your MySQL login differs |
| `timezone` | `UTC` | You want dates shown in local time, e.g. `Asia/Karachi` or `Europe/London`. The database always stores UTC. |
| `debug` | on | Always turn it off on a public server. When on, error details appear on screen. |

## Project structure

```
391_Project/
├── index.php              Forwards the browser to public/
├── public/                Web root: the only folder meant for the browser
│   ├── index.php          Home
│   ├── courses.php        Feature: catalog with search and department filter
│   ├── course.php         Course details (course.php?slug=...)
│   ├── compare.php        Public comparison of two or three courses
│   ├── departments.php   Department directory
│   ├── department.php    Department profile with courses and faculty
│   ├── faculty.php        Faculty directory
│   ├── news.php  article.php  events.php  event.php
│   ├── enquiry.php        Feature: admission enquiry form
│   ├── enquiry-success.php
│   ├── login.php  register.php  logout.php
│   ├── account/index.php  Student area (role: user)
│   ├── account/profile.php Edit your name and optional phone
│   ├── account/saved.php  Private student shortlist
│   ├── admin/index.php    Admin dashboard (role: admin)
│   ├── admin/enquiries.php Searchable enquiry inbox with filters and pagination
│   ├── admin/enquiry.php  Private details, assignment, status and follow-up history
│   ├── admin/catalog.php  Academic and publishing lists
│   ├── admin/catalog-edit.php Academic and publishing editors
│   └── assets/            css/style.css, js/*.js, img/ (favicon, placeholder illustrations)
├── app/                   PHP code, never served (.htaccess denies access)
│   ├── bootstrap.php      Loaded by every page: session, security headers, errors
│   ├── config.php         Settings
│   ├── db.php             PDO connection
│   ├── auth.php           Sign-in, registration, roles
│   ├── student-profile.php Student profile validation and saves
│   ├── catalog.php        Course and department queries, sorting
│   ├── admin-catalog.php  Staff catalog and publishing queries, validation and saves
│   ├── saved-courses.php  Private student bookmarks
│   ├── content.php        Home content and public news/event queries
│   ├── enquiries.php      Enquiry validation and saving
│   ├── admin-enquiries.php Staff queries and transactional follow-up updates
│   ├── validation.php     Shared field rules
│   ├── helpers.php        URLs, escaping, CSRF, flash messages
│   └── views/             public, sign-in and admin layouts, course card, error page
├── database/              schema.sql, seed.sql, seed-home.sql, create-admin.php
├── docs/                  Database design document and diagrams
├── design/                Wireframes
└── scripts/               Diagram generators and schema sync check
```

Automated database and HTTP checks live in `tests/`. See [Integration verification](docs/enquiry-management.md#automated-verification)
for the run command and test database setup. See [Feature roadmap](docs/feature-roadmap.md)
for the implementation order and shared conventions for upcoming features.

## Student profile editing

Sign in as a student and open **My account → Edit profile**. Update your full name or phone
number, then select **Save profile**. Leave the optional phone field blank to clear it. The
next enquiry form uses the saved details, and existing enquiries retain the contact details
submitted with them. The editor uses the existing `users` table.

## Admin course and department management

Open **Departments** or **Courses** from the admin sidebar. Search by name or URL slug,
filter by visibility, and use **Add** or **Edit** to manage a record. The course list also
filters by department. Add a department before creating its courses.

An inactive department hides its courses from the public catalog, home page and enquiry
form. Reactivating it restores courses that are individually active. Existing enquiries
retain their references and course associations. A course with enquiries stays in its
original department. URL slugs are set at creation and stay fixed when names change.
The editors use the existing schema. See the [catalog management guide](docs/catalog-management.md)
for field rules and verification steps.

The public **Departments** and **Faculty** pages are linked from the course catalog.
Departments show their contact details, current courses and faculty profiles. The faculty
directory can be filtered by department. Staff can add, edit and deactivate teaching
profiles under **Faculty** in the admin sidebar. A department must be active for its
page or faculty to appear publicly. Existing installations can add profiles through the
editor, while fresh demo installs include fictional faculty in the seed data.

## Saved courses and comparison

Sign in as a student and use **Save course** on a course page. Open **My account → Saved
courses** to remove bookmarks or select courses for comparison. Inactive courses remain
removable from the shortlist and become available again if reactivated. Anyone can open
**Compare courses** from the catalog, choose two or three courses and compare their fees,
duration, qualification, eligibility and study areas. The comparison URL contains the
selected courses and can be shared.

## News and events publishing

Staff use **News** and **Events** in the admin sidebar. Save an article as a draft while
writing it, then choose Published. A blank publication time publishes it immediately.
A future date schedules it. Enter editor dates in UTC. Public event dates use the site's
configured time zone.

Visitors open **News & events** from the main menu and choose News, Upcoming events or
Past events. Events stay upcoming until they end. A cancelled event keeps its public
link and shows a cancellation notice in the directory and detail page. The home page
links to published articles and upcoming events. See the [publishing guide](docs/publishing.md).

## Admin enquiry management

Sign in as an administrator and open **Admission enquiries** in the sidebar, or open a reference
from the dashboard. Search by name, email or reference; filter by status, department or assigned
staff member. Results show newest first, with 20 enquiries per page.

On the details page, assign an active administrator, choose New / Contacted / Closed, and optionally
write a private note (up to 2,000 characters). Contacted and Closed require an owner. Save follow-up
records the changes and their author together. Closed enquiries can be reopened. Students see the
updated status in My account; notes, assignments and staff history remain private.

If another administrator changes the enquiry while your form is open, saving shows a conflict and
preserves your draft. Review the latest details and history before saving again. Repeated submissions
cannot create duplicate history entries. Existing installations need no database migration.

## How accounts and roles work

- There is one `users` table with a `role` column: `admin` (college staff) or `user` (student).
- **Registration** always creates `role = 'user'`. A `role` value sent in the form is ignored.
- **Sign-in** uses one form for both roles. Admins are sent to `admin/` and students to `account/`. A page that required sign-in is reopened afterwards, but only if it is on this site.
- Every protected page checks the role on the server (`require_login()`, `require_admin()` in `app/auth.php`). A student who opens `admin/` gets *403 Access denied*.
- The session stores only the user's id, and the account is re-read on every request. Deactivating an account (`is_active = 0`) or changing its role takes effect immediately.

### Security measures

- Passwords are hashed with `password_hash()`, and hashes are upgraded automatically if PHP's default changes.
- Every query is a PDO prepared statement.
- Every value printed into a page is escaped with `e()`.
- Every form has a CSRF token. Sign-out only accepts POST.
- On sign-in, the session id is regenerated. The session cookie is `HttpOnly` and `SameSite=Lax`.
- Sign-in gives the same error for a wrong email or a wrong password. After 5 failed attempts, sign-in is locked for 5 minutes in that browser session.
- The enquiry form has a honeypot field against spam bots and a 30-second cooldown between enquiries.
- Responses include `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` and a referrer policy.
- `app/`, `database/`, `scripts/` and `docs/` contain `.htaccess` files that deny browser access.

## Testing checklist

**Accounts**
- [ ] Register with an empty phone → you land on My account.
- [ ] Register again with the same email in capitals → "already exists".
- [ ] Sign in with a wrong password → "The email or password is incorrect".
- [ ] As a student, open `/391_Project/public/admin/` → 403.
- [ ] Sign out, then open `account/` → you are asked to sign in.
- [ ] Edit your name and phone → My account and the enquiry form show the new values.
- [ ] Clear your phone → My account shows “Not given” and a new enquiry has a blank phone.
- [ ] Open Edit profile in two tabs and save in one → the other shows the saved details beside your draft when submitted.

**Courses**
- [ ] Type "eng" → the list filters instantly and the address bar shows `?q=eng`.
- [ ] Pick a department → the list narrows; change Sort → the order changes.
- [ ] With all departments, 6 courses show; Next shows the other 6.
- [ ] Type "zzz" → "No courses found"; Clear filters resets the page.

**Enquiries**
- [ ] Submit the form empty → an error appears beside each field and focus jumps to the first one.
- [ ] The course list stays disabled until you pick a department.
- [ ] Changing the department clears the chosen course.
- [ ] Open "Enquire about this course" from a course page → the department and course are preselected.
- [ ] Submit a valid enquiry → the confirmation shows a reference such as `ENQ-2026-7K3F9Q`.

**Admin follow-up**
- [ ] Open an enquiry from the dashboard or sidebar, then filter the inbox by status and owner.
- [ ] Assign staff, mark Contacted and add a note → all changes appear in private history.
- [ ] As the student, check My account → status changed, private note is absent.
- [ ] Open one enquiry in two tabs, save in one and submit the other → conflict; draft retained.
- [ ] Try Contacted or Closed without an owner → field error, no changes saved.

**Public academics and publishing**
- [ ] Open an active department, follow a course link, save the course as a student, and compare it with another.
- [ ] Deactivate the department → its page, courses and faculty disappear publicly.
- [ ] Save news as a draft, schedule it, then publish it now → only the live version appears publicly.
- [ ] Publish and cancel an event → the event page displays a cancellation notice and the home page drops its link.

**Layout**
- [ ] Toggle dark mode and reload → your choice is remembered.
- [ ] At phone width the links move into "Menu", and tables become cards.
- [ ] On the home page, the hero slides change by themselves; Pause stops them.

**Browsers and performance**
- [ ] Check in Chrome, Firefox and Edge.
- [ ] Run Lighthouse in Chrome DevTools (Lighthouse tab → Mobile). The target is 80 or more.

**Private folders**
- [ ] Open <http://localhost/391_Project/database/schema.sql> → it must show *403 Forbidden*, not the file.

## Troubleshooting

| Problem | Fix |
| --- | --- |
| *403 Forbidden* | The project is outside `htdocs`. See step 1. |
| "The site cannot reach its database" | Start MySQL in XAMPP. Check that `schema.sql` was imported and that the login in `app/config.php` is right. |
| `Column 'created_by' cannot be null` when importing the seed | Create the admin first (step 4). |
| Apache will not start | Another program is using port 80. Stop it, or change Apache's port in the XAMPP control panel. |

## Not built yet

These are the next steps, following `docs/database-design.md` and the wireframes:

- **Admin content management:** add and edit gallery and hero slides.
- **Forgot password:** needs an email service. The `password_resets` table already exists.
- **Remaining wireframe pages:** campus gallery with lightbox (11), achievements (12) and testimonials (13). The Campus menu links to the home page section.
- **Contact page** with the embedded map (the map URL goes in `site_settings`).
