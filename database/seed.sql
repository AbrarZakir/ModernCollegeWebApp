-- =============================================================================
-- Demonstration data: 4 departments, 12 courses and the site settings.
-- Everything here is fictional ("Greenfield College" is a placeholder).
--
-- Order of setup (see README.md):
--   1. Import database/schema.sql
--   2. Create an admin:  php database/create-admin.php "Name" admin@example.edu
--   3. Import this file. Rows record the admin as created_by, so step 2 must
--      come first; without an admin every INSERT below fails with
--      "Column 'created_by' cannot be null".
-- =============================================================================

USE college_website;
SET NAMES utf8mb4;

SET @admin = (SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id LIMIT 1);

START TRANSACTION;

-- Site settings: footer and Contact details ----------------------------------
INSERT INTO site_settings (setting_key, setting_value, label, updated_by) VALUES
  ('college_name',     'Greenfield College', 'College name', @admin),
  ('contact_address',  '12 University Avenue
Greenfield 40100', 'Postal address', @admin),
  ('contact_phone',    '+1 555 010 2030', 'Main phone (used by the Call button)', @admin),
  ('contact_email',    'info@greenfield.example', 'Main email (used by the Email button)', @admin),
  ('admissions_phone', '+1 555 010 2040', 'Admissions phone', @admin),
  ('admissions_email', 'admissions@greenfield.example', 'Admissions email', @admin),
  ('office_hours',     'Mon-Fri, 9:00-17:00', 'Office hours', @admin),
  ('map_embed_url',    '', 'Google Maps embed URL', @admin),
  ('facebook_url',     '', 'Facebook page', @admin),
  ('instagram_url',    '', 'Instagram page', @admin),
  ('linkedin_url',     '', 'LinkedIn page', @admin),
  ('youtube_url',      '', 'YouTube channel', @admin);

-- Departments ----------------------------------------------------------------
INSERT INTO departments (name, slug, description, office_location, contact_email, created_by) VALUES
  ('Computer Science', 'computer-science',
   'Programming, software engineering, data and artificial intelligence taught in modern computing labs.',
   'Block A, Floor 2', 'cs@greenfield.example', @admin),
  ('Business and Management', 'business-management',
   'Accounting, finance, marketing and leadership with real company projects and internships.',
   'Block C, Floor 1', 'business@greenfield.example', @admin),
  ('Engineering', 'engineering',
   'Electrical, civil and mechanical engineering with hands-on workshops and site visits.',
   'Engineering Block', 'engineering@greenfield.example', @admin),
  ('Arts and Humanities', 'arts-humanities',
   'Literature, psychology and design: critical thinking, communication and creativity.',
   'Block B, Floor 3', 'arts@greenfield.example', @admin);

SET @cs   = (SELECT id FROM departments WHERE slug = 'computer-science');
SET @bus  = (SELECT id FROM departments WHERE slug = 'business-management');
SET @eng  = (SELECT id FROM departments WHERE slug = 'engineering');
SET @arts = (SELECT id FROM departments WHERE slug = 'arts-humanities');

-- Fictional faculty profiles -------------------------------------------------
INSERT INTO faculty
  (department_id, full_name, designation, qualifications, specialization, bio, email, created_by)
VALUES
  (@cs, 'Dr. Amina Rahman', 'Associate Professor', 'PhD in Computer Science',
   'Software engineering and databases', 'Amina teaches database design and supervises student software projects.',
   'amina.rahman@greenfield.example', @admin),
  (@bus, 'Nadia Sen', 'Lecturer', 'MBA in Marketing',
   'Consumer research and digital marketing', 'Nadia uses case studies and local business projects in her courses.',
   'nadia.sen@greenfield.example', @admin),
  (@eng, 'Dr. Omar Karim', 'Senior Lecturer', 'PhD in Electrical Engineering',
   'Power systems and renewable energy', 'Omar leads practical sessions on energy systems and circuit design.',
   'omar.karim@greenfield.example', @admin),
  (@arts, 'Maya Das', 'Lecturer', 'MA in Visual Communication',
   'Typography and editorial design', 'Maya teaches visual communication through studio projects.',
   'maya.das@greenfield.example', @admin);

-- Courses --------------------------------------------------------------------
-- Columns: department, name, slug, level, short description, description,
-- months, award, eligibility, study areas (one per line), careers (one per
-- line), fee, fee basis, currency, intake, featured, created_by
INSERT INTO courses
  (department_id, name, slug, level, short_description, description, duration_months, qualification,
   eligibility, study_areas, career_paths, tuition_fee, fee_basis, currency_code, seat_capacity,
   is_featured, created_by)
VALUES
  (@cs, 'BSc Computer Science', 'bsc-computer-science', 'undergraduate',
   'Build strong foundations in programming, algorithms, databases and computer systems.',
   'A four-year degree covering the theory and practice of computing. You will write software in several languages, design databases, study how operating systems and networks work, and finish with a final-year project for a real client.',
   48, 'Bachelor of Science',
   'Higher secondary certificate (or equivalent) with mathematics, minimum 60% overall.',
   'Programming in Python and Java
Data structures and algorithms
Databases and SQL
Computer networks
Operating systems
Final-year software project',
   'Software developer
Database administrator
Systems analyst
IT consultant',
   1200.00, 'semester', 'USD', 120, 1, @admin),

  (@cs, 'BSc Software Engineering', 'bsc-software-engineering', 'undergraduate',
   'Learn to design, test and deliver reliable software as part of a team.',
   'Focuses on the full software life cycle: requirements, design, testing, deployment and maintenance. Team projects every year mirror how professional software teams work.',
   48, 'Bachelor of Science',
   'Higher secondary certificate (or equivalent) with mathematics, minimum 60% overall.',
   'Software design and architecture
Web and mobile development
Software testing and quality
Agile project management
Cloud deployment',
   'Software engineer
Quality assurance engineer
Web developer
DevOps engineer',
   1200.00, 'semester', 'USD', 80, 0, @admin),

  (@cs, 'MSc Data Science', 'msc-data-science', 'postgraduate',
   'Turn data into decisions with statistics, machine learning and data engineering.',
   'An advanced programme for graduates who want to specialise in data. Covers statistical modelling, machine learning, big-data tools and data ethics, ending with an industry-linked dissertation.',
   24, 'Master of Science',
   'Bachelor''s degree in computing, mathematics, engineering or a related field.',
   'Statistical modelling
Machine learning
Data engineering and pipelines
Data visualisation
Research dissertation',
   'Data scientist
Machine learning engineer
Data analyst
Business intelligence developer',
   1800.00, 'semester', 'USD', 40, 1, @admin),

  (@bus, 'Bachelor of Business Administration', 'bachelor-business-administration', 'undergraduate',
   'A broad business degree covering management, marketing, finance and entrepreneurship.',
   'Develops the knowledge and leadership skills needed to run organisations. Includes case studies, a business plan competition and a supervised internship in the final year.',
   48, 'Bachelor of Business Administration',
   'Higher secondary certificate (or equivalent), minimum 50% overall.',
   'Principles of management
Marketing
Financial accounting
Business law
Entrepreneurship
Internship',
   'Business analyst
Marketing executive
Operations manager
Entrepreneur',
   1000.00, 'semester', 'USD', 150, 1, @admin),

  (@bus, 'Diploma in Accounting and Finance', 'diploma-accounting-finance', 'diploma',
   'A practical one-year diploma in bookkeeping, accounting software and financial reporting.',
   'Designed for school leavers and working adults who want a fast route into accounting roles. Classes use industry accounting software and real-world case material.',
   12, 'Diploma',
   'Secondary school certificate (or equivalent).',
   'Bookkeeping
Accounting software
Financial statements
Taxation basics',
   'Accounts assistant
Bookkeeper
Payroll officer',
   NULL, NULL, NULL, 60, 0, @admin),

  (@bus, 'Master of Business Administration', 'master-business-administration', 'postgraduate',
   'Strategic leadership, finance and decision making for current and future managers.',
   'An MBA with evening classes for working professionals. Combines core business disciplines with leadership development and a consulting project for a partner organisation.',
   24, 'Master of Business Administration',
   'Bachelor''s degree in any subject; two years of work experience preferred.',
   'Strategic management
Corporate finance
Leadership and organisational behaviour
Marketing strategy
Consulting project',
   'Manager
Management consultant
Project director',
   2000.00, 'semester', 'USD', 50, 0, @admin),

  (@eng, 'BEng Electrical Engineering', 'beng-electrical-engineering', 'undergraduate',
   'Power systems, electronics and control, taught through labs and design projects.',
   'Covers circuits, electronics, power generation and distribution, and control systems. Laboratory work runs alongside every module, and the final year includes a design project.',
   48, 'Bachelor of Engineering',
   'Higher secondary certificate (or equivalent) with mathematics and physics, minimum 60% overall.',
   'Circuit analysis
Electronics
Power systems
Control engineering
Renewable energy',
   'Electrical engineer
Power systems engineer
Electronics designer',
   NULL, NULL, NULL, 90, 0, @admin),

  (@eng, 'BEng Civil Engineering', 'beng-civil-engineering', 'undergraduate',
   'Design the structures, roads and water systems that communities rely on.',
   'Covers structural analysis, materials, surveying, geotechnics and water engineering. Site visits and a surveying camp give practical experience from the first year.',
   48, 'Bachelor of Engineering',
   'Higher secondary certificate (or equivalent) with mathematics and physics, minimum 60% overall.',
   'Structural analysis
Construction materials
Surveying
Geotechnical engineering
Water resources',
   'Civil engineer
Structural engineer
Site engineer
Urban planner',
   1300.00, 'semester', 'USD', 90, 1, @admin),

  (@eng, 'Diploma in Mechanical Technology', 'diploma-mechanical-technology', 'diploma',
   'Hands-on training in machining, maintenance and technical drawing.',
   'A two-year workshop-based diploma preparing technicians for manufacturing and maintenance roles.',
   24, 'Diploma',
   'Secondary school certificate (or equivalent) with mathematics and science.',
   'Workshop technology
Technical drawing and CAD
Machine maintenance
Industrial safety',
   'Mechanical technician
Maintenance technician
CAD operator',
   NULL, NULL, NULL, 60, 0, @admin),

  (@arts, 'BA English Literature', 'ba-english-literature', 'undergraduate',
   'Read widely, write clearly and think critically about literature and culture.',
   'Explores poetry, drama and fiction from many periods and places, alongside creative and academic writing.',
   36, 'Bachelor of Arts',
   'Higher secondary certificate (or equivalent), minimum 50% overall.',
   'Poetry and drama
The novel
Creative writing
Literary theory',
   'Writer or editor
Teacher
Content strategist
Communications officer',
   NULL, NULL, NULL, 70, 0, @admin),

  (@arts, 'BA Psychology', 'ba-psychology', 'undergraduate',
   'Understand how people think, feel and behave, from the brain to society.',
   'Introduces the main areas of psychology with a strong focus on research methods and statistics, and offers optional placements in schools and community organisations.',
   36, 'Bachelor of Arts',
   'Higher secondary certificate (or equivalent), minimum 55% overall.',
   'Developmental psychology
Social psychology
Cognitive psychology
Research methods and statistics',
   'Counselling assistant
Human resources officer
Researcher
Further study in clinical psychology',
   900.00, 'semester', 'USD', 80, 1, @admin),

  (@arts, 'Diploma in Graphic Design', 'diploma-graphic-design', 'diploma',
   'Learn layout, typography and digital design tools in one year.',
   'A practical diploma in visual communication. Students build a portfolio of print and digital work using industry-standard design software.',
   12, 'Diploma',
   'Secondary school certificate (or equivalent). A portfolio is welcome but not required.',
   'Design principles
Typography
Digital illustration
Portfolio development',
   'Graphic designer
Social media designer
Junior art director',
   NULL, NULL, NULL, 40, 0, @admin);

COMMIT;
