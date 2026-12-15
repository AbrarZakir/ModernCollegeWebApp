-- =============================================================================
-- College website database schema
-- =============================================================================
-- Target : MariaDB 10.4+ (XAMPP); tested on MariaDB 10.4.28. Not tested on MySQL.
-- Tables : 15 (accounts, academics, admissions, public content, settings)
-- Import : once, into a new database, using phpMyAdmin or the MariaDB client.
--          Existing tables are never dropped; a repeat import fails visibly.
--          Later structural changes belong in explicit migration scripts.
-- Session: every PHP connection should use strict SQL mode, utf8mb4 and
--          SET time_zone = '+00:00' so stored timestamps are UTC.
-- Docs   : docs/database-design.md. Diagrams are generated from
--          docs/college-expanded-schema.mmd; keep both files in step and run
--          scripts/check-schema-sync.py after changing either.
-- =============================================================================

CREATE DATABASE IF NOT EXISTS college_website
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE college_website;
SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1. ACCOUNTS
-- -----------------------------------------------------------------------------

-- One table for everyone who signs in.
--   admin : college staff; manages content and handles enquiries.
--   user  : a student who signed up; submits and tracks their own enquiries.
-- Public sign-up must always create role 'user'. Admins are created by
-- another admin or by the setup step described in the documentation.
CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    phone VARCHAR(30) NULL DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,          -- PHP password_hash(); never plain text
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    is_active BOOLEAN NOT NULL DEFAULT 1,         -- 0 blocks sign-in, keeps history
    last_login_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT uq_users_email UNIQUE (email),
    INDEX idx_users_role_active (role, is_active),

    CONSTRAINT chk_users_full_name CHECK (CHAR_LENGTH(TRIM(full_name)) BETWEEN 2 AND 100),
    CONSTRAINT chk_users_email CHECK (email LIKE '%_@_%' AND CHAR_LENGTH(email) BETWEEN 3 AND 254),
    CONSTRAINT chk_users_phone CHECK (phone IS NULL OR CHAR_LENGTH(TRIM(phone)) BETWEEN 7 AND 30),
    CONSTRAINT chk_users_password_hash CHECK (CHAR_LENGTH(password_hash) >= 20),
    CONSTRAINT chk_users_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Single-use password reset links. Only a SHA-256 hash of the token is
-- stored, so a leaked table cannot be used to reset passwords.
CREATE TABLE password_resets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT uq_password_resets_token UNIQUE (token_hash),
    INDEX idx_password_resets_user_expires (user_id, expires_at),

    CONSTRAINT fk_password_resets_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT chk_password_resets_token
        CHECK (CAST(token_hash AS BINARY) REGEXP '^[0-9a-f]{64}$')
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. ACADEMICS
-- -----------------------------------------------------------------------------

CREATE TABLE departments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    image_path VARCHAR(255) NULL DEFAULT NULL,
    office_location VARCHAR(150) NULL DEFAULT NULL,
    contact_email VARCHAR(254) NULL DEFAULT NULL,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT uq_departments_name UNIQUE (name),
    CONSTRAINT uq_departments_slug UNIQUE (slug),
    INDEX idx_departments_active_name (is_active, name),

    CONSTRAINT fk_departments_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_departments_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_departments_name CHECK (CHAR_LENGTH(TRIM(name)) >= 2),
    CONSTRAINT chk_departments_slug
        CHECK (CAST(slug AS BINARY) REGEXP '^[a-z0-9]+(-[a-z0-9]+)*$'),
    CONSTRAINT chk_departments_contact_email
        CHECK (contact_email IS NULL OR contact_email LIKE '%_@_%'),
    CONSTRAINT chk_departments_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE courses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL,
    level ENUM('diploma', 'undergraduate', 'postgraduate') NOT NULL,
    short_description VARCHAR(300) NOT NULL,      -- course card summary
    description TEXT NOT NULL,
    duration_months SMALLINT UNSIGNED NOT NULL,
    qualification VARCHAR(100) NOT NULL,          -- e.g. Bachelor of Science
    eligibility TEXT NOT NULL,
    study_areas TEXT NOT NULL,                    -- plain text, one item per line
    career_paths TEXT NOT NULL,                   -- plain text, one item per line
    tuition_fee DECIMAL(10, 2) NULL DEFAULT NULL,
    fee_basis ENUM('semester', 'year', 'total') NULL DEFAULT NULL,
    currency_code CHAR(3) NULL DEFAULT NULL,      -- ISO 4217, e.g. USD
    seat_capacity SMALLINT UNSIGNED NULL DEFAULT NULL,  -- advertised intake, not live seats
    image_path VARCHAR(255) NULL DEFAULT NULL,
    is_featured BOOLEAN NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT uq_courses_slug UNIQUE (slug),
    CONSTRAINT uq_courses_department_name UNIQUE (department_id, name),
    -- The enquiry's composite foreign key references this exact pair.
    CONSTRAINT uq_courses_id_department UNIQUE (id, department_id),
    INDEX idx_courses_department_active (department_id, is_active),
    INDEX idx_courses_active_featured (is_active, is_featured),
    INDEX idx_courses_active_level (is_active, level),

    CONSTRAINT fk_courses_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_courses_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_courses_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_courses_name CHECK (CHAR_LENGTH(TRIM(name)) >= 2),
    CONSTRAINT chk_courses_slug
        CHECK (CAST(slug AS BINARY) REGEXP '^[a-z0-9]+(-[a-z0-9]+)*$'),
    CONSTRAINT chk_courses_duration CHECK (duration_months BETWEEN 1 AND 120),
    CONSTRAINT chk_courses_fee CHECK (tuition_fee IS NULL OR tuition_fee >= 0),
    -- A fee is either fully described (amount, basis, currency) or absent.
    CONSTRAINT chk_courses_fee_complete CHECK (
        (tuition_fee IS NULL AND fee_basis IS NULL AND currency_code IS NULL)
        OR (tuition_fee IS NOT NULL AND fee_basis IS NOT NULL AND currency_code IS NOT NULL)
    ),
    CONSTRAINT chk_courses_currency
        CHECK (currency_code IS NULL OR CAST(currency_code AS BINARY) REGEXP '^[A-Z]{3}$'),
    CONSTRAINT chk_courses_capacity CHECK (seat_capacity IS NULL OR seat_capacity > 0),
    CONSTRAINT chk_courses_featured CHECK (is_featured IN (0, 1)),
    CONSTRAINT chk_courses_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE faculty (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    designation VARCHAR(100) NOT NULL,            -- e.g. Associate Professor
    qualifications TEXT NOT NULL,
    specialization VARCHAR(255) NULL DEFAULT NULL,
    bio TEXT NULL DEFAULT NULL,
    email VARCHAR(254) NULL DEFAULT NULL,
    photo_path VARCHAR(255) NULL DEFAULT NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_faculty_department_order (department_id, is_active, display_order),

    CONSTRAINT fk_faculty_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_faculty_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_faculty_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_faculty_full_name CHECK (CHAR_LENGTH(TRIM(full_name)) >= 2),
    CONSTRAINT chk_faculty_email CHECK (email IS NULL OR email LIKE '%_@_%'),
    CONSTRAINT chk_faculty_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- One bookmark per student and course, with the original save time.
CREATE TABLE saved_courses (
    user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, course_id),
    INDEX idx_saved_courses_course (course_id),
    CONSTRAINT fk_saved_courses_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_saved_courses_course
        FOREIGN KEY (course_id) REFERENCES courses (id)
        ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. ADMISSIONS
-- -----------------------------------------------------------------------------

-- An enquiry is a request for information, not an application or a seat.
-- Guests may submit without an account (user_id NULL). When a signed-in
-- student submits, user_id links the enquiry to their "My enquiries" page.
-- Contact details are stored on the enquiry itself so it stays accurate even
-- if the student later edits their profile.
CREATE TABLE admission_enquiries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference_no VARCHAR(20) NOT NULL,            -- shown to the visitor, e.g. ENQ-2026-7K3F9Q
    user_id INT UNSIGNED NULL DEFAULT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(254) NOT NULL,
    preferred_department_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    previous_education TEXT NOT NULL,
    message TEXT NULL DEFAULT NULL,
    status ENUM('new', 'contacted', 'closed') NOT NULL DEFAULT 'new',
    handled_by INT UNSIGNED NULL DEFAULT NULL,    -- admin who owns the follow-up
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT uq_enquiries_reference UNIQUE (reference_no),
    INDEX idx_enquiries_user_created (user_id, created_at),
    INDEX idx_enquiries_course_department (course_id, preferred_department_id),
    INDEX idx_enquiries_department_created (preferred_department_id, created_at),
    INDEX idx_enquiries_status_created (status, created_at),
    INDEX idx_enquiries_handled_by (handled_by),

    -- Deleting a student account keeps their enquiries as guest enquiries.
    CONSTRAINT fk_enquiries_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT fk_enquiries_department
        FOREIGN KEY (preferred_department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    -- Rejects a course paired with a department it does not belong to.
    CONSTRAINT fk_enquiries_course_department
        FOREIGN KEY (course_id, preferred_department_id)
        REFERENCES courses (id, department_id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_enquiries_handled_by
        FOREIGN KEY (handled_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_enquiries_reference
        CHECK (CAST(reference_no AS BINARY) REGEXP '^ENQ-[0-9]{4}-[A-Z0-9]{6}$'),
    CONSTRAINT chk_enquiries_name CHECK (CHAR_LENGTH(TRIM(full_name)) BETWEEN 2 AND 100),
    CONSTRAINT chk_enquiries_phone CHECK (CHAR_LENGTH(TRIM(phone)) BETWEEN 7 AND 30),
    CONSTRAINT chk_enquiries_email CHECK (email LIKE '%_@_%' AND CHAR_LENGTH(email) BETWEEN 3 AND 254),
    CONSTRAINT chk_enquiries_education
        CHECK (CHAR_LENGTH(TRIM(previous_education)) BETWEEN 2 AND 1000),
    CONSTRAINT chk_enquiries_message CHECK (message IS NULL OR CHAR_LENGTH(message) <= 2000),
    -- Once an enquiry leaves 'new', an admin must own it.
    CONSTRAINT chk_enquiries_handler CHECK (status = 'new' OR handled_by IS NOT NULL)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Private follow-up log for staff: each row is a note, a status change, or
-- both. Rows are only ever added, giving a full history of who did what.
CREATE TABLE enquiry_notes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    enquiry_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,             -- admin who wrote the entry
    note TEXT NULL DEFAULT NULL,
    old_status ENUM('new', 'contacted', 'closed') NULL DEFAULT NULL,
    new_status ENUM('new', 'contacted', 'closed') NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_enquiry_notes_enquiry_created (enquiry_id, created_at),

    CONSTRAINT fk_enquiry_notes_enquiry
        FOREIGN KEY (enquiry_id) REFERENCES admission_enquiries (id)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_enquiry_notes_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_enquiry_notes_content
        CHECK (note IS NOT NULL OR new_status IS NOT NULL),
    CONSTRAINT chk_enquiry_notes_note
        CHECK (note IS NULL OR CHAR_LENGTH(TRIM(note)) BETWEEN 1 AND 2000),
    CONSTRAINT chk_enquiry_notes_status_change CHECK (
        (old_status IS NULL AND new_status IS NULL)
        OR (old_status IS NOT NULL AND new_status IS NOT NULL AND old_status <> new_status)
    )
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. PUBLIC CONTENT (managed by admins)
-- -----------------------------------------------------------------------------

CREATE TABLE news (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    excerpt VARCHAR(500) NOT NULL,
    body LONGTEXT NOT NULL,
    image_path VARCHAR(255) NULL DEFAULT NULL,
    status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    published_at DATETIME NULL DEFAULT NULL,
    created_by INT UNSIGNED NOT NULL,             -- author
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT uq_news_slug UNIQUE (slug),
    INDEX idx_news_status_published (status, published_at),

    CONSTRAINT fk_news_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_news_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_news_title CHECK (CHAR_LENGTH(TRIM(title)) >= 2),
    CONSTRAINT chk_news_slug
        CHECK (CAST(slug AS BINARY) REGEXP '^[a-z0-9]+(-[a-z0-9]+)*$'),
    CONSTRAINT chk_news_published CHECK (status = 'draft' OR published_at IS NOT NULL)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    description TEXT NOT NULL,
    venue VARCHAR(255) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    image_path VARCHAR(255) NULL DEFAULT NULL,
    status ENUM('draft', 'published', 'cancelled') NOT NULL DEFAULT 'draft',
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT uq_events_slug UNIQUE (slug),
    INDEX idx_events_status_starts (status, starts_at),

    CONSTRAINT fk_events_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_events_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_events_title CHECK (CHAR_LENGTH(TRIM(title)) >= 2),
    CONSTRAINT chk_events_slug
        CHECK (CAST(slug AS BINARY) REGEXP '^[a-z0-9]+(-[a-z0-9]+)*$'),
    CONSTRAINT chk_events_dates CHECK (ends_at >= starts_at)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE gallery_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255) NOT NULL,               -- required for accessibility
    caption TEXT NULL DEFAULT NULL,
    category ENUM('campus', 'classrooms', 'laboratories', 'library', 'activities') NOT NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_gallery_active_category_order (is_active, category, display_order),

    CONSTRAINT fk_gallery_images_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_gallery_images_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_gallery_images_alt CHECK (CHAR_LENGTH(TRIM(alt_text)) >= 3),
    CONSTRAINT chk_gallery_images_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE testimonials (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_id INT UNSIGNED NULL DEFAULT NULL,
    student_name VARCHAR(100) NOT NULL,
    graduation_year SMALLINT UNSIGNED NULL DEFAULT NULL,
    quote TEXT NOT NULL,
    photo_path VARCHAR(255) NULL DEFAULT NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_featured BOOLEAN NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_testimonials_course (course_id),
    INDEX idx_testimonials_active_featured_order (is_active, is_featured, display_order),

    CONSTRAINT fk_testimonials_course
        FOREIGN KEY (course_id) REFERENCES courses (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_testimonials_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_testimonials_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_testimonials_student CHECK (CHAR_LENGTH(TRIM(student_name)) >= 2),
    CONSTRAINT chk_testimonials_year
        CHECK (graduation_year IS NULL OR graduation_year BETWEEN 1950 AND 2100),
    CONSTRAINT chk_testimonials_quote CHECK (CHAR_LENGTH(TRIM(quote)) BETWEEN 10 AND 1000),
    CONSTRAINT chk_testimonials_featured CHECK (is_featured IN (0, 1)),
    CONSTRAINT chk_testimonials_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE achievements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id INT UNSIGNED NULL DEFAULT NULL,
    student_name VARCHAR(100) NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    achievement_date DATE NOT NULL,
    image_path VARCHAR(255) NULL DEFAULT NULL,
    is_featured BOOLEAN NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_achievements_department (department_id),
    INDEX idx_achievements_active_date (is_active, achievement_date),

    CONSTRAINT fk_achievements_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_achievements_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_achievements_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_achievements_student CHECK (CHAR_LENGTH(TRIM(student_name)) >= 2),
    CONSTRAINT chk_achievements_title CHECK (CHAR_LENGTH(TRIM(title)) >= 2),
    CONSTRAINT chk_achievements_featured CHECK (is_featured IN (0, 1)),
    CONSTRAINT chk_achievements_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Home page carousel. Slides auto-play in display_order.
CREATE TABLE hero_slides (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    heading VARCHAR(120) NOT NULL,
    subheading VARCHAR(255) NULL DEFAULT NULL,
    image_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255) NOT NULL,
    cta_label VARCHAR(40) NULL DEFAULT NULL,      -- button text, e.g. Explore courses
    cta_url VARCHAR(255) NULL DEFAULT NULL,       -- site-relative link, e.g. /courses
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_hero_slides_active_order (is_active, display_order),

    CONSTRAINT fk_hero_slides_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_hero_slides_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_hero_slides_heading CHECK (CHAR_LENGTH(TRIM(heading)) >= 2),
    CONSTRAINT chk_hero_slides_alt CHECK (CHAR_LENGTH(TRIM(alt_text)) >= 3),
    -- A call-to-action button needs both its label and its link.
    CONSTRAINT chk_hero_slides_cta CHECK (
        (cta_label IS NULL AND cta_url IS NULL)
        OR (cta_label IS NOT NULL AND cta_url IS NOT NULL)
    ),
    CONSTRAINT chk_hero_slides_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. SITE SETTINGS
-- -----------------------------------------------------------------------------

-- College-wide values shown in the footer and on the Contact page: address,
-- phone, email, map embed URL, office hours and social links. The expected
-- keys are listed in docs/database-design.md.
CREATE TABLE site_settings (
    setting_key VARCHAR(60) NOT NULL,             -- e.g. contact_phone
    setting_value TEXT NOT NULL,
    label VARCHAR(150) NOT NULL,                  -- human-readable name for the admin form
    updated_by INT UNSIGNED NULL DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (setting_key),

    CONSTRAINT fk_site_settings_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_site_settings_key
        CHECK (CAST(setting_key AS BINARY) REGEXP '^[a-z][a-z0-9_]*$')
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Rules the application must enforce (a database constraint cannot):
--   * handled_by, enquiry_notes.created_by and every created_by / updated_by
--     column must point to a user whose role is 'admin'.
--   * Public sign-up always creates role 'user'; never trust a submitted role.
--   * Validate email syntax, 7-15 phone digits, CSRF token, honeypot and a
--     submission cooldown before inserting an enquiry.
--   * Only offer active departments and courses on public pages and forms.
--   * Deactivate (is_active = 0) instead of deleting referenced records.
-- -----------------------------------------------------------------------------
