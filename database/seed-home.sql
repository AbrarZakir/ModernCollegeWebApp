-- =============================================================================
-- Demonstration content for the home page: hero slides, news, events and
-- student testimonials. Everything here is fictional.
--
-- Import AFTER seed.sql (it needs an admin and the demo courses). Safe for a
-- database that already has seed.sql: it only adds rows to tables seed.sql
-- leaves empty. Event dates are relative to the import time, so the events
-- are always upcoming when you load them.
-- =============================================================================

USE college_website;
SET NAMES utf8mb4;

SET @admin = (SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id LIMIT 1);

START TRANSACTION;

-- Hero carousel (images live in public/assets/img/) --------------------------
INSERT INTO hero_slides (heading, subheading, image_path, alt_text, cta_label, cta_url, display_order, created_by) VALUES
  ('A campus built for learning', 'Modern teaching spaces at the heart of Greenfield.',
   'assets/img/hero-campus.svg', 'The main college building with columns and a central entrance', NULL, NULL, 1, @admin),
  ('A library that never sleeps', 'Quiet study rooms, group spaces and digital resources.',
   'assets/img/hero-library.svg', 'Library shelves full of books beside a reading table', NULL, NULL, 2, @admin),
  ('Learn by doing', 'Science and engineering labs used from your first term.',
   'assets/img/hero-lab.svg', 'A laboratory bench with glassware and a microscope', NULL, NULL, 3, @admin);

-- News -----------------------------------------------------------------------
INSERT INTO news (title, slug, excerpt, body, status, published_at, created_by) VALUES
  ('Admissions information for the next intake', 'admissions-next-intake',
   'Applications for the next intake are open. Here is what you need and when.',
   'Applications for the next intake are now open across all departments. Prepare your certificates and send an admission enquiry if you have questions about eligibility or fees.',
   'published', UTC_TIMESTAMP() - INTERVAL 3 DAY, @admin),
  ('New data science lab opens', 'new-data-science-lab',
   'Students now have a dedicated lab with high-performance workstations.',
   'The Computer Science department has opened a new data science lab with 40 workstations for machine learning and data engineering coursework.',
   'published', UTC_TIMESTAMP() - INTERVAL 12 DAY, @admin);

-- Events (always in the future at import time) -------------------------------
INSERT INTO events (title, slug, description, venue, starts_at, ends_at, status, created_by) VALUES
  ('Meet our departments: campus open day', 'campus-open-day',
   'Tour the campus, visit the labs and talk to lecturers from every department.',
   'Main campus', UTC_TIMESTAMP() + INTERVAL 14 DAY, UTC_TIMESTAMP() + INTERVAL 14 DAY + INTERVAL 6 HOUR, 'published', @admin),
  ('Careers in engineering talk', 'careers-in-engineering',
   'Graduates and industry partners share how they started their engineering careers.',
   'Engineering Block, Hall 2', UTC_TIMESTAMP() + INTERVAL 30 DAY, UTC_TIMESTAMP() + INTERVAL 30 DAY + INTERVAL 2 HOUR, 'published', @admin);

-- Testimonials -----------------------------------------------------------------
INSERT INTO testimonials (course_id, student_name, graduation_year, quote, display_order, is_featured, created_by) VALUES
  ((SELECT id FROM courses WHERE slug = 'bsc-computer-science'), 'Demo Student A', 2025,
   'The final-year project put me in front of a real client. That experience got me my first developer job.', 1, 1, @admin),
  ((SELECT id FROM courses WHERE slug = 'bachelor-business-administration'), 'Demo Student B', 2024,
   'Small classes and lecturers who know your name. I always felt supported, from the first week to graduation.', 2, 1, @admin),
  ((SELECT id FROM courses WHERE slug = 'ba-psychology'), 'Demo Student C', 2025,
   'The research methods modules were tough, but they taught me how to think. I use them every day at work.', 3, 0, @admin);

COMMIT;
