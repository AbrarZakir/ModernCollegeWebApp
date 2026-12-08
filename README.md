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
| **Feature: Admission Enquiry Form** | All seven required fields, browser and server validation with messages beside each field, a department → course list, a confirmation with a reference number, and "My enquiries" for students | `public/enquiry.php`, `public/enquiry-success.php`, `public/assets/js/forms.js`, `public/assets/js/enquiry.js`, `app/enquiries.php` |
| Student area | Profile details and own enquiries with status | `public/account/index.php` |
| Admin area | Dashboard with a sidebar: totals, enquiry follow-up counts, recent enquiries and newest accounts (read-only). Sections not built yet are shown as "Soon". | `public/admin/index.php`, `app/views/admin-header.php` |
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

This creates the `college_website` database with all 14 tables. Importing it a second time stops with "table already exists" and changes nothing.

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

1. `database/seed.sql`: a fictional college ("Greenfield College") with 4 departments, 12 courses, and the contact details shown in the footer.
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
│   ├── enquiry.php        Feature: admission enquiry form
│   ├── enquiry-success.php
│   ├── login.php  register.php  logout.php
│   ├── account/index.php  Student area (role: user)
│   ├── admin/index.php    Admin dashboard (role: admin)
│   └── assets/            css/style.css, js/*.js, img/ (favicon, placeholder illustrations)
├── app/                   PHP code, never served (.htaccess denies access)
│   ├── bootstrap.php      Loaded by every page: session, security headers, errors
│   ├── config.php         Settings
│   ├── db.php             PDO connection
│   ├── auth.php           Sign-in, registration, roles
│   ├── catalog.php        Course and department queries, sorting
│   ├── content.php        Home-page content: hero slides, news, events, testimonials
│   ├── enquiries.php      Enquiry validation and saving
│   ├── validation.php     Shared field rules
│   ├── helpers.php        URLs, escaping, CSRF, flash messages
│   └── views/             public, sign-in and admin layouts, course card, error page
├── database/              schema.sql, seed.sql, seed-home.sql, create-admin.php
├── docs/                  Database design document and diagrams
├── design/                Wireframes
└── scripts/               Diagram generators and schema sync check
```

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

- **Admin content management:** add and edit courses, departments, news, events, gallery and hero slides.
- **Enquiry follow-up:** change status and add notes, using the `enquiry_notes` table.
- **Student profile:** edit details and change password.
- **Forgot password:** needs an email service. The `password_resets` table already exists.
- **Remaining wireframe pages:** departments and department details (04–05), faculty directory (06), news and article pages (07–08), events and event details (09–10), campus gallery with lightbox (11), achievements (12), testimonials (13), and the admin enquiry list, enquiry details and content editors (18–22). Until they exist, the menu's Campus and News & events items link to those sections on the home page.
- **Contact page** with the embedded map (the map URL goes in `site_settings`).
