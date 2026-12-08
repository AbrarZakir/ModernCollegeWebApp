"""Build grayscale wireframes as SVG, PNG previews, and native Figma layers."""
from pathlib import Path
import json
import math
import zipfile
from html import escape
from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'design' / 'wireframes'
FONT = '/System/Library/Fonts/Supplemental/Arial.ttf'
BOLD = '/System/Library/Fonts/Supplemental/Arial Bold.ttf'
INK, MUTED, LINE, SOFT, WHITE = '#202020', '#666666', '#C8C8C8', '#F2F2F2', '#FFFFFF'
BOARDS = []


def font(size, bold=False):
    return ImageFont.truetype(BOLD if bold else FONT, size)


def width(text, size=16, bold=False):
    return font(size, bold).getlength(text)


class Board:
    def __init__(self, slug, title, w=1440, h=1100, category='Public'):
        self.slug, self.title, self.w, self.h, self.category = slug, title, w, h, category
        self.nodes = []
        BOARDS.append(self)

    def box(self, x, y, w, h, fill=WHITE, stroke=LINE, radius=0, name='Container'):
        self.nodes.append(dict(type='rect', x=x, y=y, w=w, h=h, fill=fill,
                               stroke=stroke, radius=radius, name=name))

    def text(self, x, y, text, size=16, bold=False, fill=INK, name=None):
        text = str(text).replace('▾', 'v')
        self.nodes.append(dict(type='text', x=x, y=y, text=str(text), size=size,
                               bold=bold, fill=fill, name=name or str(text)))

    def para(self, x, y, text, maxw, size=16, fill=MUTED, bold=False, leading=None):
        leading = leading or int(size * 1.5)
        lines, current = [], ''
        for word in text.split():
            test = (current + ' ' + word).strip()
            if width(test, size, bold) > maxw and current:
                lines.append(current)
                current = word
            else:
                current = test
        if current:
            lines.append(current)
        for i, line in enumerate(lines):
            self.text(x, y + i * leading, line, size, bold, fill)
        return len(lines) * leading

    def rule(self, x, y, w):
        self.box(x, y, w, 1, LINE, None, name='Divider')

    def button(self, x, y, label, w=None, primary=False, h=44):
        w = w or math.ceil(width(label, 15, True) + 36)
        self.box(x, y, w, h, INK if primary else WHITE, INK if primary else LINE,
                 4, 'Button / ' + label)
        self.text(x + (w - width(label, 15, True)) / 2, y + (h - 18) / 2,
                  label, 15, True, WHITE if primary else INK)
        return w

    def image(self, x, y, w, h, label='Image placeholder'):
        self.box(x, y, w, h, SOFT, LINE, 0, label)
        # The two diagonals identify image placeholders without introducing assets.
        self.nodes.append(dict(type='line', x=x, y=y, x2=x+w, y2=y+h, fill=LINE, name='Image diagonal'))
        self.nodes.append(dict(type='line', x=x+w, y=y, x2=x, y2=y+h, fill=LINE, name='Image diagonal'))
        tw = width(label, 13)
        self.box(x + (w-tw)/2 - 10, y+h/2-15, tw+20, 30, SOFT, None, name='Image label background')
        self.text(x + (w-tw)/2, y+h/2-8, label, 13, fill=MUTED)

    def field(self, x, y, label, value, w, multiline=False, error=None):
        self.text(x, y, label, 14, True)
        h = 100 if multiline else 48
        select = '▾' in value
        disabled = value.startswith('Select department first')
        self.box(x, y+26, w, h, SOFT if disabled else WHITE, INK if error else LINE, 4, 'Field / '+label)
        self.para(x+14, y+41, value.replace('▾', '').strip(), w-(58 if select else 30), 15, MUTED)
        if select:
            for x1, y1, x2, y2 in [(x+w-30,y+47,x+w-24,y+53),(x+w-24,y+53,x+w-18,y+47)]:
                self.nodes.append(dict(type='line',x=x1,y=y1,x2=x2,y2=y2,fill=MUTED,name='Select chevron'))
        if error:
            self.text(x, y+26+h+8, error, 12, fill=INK)
        return h + 48 + (20 if error else 0)

    def badge(self, x, y, text, dark=False):
        w = math.ceil(width(text, 12, True)+20)
        self.box(x, y, w, 26, INK if dark else SOFT, None, 13, 'Status / '+text)
        self.text(x+10, y+6, text, 12, True, WHITE if dark else INK)

    def header(self, active='Home'):
        self.box(0, 0, self.w, 32, SOFT, None, name='Utility bar')
        self.text(120, 9, 'Admissions & college information', 12)
        self.text(1120, 9, 'Contact   |   Light / Dark', 12)
        self.text(120, 61, 'COLLEGE', 24, True)
        items = [('Home', 390), ('Academics', 478), ('Campus', 602), ('News & events', 706), ('Contact', 866)]
        for label, x in items:
            self.text(x, 66, label, 15, label == active)
        self.button(1134, 50, 'Admission enquiry', 186, True)
        self.rule(0, 112, self.w)

    def footer(self, y):
        self.box(0, y, self.w, self.h-y, SOFT, None, name='Footer')
        self.text(120, y+30, 'COLLEGE', 21, True)
        self.para(120, y+69, 'A place to learn, explore and build your future.', 320, 15)
        self.text(540, y+32, 'Explore', 16, True)
        self.text(540, y+69, 'Courses   Departments   Faculty', 14)
        self.text(540, y+99, 'Gallery   News   Events', 14)
        self.text(980, y+32, 'Get in touch', 16, True)
        self.text(980, y+69, '[College email]', 14)
        self.text(980, y+99, '[Phone]  |  [Campus address]', 14)
        self.rule(120, y+145, 1200)
        self.text(120, y+165, '© College website   ·   Privacy', 12, fill=MUTED)

    def heading(self, title, description, crumb='Home / Academics'):
        self.text(120, 144, crumb, 13, fill=MUTED)
        self.text(120, 184, title, 36, True)
        self.para(120, 238, description, 1100, 17)

    def admin(self, active, title, sub):
        self.box(0, 0, 248, self.h, SOFT, None, name='Admin sidebar')
        self.text(28, 30, 'COLLEGE / ADMIN', 19, True)
        items = ['Dashboard', 'Departments', 'Courses', 'Faculty', 'Admission enquiries',
                 'News', 'Events', 'Gallery', 'Testimonials', 'Achievements']
        for i, label in enumerate(items):
            y = 118 + i*48
            if label == active:
                self.box(16, y-10, 216, 42, INK, None, 4, 'Active navigation')
            self.text(30, y, label, 15, label == active, WHITE if label == active else INK)
        self.text(30, self.h-88, 'View public website', 14)
        self.text(30, self.h-50, 'Log out', 14)
        self.text(288, 28, 'Administration', 14, fill=MUTED)
        self.text(1212, 28, 'Administrator', 14)
        self.rule(248, 76, 1192)
        self.text(288, 112, title, 32, True)
        self.text(288, 162, sub, 15, fill=MUTED)

    def table(self, x, y, widths, headers, rows):
        total = sum(widths)
        self.box(x, y, total, 46, SOFT, None, name='Table header')
        xx = x
        for w, head in zip(widths, headers):
            self.text(xx+14, y+15, head, 13, True)
            xx += w
        for i, row in enumerate(rows):
            yy, xx = y+46+i*64, x
            for w, item in zip(widths, row):
                self.text(xx+14, yy+23, item, 13)
                xx += w
            self.rule(x, yy+63, total)

    def mobile_header(self):
        self.text(20, 26, 'COLLEGE', 21, True)
        self.text(280, 31, 'Menu', 15, True)
        for yy in [31, 38, 45]:
            self.box(342, yy, 22, 2, INK, None, name='Menu icon')
        self.rule(0, 78, self.w)

    def mobile_footer(self, y):
        self.box(0, y, self.w, self.h-y, SOFT, None, name='Mobile footer')
        self.text(20, y+24, 'COLLEGE', 20, True)
        self.text(20, y+63, 'Contact  ·  Courses  ·  Campus', 14)
        self.text(20, y+95, '[Email]  |  [Phone]', 14)
        self.text(20, y+130, '© College website', 12, fill=MUTED)


def course_card(b, x, y, w, name, department, image=True):
    h = 314 if image else 196
    b.box(x, y, w, h, WHITE, LINE, 6, 'Course card / '+name)
    offset = 18
    if image:
        b.image(x, y, w, 132, 'Course image')
        offset = 150
    b.text(x+18, y+offset, department.upper(), 11, True, MUTED)
    b.text(x+18, y+offset+25, name, 20, True)
    b.text(x+18, y+offset+61, '4 years  ·  Undergraduate', 14, fill=MUTED)
    b.button(x+18, y+offset+99, 'View course', w-36)


def home():
    b = Board('01-home', 'Home', h=2380)
    b.header()
    b.box(0, 113, 1440, 475, SOFT, None, name='Hero section')
    b.badge(120, 163, 'ADMISSIONS OPEN')
    b.text(120, 218, 'Your next chapter', 48, True)
    b.text(120, 276, 'starts here.', 48, True)
    b.para(120, 354, 'Explore our academic programs, meet our faculty and discover life on campus.', 500, 18)
    b.button(120, 440, 'Explore courses', 178, True)
    b.button(314, 440, 'Admission enquiry', 192)
    b.image(784, 151, 536, 354, 'Campus hero image / slide')
    b.text(794, 540, '01 / 03', 13, fill=MUTED)
    b.text(1242, 540, 'Prev   Next', 13)
    b.text(120, 642, 'Learn with purpose.', 30, True)
    b.para(740, 642, 'A short introduction to the college, its academic mission, learning environment and student support.', 580, 18)
    b.rule(120, 760, 1200)
    b.text(120, 808, 'Find your program', 30, True)
    b.text(120, 854, 'Explore a course that matches your interests.', 17, fill=MUTED)
    b.button(1174, 809, 'All courses', 146)
    for i, (name, dep) in enumerate([('Computer Science', 'Science & technology'), ('Business Administration', 'Business studies'), ('English', 'Arts & humanities')]):
        course_card(b, 120+i*412, 906, 376, name, dep)
    b.text(120, 1280, 'Life beyond the classroom', 30, True)
    b.image(120, 1340, 580, 246, 'Campus gallery preview')
    b.text(744, 1350, 'Discover our campus', 25, True)
    b.para(744, 1400, 'Explore our library, laboratories, shared spaces and student activities.', 520, 18)
    b.button(744, 1490, 'View gallery', 154)
    b.text(120, 1650, 'Latest news', 27, True)
    b.text(752, 1650, 'Upcoming events', 27, True)
    for x, title, info in [(120, 'Admissions information for the next intake', 'College news · [Publish date]'), (752, 'Meet our departments: campus open day', '[Event date] · Main campus')]:
        b.rule(x, 1700, 568)
        b.text(x, 1724, info, 14, fill=MUTED)
        b.para(x, 1760, title, 520, 22, INK, True)
        b.text(x, 1840, 'Read more  →', 15, True)
    b.box(120, 1920, 1200, 190, SOFT, None, 6, 'Student stories')
    b.text(152, 1952, 'Student voices & achievements', 24, True)
    b.para(152, 2000, '“[A short student testimonial about learning and campus life.]”', 760, 19, INK)
    b.button(1060, 2000, 'Explore stories', 224)
    b.footer(2180)


def catalog():
    b = Board('02-course-catalog', 'Course catalog', h=1330)
    b.header('Academics')
    b.heading('Find your course', 'Browse programs and compare the essentials before you enquire.')
    b.field(120, 306, 'Search courses', 'Search by course name', 680)
    b.field(824, 306, 'Department', 'All departments  ▾', 300)
    b.button(1144, 332, 'Search', 176, True, 48)
    b.text(120, 425, '12 courses', 15, True)
    b.text(1070, 425, 'Sort: Course name A–Z', 14)
    names = [('Computer Science', 'Science & technology'), ('Business Administration', 'Business studies'), ('English', 'Arts & humanities'), ('Mathematics', 'Science & technology'), ('Accounting', 'Business studies'), ('Economics', 'Social sciences')]
    for i, (name, dep) in enumerate(names):
        course_card(b, 120+(i%3)*412, 470+(i//3)*234, 376, name, dep, False)
    b.button(520, 1000, 'Previous', 120)
    b.button(652, 1000, '1', 44, True)
    b.button(708, 1000, '2', 44)
    b.button(764, 1000, 'Next', 120)
    b.footer(1130)


def course_detail():
    b = Board('03-course-details', 'Course details', h=1510)
    b.header('Academics')
    b.heading('Computer Science', 'Build a foundation in computing, problem solving and software development.', 'Home / Courses / Computer Science')
    b.badge(120, 298, 'SCIENCE & TECHNOLOGY')
    b.image(120, 354, 748, 310, 'Course / learning environment image')
    b.box(916, 354, 404, 570, WHITE, LINE, 6, 'Course summary')
    b.text(944, 384, 'At a glance', 25, True)
    pairs = [('Duration', '4 years'), ('Qualification', 'Bachelor degree'), ('Tuition fee', '[Amount] / [Fee basis]'), ('Advertised intake', '[Capacity] students'), ('Eligibility', '[Entry requirements]')]
    for i, (k, v) in enumerate(pairs):
        b.text(944, 440+i*70, k, 13, fill=MUTED)
        b.text(944, 464+i*70, v, 16, True)
    b.button(944, 834, 'Enquire about this course', 348, True)
    b.text(120, 714, 'Overview', 26, True)
    b.para(120, 760, '[Course overview describing the program, learning approach and academic focus.]', 748, 18)
    b.text(120, 856, 'What you will study', 26, True)
    b.para(120, 906, '• Programming and software development\n• Data, systems and computing fundamentals', 720, 18)
    b.text(120, 1000, 'Career pathways', 26, True)
    b.para(120, 1050, '[Examples of career directions and opportunities for further study.]', 748, 18)
    b.rule(120, 1160, 1200)
    b.text(120, 1200, 'Have questions about this program?', 24, True)
    b.button(1080, 1194, 'Admission enquiry', 240, True)
    b.footer(1310)


def departments():
    b = Board('04-departments', 'Departments', h=1200)
    b.header('Academics')
    b.heading('Our departments', 'Discover the people and programs behind each academic area.', 'Home / Departments')
    names = ['Science & Technology', 'Business Studies', 'Arts & Humanities', 'Social Sciences']
    for i, name in enumerate(names):
        x, y = 120+(i%2)*620, 320+(i//2)*310
        b.box(x, y, 580, 270, WHITE, LINE, 6, 'Department card')
        b.image(x+20, y+20, 160, 154, 'Department image')
        b.text(x+204, y+32, name, 23, True)
        b.para(x+204, y+82, '[Brief department introduction and areas of study.]', 336, 16)
        b.text(x+204, y+168, 'Explore courses and faculty', 14, fill=MUTED)
        b.button(x+204, y+204, 'View department', 346)
    b.footer(1000)


def department_detail():
    b = Board('05-department-details', 'Department details', h=1580)
    b.header('Academics')
    b.heading('Science & Technology', 'Explore our courses, research interests and teaching community.', 'Home / Departments / Science & Technology')
    b.image(120, 320, 580, 300, 'Department image')
    b.text(748, 330, 'About the department', 27, True)
    b.para(748, 380, '[Department introduction, learning facilities and academic strengths.]', 548, 18)
    b.text(748, 500, 'Office: [Location]', 16)
    b.text(748, 538, 'Email: [Department contact]', 16)
    b.text(120, 684, 'Courses in this department', 28, True)
    for i, name in enumerate(['Computer Science', 'Mathematics', 'Physics']):
        course_card(b, 120+i*412, 748, 376, name, 'Science & technology', False)
    b.text(120, 1010, 'Meet the faculty', 28, True)
    for i in range(3):
        x = 120+i*412
        b.image(x, 1070, 88, 104, 'Portrait')
        b.text(x+108, 1084, '[Faculty name]', 19, True)
        b.text(x+108, 1118, '[Designation]', 15, fill=MUTED)
        b.text(x+108, 1148, '[Specialization]', 14)
    b.button(120, 1232, 'View faculty directory', 240)
    b.footer(1380)


def faculty():
    b = Board('06-faculty-directory', 'Faculty directory', h=1280)
    b.header('Academics')
    b.heading('Meet our faculty', 'Learn about our academic community and their areas of expertise.', 'Home / Faculty')
    b.field(120, 310, 'Filter by department', 'All departments  ▾', 390)
    b.text(120, 426, '8 faculty members', 15, True)
    for i in range(6):
        x, y = 120+(i%3)*412, 474+(i//3)*264
        b.box(x, y, 376, 228, WHITE, LINE, 6, 'Faculty profile')
        b.image(x+20, y+20, 82, 96, 'Portrait')
        b.text(x+122, y+28, '[Faculty name]', 20, True)
        b.text(x+122, y+64, '[Designation]', 15)
        b.text(x+20, y+142, '[Department] · [Qualifications]', 14, fill=MUTED)
        b.text(x+20, y+174, '[Specialization]', 14)
        b.text(x+20, y+202, '[College email]', 13)
    b.footer(1080)


def editorial_pages():
    for kind in ['News', 'Events']:
        event = kind == 'Events'
        slug = '09-events' if event else '07-news'
        b = Board(slug, kind, h=1370)
        b.header('News & events')
        b.heading('Campus events' if event else 'College news', 'Stay connected with our college community.', 'Home / '+kind)
        b.button(120, 308, 'Upcoming' if event else 'All news', 150, True)
        if event:
            b.button(282, 308, 'Past events', 150)
        else:
            b.field(824, 286, 'Search news', 'Search articles', 496)
        for i in range(6):
            x, y = 120+(i%3)*412, 420+(i//3)*338
            b.box(x, y, 376, 306, WHITE, LINE, 6, kind+' card')
            b.image(x, y, 376, 136, 'Event image' if event else 'Article cover')
            b.text(x+18, y+156, '[Date & time] · [Venue]' if event else '[Published date]', 13, fill=MUTED)
            b.para(x+18, y+188, 'Campus open day' if event else 'Latest college announcement', 336, 21, INK, True)
            b.text(x+18, y+266, 'View event →' if event else 'Read article →', 15, True)
        b.footer(1170)
        b = Board('10-event-details' if event else '08-news-article', 'Event details' if event else 'News article', h=1360)
        b.header('News & events')
        b.heading('Campus open day' if event else 'College announcement title', '[Event date] · [Time] · [Venue]' if event else '[Published date] · College administration', 'Home / '+kind+' / Details')
        b.image(120, 324, 1200, 364, 'Event cover image' if event else 'Article cover image')
        b.text(120, 744, 'About this event' if event else 'Article introduction', 28, True)
        b.para(120, 798, '[Full event description with activities and relevant visitor information.]' if event else '[Article body with clear paragraphs, supporting details and college announcements.]', 790, 18)
        b.para(120, 902, '[Additional content continues here. Use readable paragraph widths and clear section headings.]', 790, 18)
        if event:
            b.box(968, 748, 352, 220, SOFT, None, 6, 'Event information')
            b.text(992, 774, 'Event information', 21, True)
            for i, t in enumerate(['Date: [Event date]', 'Time: [Start] – [End]', 'Venue: [Campus location]']):
                b.text(992, 826+i*38, t, 15)
        else:
            b.text(968, 754, 'More college news', 22, True)
            b.para(968, 808, '[Related published article title]', 330, 18)
        b.button(120, 1054, 'Back to events' if event else 'Back to news', 180)
        b.footer(1160)


def community_pages():
    b = Board('11-campus-gallery', 'Campus gallery', h=1390)
    b.header('Campus')
    b.heading('A glimpse of campus life', 'Explore the places and activities that shape our college.', 'Home / Gallery')
    xx = 120
    for i, title in enumerate(['All photos', 'Campus', 'Classrooms', 'Laboratories', 'Library', 'Activities']):
        xx += b.button(xx, 306, title, primary=i == 0) + 12
    for i, name in enumerate(['Campus', 'Library', 'Laboratory', 'Classroom', 'Student activities', 'Campus gardens']):
        x, y = 120+(i%3)*412, 398+(i//3)*310
        b.image(x, y, 376, 230, name+' photo')
        b.text(x, y+250, '[Photo caption]', 15)
    b.text(120, 1056, 'Select a photograph to open its larger view.', 15, fill=MUTED)
    b.footer(1190)
    for achievement in [True, False]:
        b = Board('12-achievements' if achievement else '13-testimonials', 'Achievements' if achievement else 'Testimonials', h=1200)
        b.header('Campus')
        b.heading('Celebrating student achievements' if achievement else 'In our students’ words', 'Stories from our college community.', 'Home / Student stories')
        for i in range(4):
            x, y = 120+(i%2)*620, 330+(i//2)*290
            b.box(x, y, 580, 252, WHITE, LINE, 6, 'Achievement card' if achievement else 'Testimonial card')
            b.image(x+20, y+20, 104, 104, 'Award photo' if achievement else 'Portrait')
            b.text(x+148, y+30, '[Achievement title]' if achievement else '[Student name]', 23, True)
            b.text(x+148, y+70, '[Student name]' if achievement else '[Course] · Class of [Year]', 15)
            b.text(x+148, y+100, '[Department] · [Date]' if achievement else 'Student testimonial', 14, fill=MUTED)
            b.para(x+20, y+150, '[Short description of the student accomplishment and recognition.]' if achievement else '“[A student’s feedback about teaching, facilities and campus experience.]”', 536, 17, INK)
        b.footer(1000)


def admission():
    b = Board('14-admission-enquiry', 'Admission enquiry', h=1330)
    b.header('')
    b.heading('Let’s talk about your future', 'Send an enquiry and our admissions team will help with your questions.', 'Home / Admission enquiry')
    b.box(120, 316, 360, 470, SOFT, None, 6, 'Admissions help')
    b.text(148, 350, 'Admissions support', 25, True)
    b.para(148, 402, 'Not sure which program suits you? Tell us about your interests and educational background.', 300, 17)
    b.text(148, 530, '[Admissions phone]', 17, True)
    b.text(148, 568, '[Admissions email]', 16)
    b.para(148, 642, 'This form requests information. It does not confirm admission or reserve a place.', 300, 15)
    b.text(536, 320, 'Your information', 25, True)
    b.text(536, 362, 'Fields marked * are required.', 14, fill=MUTED)
    for x, y, label, val, w in [(536,410,'Full name *','Your full name',376),(944,410,'Phone *','Your phone number',376),(536,520,'Email *','you@example.com',784),(536,630,'Preferred department *','Select a department  ▾',376),(944,630,'Course *','Select department first  ▾',376),(536,740,'Previous education *','Your most recent qualification',784)]:
        b.field(x, y, label, val, w)
    b.field(536, 850, 'Message', 'What would you like to know?', 784, True)
    b.para(536, 1000, 'Your contact information will be used to respond to this enquiry.', 780, 14)
    b.button(536, 1046, 'Submit enquiry', 220, True)
    b.footer(1130)
    b = Board('15-enquiry-confirmation', 'Enquiry confirmation', h=940)
    b.header('')
    b.box(320, 238, 800, 388, SOFT, None, 6, 'Confirmation')
    b.badge(368, 278, 'ENQUIRY RECEIVED', True)
    b.text(368, 340, 'Thank you for getting in touch.', 32, True)
    b.para(368, 404, 'Our admissions team will review your enquiry and contact you using the details you provided.', 690, 18, INK)
    b.button(368, 522, 'Explore more courses', 232, True)
    b.button(616, 522, 'Back to home', 180)
    b.footer(740)


def admin_pages():
    b = Board('16-admin-login', 'Admin login', h=1000, category='Admin')
    b.box(0, 0, 1440, 1000, SOFT, None, name='Login background')
    b.text(120, 58, 'COLLEGE', 25, True)
    b.text(1150, 64, '← Public website', 15)
    b.box(460, 180, 520, 590, WHITE, LINE, 8, 'Admin login form')
    b.text(508, 228, 'Administrator sign in', 30, True)
    b.para(508, 280, 'Manage college content and admission enquiries.', 420, 16)
    b.field(508, 358, 'Email address', 'admin@example.com', 424)
    b.field(508, 470, 'Password', '••••••••••••', 424)
    b.button(508, 600, 'Sign in', 424, True, 48)
    b.text(508, 686, 'For authorized college staff.', 14, fill=MUTED)
    b = Board('17-admin-dashboard', 'Admin dashboard', h=1090, category='Admin')
    b.admin('Dashboard', 'Dashboard', 'An overview of college content and admissions activity.')
    for i, (label, value) in enumerate([('Total enquiries','[Total]'), ('Active courses','[Count]'), ('Published news','[Count]'), ('Upcoming events','[Count]')]):
        x = 288+i*280
        b.box(x, 224, 256, 126, WHITE, LINE, 6, label)
        b.text(x+20, 246, label, 14, fill=MUTED)
        b.text(x+20, 283, value, 30, True)
    b.text(288, 398, 'Enquiry follow-up', 23, True)
    for i, status in enumerate(['New', 'Contacted', 'Closed']):
        x=288+i*374
        b.box(x, 450, 348, 82, SOFT, None, 4, 'Enquiry status '+status)
        b.text(x+18, 474, status, 16, True)
        b.text(x+232, 474, '[Count]', 18, True)
    b.text(288, 594, 'Recent admission enquiries', 23, True)
    b.button(1210, 584, 'View all', 190)
    b.table(288, 656, [252,270,190,212,188], ['Student','Course','Status','Received','Action'], [[f'Demo Student {i+1}', 'Computer Science' if i%2==0 else 'English', ['New','Contacted','Closed'][i%3], '[Submission date]', 'View enquiry →'] for i in range(4)])
    b = Board('18-admin-enquiries', 'Enquiry list', h=1090, category='Admin')
    b.admin('Admission enquiries', 'Admission enquiries', 'Review new enquiries and track follow-up.')
    b.field(288, 220, 'Search', 'Student name or email', 470)
    b.field(782, 220, 'Status', 'All statuses  ▾', 230)
    b.field(1036, 220, 'Department', 'All departments  ▾', 364)
    b.field(288, 330, 'Course', 'All courses  ▾', 390)
    b.field(702, 330, 'Submitted from', 'dd / mm / yyyy', 230)
    b.field(956, 330, 'Submitted to', 'dd / mm / yyyy', 230)
    b.button(1210, 356, 'Apply filters', 190, True, 48)
    b.text(288, 466, '[Total] enquiries', 15, True)
    b.table(288, 512, [252,250,210,212,188], ['Student','Course','Status','Received','Action'], [[f'Demo Student {i+1}', 'Computer Science' if i%2==0 else 'English', ['New','Contacted','Closed'][i%3], '[Submission date]', 'View enquiry →'] for i in range(6)])
    b.text(288, 1000, 'Showing [start]–[end] of [total]', 14, fill=MUTED)
    b.button(1140, 978, 'Previous', 122)
    b.button(1278, 978, 'Next', 122)
    b = Board('19-admin-enquiry-details', 'Enquiry details', h=1180, category='Admin')
    b.admin('Admission enquiries', 'Enquiry details', 'Admission enquiries / Demo Student 1')
    b.box(288, 224, 650, 736, WHITE, LINE, 6, 'Student enquiry')
    b.text(316, 252, 'Demo Student 1', 26, True)
    b.badge(826, 252, 'New', True)
    for i, (label, val) in enumerate([('Email', 'student@example.com'), ('Phone', '[Student phone]'), ('Preferred department', 'Science & Technology'), ('Course', 'Computer Science'), ('Previous education', '[Student educational background]')]):
        b.text(316, 326+i*78, label, 13, fill=MUTED)
        b.text(316, 351+i*78, val, 17)
    b.rule(316, 738, 594)
    b.text(316, 770, 'Message', 15, True)
    b.para(316, 812, '[Student question about eligibility, tuition or the admission process.]', 580, 17, INK)
    b.text(316, 914, 'Received: [Submission date & time]', 13, fill=MUTED)
    b.box(966, 224, 434, 736, SOFT, None, 6, 'Staff follow-up')
    b.text(994, 252, 'Staff follow-up', 24, True)
    b.field(994, 314, 'Status', 'New  ▾', 378)
    b.text(994, 420, 'New → Contacted → Closed', 14)
    b.field(994, 478, 'Internal note', '[Private note for college staff]', 378, True)
    b.para(994, 634, 'Internal notes are visible only to administrators.', 370, 14)
    b.text(994, 714, 'Handled by: [Administrator]', 14)
    b.button(994, 796, 'Save changes', 378, True, 48)
    b.button(994, 864, 'Back to enquiries', 378)


def content_admin():
    b = Board('20-admin-content-list', 'Content management / courses', h=1060, category='Admin')
    b.admin('Courses', 'Courses', 'Manage the programs shown in the public course catalog.')
    b.button(1200, 112, 'Add course', 200, True)
    b.field(288, 228, 'Search courses', 'Search by name', 510)
    b.field(822, 228, 'Department', 'All departments  ▾', 308)
    b.field(1154, 228, 'Visibility', 'All  ▾', 246)
    b.table(288, 380, [298,264,150,180,220], ['Course','Department','Featured','Visibility','Actions'], [['Computer Science', 'Science & Technology', 'Yes', 'Active', 'Edit  ·  Deactivate'], ['Business Administration', 'Business Studies', 'Yes', 'Active', 'Edit  ·  Deactivate'], ['English', 'Arts & Humanities', 'No', 'Inactive', 'Edit  ·  Activate'], ['Mathematics', 'Science & Technology', 'No', 'Active', 'Edit  ·  Deactivate']])
    b.text(288, 770, 'Showing [start]–[end] of [total]', 14, fill=MUTED)
    b.button(1140, 748, 'Previous', 122)
    b.button(1278, 748, 'Next', 122)
    b = Board('21-admin-course-editor', 'Course editor', h=1630, category='Admin')
    b.admin('Courses', 'Edit course', 'Courses / Computer Science')
    b.text(288, 232, 'Course essentials', 23, True)
    fields = [('Course name *','Computer Science',288,292,542),('Department *','Science & Technology  ▾',858,292,542),('URL slug *','computer-science',288,400,542),('Qualification *','Bachelor degree',858,400,542),('Duration (months) *','48',288,508,352),('Tuition fee','[Amount]',668,508,352),('Fee basis','Per year  ▾',1048,508,352),('Currency','[Currency code]',288,616,352),('Advertised intake','[Capacity]',668,616,352),('Image','Select from project images  ▾',1048,616,352)]
    for label, value, x, y, w in fields:
        b.field(x, y, label, value, w)
    b.text(288, 762, 'Course content', 23, True)
    b.field(288, 820, 'Short description *', '[Card summary]', 1112)
    b.field(288, 930, 'Full description *', '[Course overview]', 1112, True)
    b.field(288, 1100, 'Eligibility *', '[Entry requirements]', 542, True)
    b.field(858, 1100, 'Study areas', '[Subjects covered]', 542, True)
    b.field(288, 1270, 'Career pathways', '[Career options]', 1112)
    b.box(288, 1398, 20, 20, INK, None, 2, 'Checked / active course')
    b.text(293, 1398, 'x', 15, True, WHITE)
    b.text(320, 1400, 'Active on website', 16)
    b.box(530, 1398, 20, 20, WHITE, LINE, 2, 'Unchecked / feature course')
    b.text(562, 1400, 'Feature on home page', 16)
    b.rule(288, 1460, 1112)
    b.button(288, 1492, 'Save course', 190, True)
    b.button(494, 1492, 'Cancel', 130)
    b = Board('22-admin-news-editor', 'News editor', h=1230, category='Admin')
    b.admin('News', 'Create news article', 'Write a draft or publish a college announcement.')
    b.field(288, 230, 'Article title *', '[News headline]', 1112)
    b.field(288, 340, 'URL slug *', '[article-slug]', 542)
    b.field(858, 340, 'Cover image', 'Select from project images  ▾', 542)
    b.field(288, 450, 'Excerpt', '[Short preview for news cards]', 1112, True)
    b.field(288, 620, 'Article body *', '[Full article content]', 1112, True)
    b.field(288, 800, 'Publication status', 'Draft  ▾', 542)
    b.field(858, 800, 'Publication date', 'dd / mm / yyyy   hh:mm', 542)
    b.rule(288, 952, 1112)
    b.button(288, 990, 'Save draft', 180, True)
    b.button(484, 990, 'Publish article', 190)
    b.button(690, 990, 'Cancel', 120)


def mobiles():
    b = Board('m01-home', 'Mobile / Home', 390, 2060, 'Mobile')
    b.mobile_header()
    b.box(0, 79, 390, 590, SOFT, None, name='Mobile hero')
    b.badge(20, 110, 'ADMISSIONS OPEN')
    b.text(20, 162, 'Your next chapter', 32, True)
    b.text(20, 204, 'starts here.', 32, True)
    b.para(20, 264, 'Explore courses and discover your future at our college.', 350, 17)
    b.button(20, 344, 'Explore courses', 350, True, 48)
    b.button(20, 406, 'Admission enquiry', 350, False, 48)
    b.image(20, 480, 350, 156, 'Campus hero image')
    b.text(20, 714, 'Learn with purpose.', 27, True)
    b.para(20, 764, '[College introduction and learning environment.]', 350, 17)
    b.text(20, 872, 'Find your program', 27, True)
    course_card(b, 20, 926, 350, 'Computer Science', 'Science & technology')
    b.button(20, 1260, 'View all courses', 350)
    b.text(20, 1362, 'Life on campus', 27, True)
    b.image(20, 1410, 350, 180, 'Campus gallery preview')
    b.text(20, 1640, 'News, events & student stories', 23, True)
    b.para(20, 1690, '[Latest announcement] →', 350, 17, INK)
    b.para(20, 1740, '[Upcoming event] →', 350, 17, INK)
    b.mobile_footer(1878)
    b = Board('m02-course-catalog', 'Mobile / Course catalog', 390, 1380, 'Mobile')
    b.mobile_header()
    b.text(20, 110, 'Find your course', 30, True)
    b.para(20, 160, 'Explore programs that match your interests.', 350, 17)
    b.field(20, 240, 'Search courses', 'Search by course name', 350)
    b.field(20, 348, 'Department', 'All departments  ▾', 350)
    b.button(20, 458, 'Search', 350, True, 48)
    b.text(20, 544, '12 courses · Sort A–Z', 14, True)
    course_card(b, 20, 588, 350, 'Computer Science', 'Science & technology', False)
    course_card(b, 20, 808, 350, 'English', 'Arts & humanities', False)
    b.button(20, 1050, 'Previous', 130)
    b.button(240, 1050, 'Next', 130)
    b.mobile_footer(1198)
    b = Board('m03-course-details', 'Mobile / Course details', 390, 1660, 'Mobile')
    b.mobile_header()
    b.text(20, 110, 'Courses / Computer Science', 13, fill=MUTED)
    b.text(20, 152, 'Computer Science', 31, True)
    b.text(20, 202, 'Science & Technology', 15, fill=MUTED)
    b.image(20, 252, 350, 200, 'Course image')
    b.box(20, 484, 350, 398, SOFT, None, 6, 'Course summary')
    b.text(40, 510, 'At a glance', 24, True)
    for i, line in enumerate(['Duration: 4 years', 'Qualification: Bachelor degree', 'Fee: [Amount] / [Basis]', 'Advertised intake: [Capacity]', 'Eligibility: [Requirements]']):
        b.text(40, 564+i*40, line, 15)
    b.button(40, 794, 'Enquire about this course', 310, True, 48)
    b.text(20, 930, 'Overview', 25, True)
    b.para(20, 980, '[Course overview, learning approach and academic focus.]', 350, 17)
    b.text(20, 1090, 'What you will study', 25, True)
    b.para(20, 1140, '[Subjects and key areas of study.]', 350, 17)
    b.text(20, 1240, 'Career pathways', 25, True)
    b.para(20, 1290, '[Career options and further study.]', 350, 17)
    b.mobile_footer(1478)
    b = Board('m04-admission-enquiry', 'Mobile / Admission enquiry', 390, 1650, 'Mobile')
    b.mobile_header()
    b.text(20, 110, 'Admission enquiry', 30, True)
    b.para(20, 164, 'Send your questions to our admissions team.', 350, 17)
    b.text(20, 240, '* Required fields', 13, fill=MUTED)
    for i, (label, value) in enumerate([('Full name *','Your full name'),('Phone *','Your phone number'),('Email *','you@example.com'),('Preferred department *','Select a department  ▾'),('Course *','Select department first  ▾'),('Previous education *','Your latest qualification')]):
        b.field(20, 290+i*114, label, value, 350)
    b.field(20, 974, 'Message', 'What would you like to know?', 350, True)
    b.para(20, 1136, 'Your contact information will be used to respond to this enquiry.', 350, 14)
    b.button(20, 1220, 'Submit enquiry', 350, True, 48)
    b.para(20, 1304, 'This is an enquiry, not a confirmed admission or reserved place.', 350, 14)
    b.mobile_footer(1468)
    b = Board('m05-admin-enquiries', 'Mobile / Admin enquiries', 390, 1170, 'Mobile')
    b.text(20, 28, 'COLLEGE / ADMIN', 20, True)
    b.text(306, 32, 'Menu', 15, True)
    b.rule(0, 78, 390)
    b.text(20, 112, 'Admission enquiries', 28, True)
    b.text(20, 162, 'Review and track follow-up.', 15, fill=MUTED)
    b.field(20, 222, 'Search', 'Student name or email', 350)
    b.button(20, 334, 'Filters', 350)
    b.text(20, 418, '[Total] enquiries', 15, True)
    for i, status in enumerate(['New','Contacted','Closed']):
        y = 464+i*184
        b.box(20, y, 350, 160, WHITE, LINE, 6, 'Enquiry record')
        b.text(38, y+22, 'Demo Student '+str(i+1), 19, True)
        b.badge(260 if status=='New' else 246, y+18, status, i==0)
        b.text(38, y+60, 'Computer Science', 15)
        b.text(38, y+90, '[Submission date]', 13, fill=MUTED)
        b.text(38, y+124, 'View enquiry →', 15, True)
    b.button(20, 1060, 'Previous', 130)
    b.button(240, 1060, 'Next', 130)


def components():
    b = Board('00-component-kit', 'Wireframe component kit', h=1120, category='System')
    b.text(80, 50, 'COLLEGE / WIREFRAME SYSTEM', 16, True)
    b.text(80, 96, 'Structure first. Content in context.', 38, True)
    b.text(80, 160, 'Desktop 1440 px  ·  Content 1200 px  ·  Mobile 390 px  ·  Spacing 8 / 16 / 24 / 32 / 48', 17, fill=MUTED)
    b.rule(80, 212, 1280)
    b.text(80, 260, 'Type hierarchy', 25, True)
    b.text(80, 320, 'Page heading / 36', 36, True)
    b.text(80, 384, 'Section heading / 28', 28, True)
    b.text(80, 440, 'Body text / 16', 16)
    b.text(80, 478, 'Field label / 14', 14, True)
    b.text(80, 512, 'Supporting text / 12', 12, fill=MUTED)
    b.text(740, 260, 'Actions & status', 25, True)
    b.button(740, 320, 'Primary action', 220, True)
    b.button(980, 320, 'Secondary action', 240)
    b.badge(740, 400, 'New', True)
    b.badge(820, 400, 'Contacted')
    b.badge(934, 400, 'Closed')
    b.text(740, 476, 'States use text labels as well as fill.', 15, fill=MUTED)
    b.text(80, 600, 'Form fields', 25, True)
    b.field(80, 660, 'Email address *', 'you@example.com', 560)
    b.field(80, 788, 'Email address *', 'invalid-address', 560, error='Enter a valid email address.')
    b.field(740, 660, 'Course *', 'Select department first  ▾', 560)
    b.text(740, 772, 'Dependent selection: department → course', 15, fill=MUTED)
    b.box(740, 830, 560, 106, SOFT, None, 6, 'Confirmation message')
    b.text(762, 852, 'Changes saved', 19, True)
    b.text(762, 890, 'The updated record is ready to review.', 15)
    b.text(80, 1038, 'Grayscale draft · Placeholder college identity · Fictional sample records · No student accounts or event registration', 14, fill=MUTED)


def flow_map():
    b = Board('00-navigation-map', 'Navigation & user flows', h=1320, category='System')
    b.text(80, 48, 'COLLEGE / NAVIGATION & USER FLOWS', 16, True)
    b.text(80, 94, 'Two audiences. Clear paths.', 38, True)
    b.text(80, 164, 'Public pages help visitors explore. Admin pages help staff manage content and follow up.', 18, fill=MUTED)
    b.rule(80, 214, 1280)

    def node(x,y,title,detail,w=270):
        b.box(x,y,w,98,WHITE,LINE,6,'Flow step / '+title)
        b.text(x+18,y+18,title,20,True)
        b.para(x+18,y+54,detail,w-36,13)

    b.text(80, 254, 'Primary visitor journey', 27, True)
    xs=[80, 422, 764, 1106]
    for i,(title,detail) in enumerate([('Home','Explore courses'),('Course catalog','Search and filter programs'),('Course details','Review eligibility and fees'),('Admission enquiry','Send a question')]):
        node(xs[i],320,title,detail,254)
        if i<3: b.text(xs[i]+280,353,'→',24)
    b.text(1106, 448, '↓', 26)
    node(1106,496,'Confirmation','Enquiry received',254)

    b.text(80, 474, 'More public destinations', 24, True)
    node(80,532,'Academics','Departments → Details → Faculty',450)
    node(562,532,'Campus','Gallery · Achievements · Testimonials',450)
    node(80,662,'News & events','Listings → Article / Event details',450)
    node(562,662,'Contact & admissions','College contacts → Enquiry form',450)

    b.rule(80, 818, 1280)
    b.text(80, 858, 'Administrator journey', 27, True)
    for i,(title,detail) in enumerate([('Sign in','Administrator credentials'),('Dashboard','Totals and recent enquiries'),('Enquiry list','Search and filter records'),('Enquiry details','Update status and private note')]):
        node(xs[i],924,title,detail,254)
        if i<3:b.text(xs[i]+280,957,'→',24)
    b.text(80, 1080, 'Content workflow', 22, True)
    b.text(80, 1124, 'List records  →  Add / edit form  →  Save  →  Confirmation', 20)
    b.text(80, 1190, 'Follow-up status: New → Contacted → Closed', 18)
    b.text(80, 1244, 'Content areas: Departments · Courses · Faculty · News · Events · Gallery · Testimonials · Achievements', 15, fill=MUTED)


def render_svg(b):
    parts = [f'<svg xmlns="http://www.w3.org/2000/svg" width="{b.w}" height="{b.h}" viewBox="0 0 {b.w} {b.h}">', f'<title>{escape(b.title)}</title>', '<desc>College website low-fidelity wireframe. Editable vector shapes and text.</desc>', f'<rect width="{b.w}" height="{b.h}" fill="white"/>']
    for i, n in enumerate(b.nodes):
        name = escape(n['name'], quote=True)
        parts.append(f'<g id="layer-{i}" data-name="{name}">')
        if n['type'] == 'rect':
            stroke = f' stroke="{n["stroke"]}"' if n['stroke'] else ''
            parts.append(f'<rect x="{n["x"]}" y="{n["y"]}" width="{n["w"]}" height="{n["h"]}" rx="{n["radius"]}" fill="{n["fill"]}"{stroke}/>')
        elif n['type'] == 'line':
            parts.append(f'<line x1="{n["x"]}" y1="{n["y"]}" x2="{n["x2"]}" y2="{n["y2"]}" stroke="{n["fill"]}"/>')
        else:
            parts.append(f'<text x="{n["x"]}" y="{n["y"]+n["size"]*.92}" font-family="Arial, sans-serif" font-size="{n["size"]}" font-weight="{700 if n["bold"] else 400}" fill="{n["fill"]}">{escape(n["text"])}</text>')
        parts.append('</g>')
    return '\n'.join(parts+['</svg>'])


def render_png(b, scale=1):
    im = Image.new('RGB', (b.w, b.h), WHITE)
    d = ImageDraw.Draw(im)
    for n in b.nodes:
        x, y = n['x'], n['y']
        if n['type'] == 'rect':
            d.rounded_rectangle([x, y, x+n['w'], y+n['h']], radius=n['radius'], fill=n['fill'], outline=n['stroke'])
        elif n['type'] == 'line':
            d.line([x, y, n['x2'], n['y2']], fill=n['fill'], width=1)
        else:
            d.text((x, y), n['text'], font=font(n['size'], n['bold']), fill=n['fill'], anchor='lt')
    if scale != 1:
        im = im.resize((round(b.w*scale), round(b.h*scale)), Image.Resampling.LANCZOS)
    return im


def validate():
    issues = []
    for b in BOARDS:
        for n in b.nodes:
            if n['type'] == 'text':
                right = n['x'] + width(n['text'], n['size'], n['bold'])
                bottom = n['y'] + n['size']*1.2
            elif n['type'] == 'line':
                right, bottom = max(n['x'], n['x2']), max(n['y'], n['y2'])
            else:
                right, bottom = n['x']+n['w'], n['y']+n['h']
            if n['x'] < 0 or n['y'] < 0 or right > b.w+1 or bottom > b.h+1:
                issues.append((b.slug, n['name'], right, bottom))
    if issues:
        raise ValueError('Out of bounds: '+repr(issues))


def main():
    for folder in ['desktop', 'mobile', 'system', 'previews', 'figma-importer']:
        (OUT/folder).mkdir(parents=True, exist_ok=True)
    components(); flow_map(); home(); catalog(); course_detail(); departments(); department_detail()
    faculty(); editorial_pages(); community_pages(); admission(); admin_pages(); content_admin(); mobiles()
    validate()
    manifest = []
    for b in BOARDS:
        folder = 'mobile' if b.category == 'Mobile' else ('system' if b.category == 'System' else 'desktop')
        path = OUT/folder/(b.slug+'.svg')
        path.write_text(render_svg(b))
        manifest.append(dict(file=str(path.relative_to(OUT)), title=b.title, category=b.category, width=b.w, height=b.h))
    data = [dict(name=b.title, slug=b.slug, width=b.w, height=b.h, category=b.category, nodes=b.nodes) for b in BOARDS]
    (OUT/'wireframes.json').write_text(json.dumps(data, indent=2))
    (OUT/'screen-index.json').write_text(json.dumps(manifest, indent=2))
    plugin = '''// Generated native Figma wireframes. No network requests or external dependencies.
const BOARDS = __DATA__;
function color(hex) { return {r:parseInt(hex.slice(1,3),16)/255,g:parseInt(hex.slice(3,5),16)/255,b:parseInt(hex.slice(5,7),16)/255}; }
function paint(hex) { return [{type:'SOLID',color:color(hex)}]; }
async function main() {
  await figma.loadFontAsync({family:'Arial',style:'Regular'});
  await figma.loadFontAsync({family:'Arial',style:'Bold'});
  const page=figma.createPage();page.name='College / Wireframes';await figma.setCurrentPageAsync(page);
  const frames=[];let x=0,y=0,rowHeight=0,col=0;
  for(const board of BOARDS) {
    if(col===4){x=0;y+=rowHeight+200;rowHeight=0;col=0;}
    const f=figma.createFrame();f.name=board.slug+' / '+board.name;f.resize(board.width,board.height);f.x=x;f.y=y;f.fills=paint('#FFFFFF');f.clipsContent=true;
    for(const n of board.nodes) {
      let node;
      if(n.type==='text') {
        node=figma.createText();f.appendChild(node);node.fontName={family:'Arial',style:n.bold?'Bold':'Regular'};
        node.fontSize=n.size;node.lineHeight={unit:'PIXELS',value:n.size*1.2};node.characters=n.text;node.fills=paint(n.fill);
        node.x=n.x;node.y=n.y;
      } else if(n.type==='line') {
        node=figma.createLine();f.appendChild(node);
        const dx=n.x2-n.x,dy=n.y2-n.y;node.resize(Math.hypot(dx,dy),0);node.rotation=-Math.atan2(dy,dx)*180/Math.PI;
        node.x=n.x;node.y=n.y;node.strokes=paint(n.fill);
      } else {
        node=figma.createRectangle();f.appendChild(node);node.x=n.x;node.y=n.y;node.resize(n.w,n.h);node.cornerRadius=n.radius;node.fills=paint(n.fill);
        node.strokes=n.stroke?paint(n.stroke):[];
      }
      node.name=n.name;
    }
    frames.push(f);x+=board.width+120;rowHeight=Math.max(rowHeight,board.height);col++;
  }
  const home=frames.find(f=>f.name.startsWith('01-home /'))||frames[0];
  figma.currentPage.selection=[home];figma.viewport.scrollAndZoomIntoView([home]);
  figma.closePlugin('Created '+frames.length+' editable wireframe frames.');
}
main().catch(e=>{figma.closePlugin('Import failed: '+e.message);});
'''.replace('__DATA__', json.dumps(data, separators=(',', ':')))
    (OUT/'figma-importer'/'code.js').write_text(plugin)
    # Figma assigns plugin IDs. This is deliberately a template, not an invented ID.
    (OUT/'figma-importer'/'manifest-template.json').write_text(json.dumps(dict(name='College Wireframe Importer', id='REPLACE_WITH_YOUR_FIGMA_ASSIGNED_ID', api='1.0.0', main='code.js', editorType=['figma'], documentAccess='dynamic-page', networkAccess={'allowedDomains':['none']}), indent=2))
    # Full-resolution previews of key layouts and a compact review board.
    featured = ['01-home','03-course-details','14-admission-enquiry','17-admin-dashboard','19-admin-enquiry-details','m01-home']
    by_slug = {b.slug:b for b in BOARDS}
    for slug in featured:
        render_png(by_slug[slug]).save(OUT/'previews'/(slug+'.png'))
    thumb_w, gap, top = 540, 36, 148
    sheet = Image.new('RGB', (1764, 2120), '#E8E8E8')
    d = ImageDraw.Draw(sheet)
    d.text((36, 30), 'COLLEGE / WIREFRAME DESIGN', font=font(30, True), fill=INK)
    d.text((36, 82), 'Public website + administration  •  Desktop + mobile  •  Editable vector source', font=font(20), fill=MUTED)
    preview_slugs = ['01-home','03-course-details','14-admission-enquiry','17-admin-dashboard','19-admin-enquiry-details','m04-admission-enquiry']
    for i, slug in enumerate(preview_slugs):
        b = by_slug[slug]
        x, y = 36+(i%3)*(thumb_w+gap), top+(i//3)*1000
        d.text((x, y), b.title, font=font(22, True), fill=INK)
        scale=min(thumb_w/b.w, 900/b.h)
        im=render_png(b,scale)
        sheet.paste(im, (x, y+44))
    sheet.save(OUT/'previews'/'wireframe-overview.png')
    # Read-only local gallery; links open individual vector designs.
    cards=[]
    for group in ['System','Public','Admin','Mobile']:
        cards.append('<h2>'+group+'</h2><div class="grid">')
        for item in manifest:
            if item['category']!=group: continue
            cards.append(f'<a href="{item["file"]}"><div class="image"><img loading="lazy" src="{item["file"]}" alt="{escape(item["title"])} wireframe"></div><strong>{escape(item["title"])}</strong><small>{item["width"]} × {item["height"]} · SVG</small></a>')
        cards.append('</div>')
    (OUT/'index.html').write_text('''<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>College wireframes</title><style>body{font:16px/1.5 system-ui;background:#eee;color:#222;margin:40px auto;padding:0 24px;max-width:1400px}h1{font-size:36px;margin:0}h2{margin-top:48px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:24px}a{background:white;color:inherit;padding:16px;text-decoration:none;border:1px solid #ccc}.image{height:330px;overflow:hidden;background:#f8f8f8;margin-bottom:16px}img{width:100%;height:auto}small,strong{display:block}small{color:#666;margin-top:4px}</style><h1>College / Wireframes</h1><p>Expanded college website · 22 desktop screens · 5 mobile screens · Component kit + navigation map</p><p>Open any screen to inspect its vector layout. Use SVG files for Figma import, or the included development plugin for native text layers.</p>'''+''.join(cards)+'</html>')
    # Include existing handoff notes whenever the pack is regenerated.
    archive = OUT.parent/'college-wireframes-figma.zip'
    with zipfile.ZipFile(archive, 'w', zipfile.ZIP_DEFLATED) as z:
        for path in sorted(OUT.rglob('*')):
            if path.is_file():
                z.write(path, 'college-wireframes/'+str(path.relative_to(OUT)))
    print(f'Generated {len(BOARDS)} screens / system boards; {sum(len(b.nodes) for b in BOARDS)} native design layers.')
    print(OUT)


if __name__ == '__main__':
    main()
