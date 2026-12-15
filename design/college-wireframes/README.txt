COLLEGE WEBSITE — WIREFRAME HANDOFF
===================================

This first design draft follows the expanded 10-table college website plan
provided in this chat, including a single-role administrator panel.

SCHEMA UPDATE (December 2026) — READ FIRST
The current database supports two roles. See docs/database-design.md for
the current schema. The boards in this pack predate that change:
  - Accounts: one `users` table with role = admin or user. A "user" is a
    student who signs up. Admin screens are unchanged; admins now sign in
    through the same users table.
  - Screens still to be drawn for students: Sign up, Sign in (shared with
    admins, redirected by role), Forgot / reset password, My enquiries
    (list with reference number and status), and My profile.
  - The admission enquiry form stays open to guests. When a student is
    signed in, prefill name, email and phone from their profile.
  - The enquiry confirmation screen should show the reference number,
    e.g. ENQ-2026-7K3F9Q.
  - Enquiry details: replace the single private note with a follow-up
    history (each note and status change, with admin name and time).
  - New admin areas: Hero slides (home carousel) and Site settings
    (address, phone, email, map, office hours, social links).
  - Course editor: add Level (diploma / undergraduate / postgraduate).

WHAT IS INCLUDED

22 desktop screens at 1440 px wide:
  01 Home
  02 Course catalog
  03 Course details
  04 Departments
  05 Department details
  06 Faculty directory
  07 News listing
  08 News article
  09 Event listing
  10 Event details
  11 Campus gallery
  12 Achievements
  13 Testimonials
  14 Admission enquiry
  15 Enquiry confirmation
  16 Administrator login
  17 Administrator dashboard
  18 Enquiry list
  19 Enquiry details and follow-up
  20 Course management list
  21 Course editor
  22 News editor

5 mobile layouts at 390 px wide:
  Home, course catalog, course details, admission enquiry, admin enquiry list.

2 system boards:
  Component kit: typography, actions, fields, statuses, validation and confirmation.
  Navigation map: visitor and administrator journeys.

The screen-index.json file lists all 29 boards and their dimensions.
Open index.html locally to browse the set. Images in previews/ are for review.
Import SVG files from desktop/, mobile/ and system/ for vector editing.

EASIEST ROUTE INTO FIGMA — SVG

1. Extract college-wireframes-figma.zip.
2. Open a Figma Design file and go to its canvas.
3. Drag the individual .svg files from desktop/, mobile/ and system/ onto
   that canvas. Start with 01-home.svg if you want to review one screen first.
4. Arrange the imported groups and rename them as needed.

SVG import produces vector layers. Depending on Figma's text conversion,
some text may become vector shapes. Use the optional native-layer route
below if you need all copy to remain editable text.

These SVGs are not a native .fig file. Auto Layout, reusable Figma component
instances and prototype interactions are not embedded in the SVG files.

OPTIONAL ROUTE — NATIVE FIGMA TEXT AND FRAMES

The figma-importer/code.js file creates the same 29 boards using native Figma
frames, text, rectangles and lines. Arial Regular and Bold are used.

1. In the Figma desktop app, create a local development plugin using
   Plugins > Development > New plugin. Choose a simple plugin that runs once.
   Menu names can vary by Figma version.
2. Save the generated plugin folder. Retain Figma's assigned plugin ID.
3. Replace the generated code.js with the provided figma-importer/code.js.
4. Match your generated manifest settings to manifest-template.json, keeping
   YOUR Figma-assigned ID. Do not use the placeholder ID from the template.
5. Run your development plugin from the Plugins menu.

The importer creates a NEW page named "College / Wireframes" and adds all
29 boards. Re-running it creates another page. It makes no network requests.
This route creates native editable text, but does not create Auto Layout,
component instances or prototype connections. It has been checked locally
for syntax and data consistency; it has not been run in your Figma account.

DESIGN DIRECTION

- Grayscale, restrained borders and image placeholders keep focus on layout.
- Desktop canvas: 1440 px; public content width: 1200 px; side margins: 120 px.
- Mobile canvas: 390 px; content width: 350 px; side margins: 20 px.
- Spacing uses an 8 px base with 16 / 24 / 32 / 48 px intervals.
- Desktop navigation: Home, Academics, Campus, News & events, Contact,
  and a prominent Admission enquiry button.
- Academics menu: Courses, Departments, Faculty.
- Campus menu: Gallery, Achievements, Testimonials.
- Contact links go to college contact information in the footer and enquiry page.
- Mobile navigation collapses into a Menu; page content becomes one column.
- Desktop admin sidebar becomes a menu on mobile. Enquiry tables become cards.
- The light/dark control is reserved in the desktop utility bar. This pack
  contains the grayscale light layout; a separate dark layout is not included.

MAIN JOURNEYS

Visitor:
  Home > Course catalog > Course details > Admission enquiry > Confirmation.
  Department listing > Department details > Related courses and faculty.
  News / Events > Article / Event details.
  Gallery > Category filter > Full image lightbox.

Administrator:
  Sign in > Dashboard > Enquiry list > Enquiry details > Save changes.
  Enquiry follow-up: New > Contacted > Closed.
  Content management: List > Add / edit > Save > Confirmation.

STATES AND BEHAVIOR TO PRESERVE DURING IMPLEMENTATION

- Course catalog: search, department filter, sort and pagination.
  Empty results: "No courses found" and a clear-filters action.
- Admission form: fields marked * are required. Message is optional.
  Course selection starts disabled until a department is selected.
  Changing department clears the old course selection. Entering from a
  course page preselects that course and its department.
- Validation: preserve entered values; explain errors beside their fields;
  focus the first invalid field. Show a sending state and prevent duplicate
  clicks while the request is in progress. Retain values if submission fails.
- Successful submission shows the dedicated confirmation screen.
  No promise of a particular response time is made.
- An enquiry is not an application, confirmed enrollment or seat reservation.
  Advertised intake capacity must not be presented as live available seats.
- Admin login: show a general sign-in error without exposing account details.
- Admin save: show confirmation after success; retain the form on error.
- Enquiry details and internal notes are private to authenticated staff.
- Referenced departments and courses are deactivated rather than deleted.
- Unneeded gallery records may be removed after confirmation.
- Events: Upcoming / Past is based on dates; cancelled events use a clear
  label. This version does not have event registration.
- Gallery lightbox: show selected image, caption, previous/next and close;
  support keyboard navigation and return focus to the selected thumbnail.
- Image fields select existing project images; file uploads are outside scope.
- Students may sign up for an account (role 'user'). There is no public
  administrator registration; admins are created by another admin.

REUSABLE ADMIN PATTERNS

The course list/editor and news editor define reusable management layouts.
Separate drawings for every content area are not included in this draft.
Apply those patterns using the fields from the expanded plan:

Departments: identity, introduction, image, office, email, active flag.
Faculty: department, identity, designation, qualifications, specialization,
         biography, email, portrait, order, visibility.
Events: identity, description, venue, start/end, image, publication status.
Gallery: image selection, title, alt text, caption, category, order, visibility.
Testimonials: student, optional course, graduation year, quote, photo,
              featured flag and visibility.
Achievements: student, optional department, title, description, date, image,
              featured flag and visibility.

The admin form labels align with the expanded schema. Database-only fields
such as IDs, password hashes and timestamps are not public form inputs.

PLACEHOLDERS AND LIMITS

"COLLEGE" is a placeholder identity. Replace it with the actual college name.
Bracketed values are placeholders; Demo Student records are fictional.
The wireframes describe layout, not a functioning admissions service.
There are no live database connections or submissions in this package.
Only five key mobile layouts are included; other pages reuse those responsive
patterns. The pack includes visual field states and a navigation map, but it
is not a clickable Figma prototype. Native text import requires running the
optional importer in Figma and checking the result there.

VERIFICATION

The generator checks every layer against its canvas bounds. Text intersections
are checked separately. SVG files are parsed as XML. Representative page
previews are rendered and inspected. The importer is checked for JavaScript
syntax and exercised with a local Figma API mock; actual Figma import remains
to be verified in your account.

To regenerate the pack on this Mac:
  python3 scripts/generate-wireframes.py

IMPORT REFERENCES

Figma: Add images and videos to designs (SVGs become vector layers)
https://help.figma.com/hc/en-us/articles/360040028034-Add-images-and-videos-to-designs

Figma: Copy assets between design tools
https://help.figma.com/hc/en-us/articles/360040030374-Copy-assets-between-design-tools

Figma: Plugin manifest (Figma assigns plugin IDs)
https://developers.figma.com/docs/plugins/manifest/
