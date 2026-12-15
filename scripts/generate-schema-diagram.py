"""Render the database schema as matching SVG and PNG overview images.

Reads database/schema.sql (through schema_sql.py), so the picture always shows
the real tables. Foreign-key rows name the table they point to instead of
drawing crossing lines. Output: docs/college-schema.png and .svg.
Run:  python3 scripts/generate-schema-diagram.py   (needs Pillow)
"""
from pathlib import Path
import html
import sys

from PIL import Image, ImageDraw, ImageFont

sys.path.insert(0, str(Path(__file__).resolve().parent))
from schema_sql import ROOT, parse  # noqa: E402

OUT = ROOT / 'docs'
FONT_DIR = Path('/System/Library/Fonts/Supplemental')
FONT_REGULAR, FONT_BOLD = FONT_DIR / 'Arial.ttf', FONT_DIR / 'Arial Bold.ttf'
BG, INK, MUTED, GRID, TEAL, BLUE = '#f5f8fc', '#172b43', '#53677f', '#d8e2ed', '#087e85', '#2875bd'
GROUPS = {  # section: (header colour, tables)
    'Accounts': ('#6b3a8c', ['users', 'password_resets']),
    'Academics': ('#174c83', ['departments', 'courses', 'faculty', 'saved_courses']),
    'Admissions': ('#0b6e73', ['admission_enquiries', 'enquiry_notes']),
    'Public content': ('#3d5a80', ['news', 'events', 'gallery_images', 'testimonials', 'achievements', 'hero_slides']),
    'Settings': ('#5c6670', ['site_settings']),
}
LAYOUT = [
    ['users', 'password_resets', 'site_settings', 'hero_slides'],
    ['departments', 'faculty'],
    ['courses', 'enquiry_notes', 'saved_courses'],
    ['admission_enquiries', 'news'],
    ['events', 'gallery_images'],
    ['testimonials', 'achievements'],
]
TABLE_W, HEADER_H, COL_H, ROW_H, GAP_X, GAP_Y, MARGIN, TOP = 650, 54, 34, 38, 50, 44, 65, 290

tables = parse()
assert sorted(t for col in LAYOUT for t in col) == sorted(tables), 'LAYOUT out of date'
colour_of = {t: colour for colour, names in GROUPS.values() for t in names}
assert sorted(colour_of) == sorted(tables), 'GROUPS out of date'


def table_height(name):
    return HEADER_H + COL_H + ROW_H * len(tables[name].columns)


WIDTH = 2 * MARGIN + len(LAYOUT) * TABLE_W + (len(LAYOUT) - 1) * GAP_X
CONTENT_BOTTOM = max(TOP + sum(table_height(n) for n in col) + GAP_Y * (len(col) - 1) for col in LAYOUT)
HEIGHT = CONTENT_BOTTOM + 260

canvas = Image.new('RGB', (WIDTH, HEIGHT), BG)
draw = ImageDraw.Draw(canvas)
fonts = {}
svg = [f'<svg xmlns="http://www.w3.org/2000/svg" width="{WIDTH}" height="{HEIGHT}" viewBox="0 0 {WIDTH} {HEIGHT}">',
       '<title>College website relational database schema</title>',
       f'<desc>{len(tables)} tables with all columns, SQL types, keys and foreign-key targets. '
       'Users have the role admin or user.</desc>',
       f'<rect width="{WIDTH}" height="{HEIGHT}" fill="{BG}"/>']


def font(size, bold=False):
    key = (size, bold)
    if key not in fonts:
        fonts[key] = ImageFont.truetype(str(FONT_BOLD if bold else FONT_REGULAR), size)
    return fonts[key]


def rect(x, y, w, h, fill, outline=None, radius=0):
    draw.rounded_rectangle((x, y, x + w, y + h), radius, fill=fill, outline=outline, width=2)
    svg.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{radius}" fill="{fill}" '
               f'stroke="{outline or "none"}" stroke-width="2"/>')


def hline(x1, x2, y, colour=GRID):
    draw.line((x1, y, x2, y), fill=colour, width=1)
    svg.append(f'<line x1="{x1}" y1="{y}" x2="{x2}" y2="{y}" stroke="{colour}" stroke-width="1"/>')


def text(x, y, value, size=20, colour=INK, bold=False, max_right=None):
    if max_right is not None:
        right = x + draw.textlength(value, font=font(size, bold))
        assert right <= max_right, f'text overflows its cell: {value!r}'
    draw.text((x, y), value, font=font(size, bold), fill=colour, anchor='lt')
    svg.append(f'<text x="{x}" y="{y}" font-family="Arial, Helvetica, sans-serif" font-size="{size}" '
               f'font-weight="{700 if bold else 400}" dominant-baseline="text-before-edge" '
               f'fill="{colour}">{html.escape(value)}</text>')


def short_type(sql_type):
    return 'ENUM' if sql_type.startswith('ENUM') else sql_type.replace('DECIMAL(10, 2)', 'DECIMAL(10,2)')


# Title and legend
text(MARGIN, 50, 'COLLEGE WEBSITE', 22, BLUE, True)
text(MARGIN, 86, 'Relational Database Schema', 54, INK, True)
text(MARGIN, 158, f'college_website  |  {len(tables)} tables  |  MariaDB / XAMPP  |  InnoDB  |  utf8mb4  |  '
     'Roles: admin, user', 27, MUTED)
legend_x = MARGIN
for label, (colour, _) in GROUPS.items():
    rect(legend_x, 214, 26, 26, colour, radius=4)
    text(legend_x + 36, 216, label, 22, INK, True)
    legend_x += 60 + draw.textlength(label, font=font(22, True)) + 30
key_text = 'PK primary key    FK foreign key (→ table.id)    UQ unique    NULL optional'
text(WIDTH - MARGIN - draw.textlength(key_text, font=font(22)), 216, key_text, 22, MUTED)

for column_index, names in enumerate(LAYOUT):
    x = MARGIN + column_index * (TABLE_W + GAP_X)
    y = TOP
    for name in names:
        table = tables[name]
        fk_target = {}
        # Composite keys first, so a column's direct single-column reference wins.
        for fk in sorted(table.foreign_keys, key=lambda fk: -len(fk.columns)):
            for col, ref_col in zip(fk.columns, fk.ref_columns):
                fk_target[col] = f'→ {fk.ref_table}' + ('*' if len(fk.columns) > 1 else '')  # * composite key, see notes
        single_unique = {cols[0] for _, cols in table.uniques if len(cols) == 1}
        rect(x, y, TABLE_W, table_height(name), '#ffffff', GRID)
        rect(x, y, TABLE_W, HEADER_H, colour_of[name])
        text(x + 20, y + 13, name, 29, '#ffffff', True, max_right=x + TABLE_W)
        rect(x + 1, y + HEADER_H, TABLE_W - 2, COL_H, '#eaf0f7')
        for label, offset in (('KEY', 14), ('COLUMN', 70), ('TYPE / REFERENCES', 345)):
            text(x + offset, y + HEADER_H + 8, label, 17, MUTED, True)
        for i, col in enumerate(table.columns):
            top = y + HEADER_H + COL_H + i * ROW_H
            key = ('PK' if col.name in table.primary_key else 'FK' if col.name in fk_target
                   else 'UQ' if col.name in single_unique else '')
            if key:
                rect(x + 1, top, TABLE_W - 2, ROW_H, '#eef9f8' if key == 'FK' else '#f0f7fe')
            elif i % 2:
                rect(x + 1, top, TABLE_W - 2, ROW_H, '#fafbfd')
            hline(x, x + TABLE_W, top)
            text(x + 14, top + 10, key, 19, TEAL if key == 'FK' else BLUE, True)
            text(x + 70, top + 9, col.name, 21, INK, key == 'PK', max_right=x + 340)
            if col.name in fk_target:
                text(x + 345, top + 10, fk_target[col.name], 19, TEAL, True, max_right=x + 580)
            else:
                text(x + 345, top + 10, short_type(col.sql_type), 19, MUTED, max_right=x + 580)
            if col.nullable:
                text(x + 592, top + 11, 'NULL', 17, TEAL, True, max_right=x + TABLE_W)
        y += table_height(name) + GAP_Y

notes_y = CONTENT_BOTTOM + 40
rect(MARGIN, notes_y, WIDTH - 2 * MARGIN, 190, '#ffffff', GRID, 12)
notes = [
    ('ROLES', 'users.role is admin (college staff) or user (student who signed up). Public sign-up always creates role user.'),
    ('AUDIT', 'created_by / updated_by on content tables, handled_by and enquiry_notes.created_by point to users.id; '
              'the application must check that the user is an admin.'),
    ('INTEGRITY', '* admission_enquiries (course_id, preferred_department_id) references courses (id, department_id): '
                  'the course must belong to the chosen department. Guests may enquire with user_id NULL.'),
    ('RULES', 'Referenced records are deactivated (is_active = 0), not deleted. updated_at refreshes automatically. '
              'Full constraints: database/schema.sql'),
]
for i, (label, note) in enumerate(notes):
    text(MARGIN + 25, notes_y + 22 + i * 40, label, 19, TEAL, True)
    text(MARGIN + 170, notes_y + 20 + i * 40, note, 22, INK, max_right=WIDTH - MARGIN - 20)

svg.append('</svg>')
(OUT / 'college-schema.svg').write_text('\n'.join(svg))
canvas.save(OUT / 'college-schema.png', dpi=(150, 150))
print(f'Created docs/college-schema.png and docs/college-schema.svg ({WIDTH}x{HEIGHT}, {len(tables)} tables)')
