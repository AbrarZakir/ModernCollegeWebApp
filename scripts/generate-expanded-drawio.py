"""Build an editable native draw.io diagram from docs/college-expanded-schema.mmd.

Run:  python3 scripts/generate-expanded-drawio.py
Open docs/college-expanded-schema.drawio in diagrams.net (draw.io).
Audit columns (created_by / updated_by) are marked FK but their 19 lines to
users are left out so the core relationships stay readable.
"""
from pathlib import Path
import re
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[1]
source = (ROOT / 'docs/college-expanded-schema.mmd').read_text()
tables = {}
for name, body in re.findall(r'^    (\w+) \{\n(.*?)^    \}', source, re.M | re.S):
    rows = []
    for raw in body.splitlines():
        match = re.fullmatch(r'\s*(\S+) (\w+)(?: (PK|FK|UK))?(?: "([^"]*)")?\s*', raw)
        if not match:
            raise ValueError(raw)
        datatype, field, key, note = match.groups()
        if datatype == 'INT' and (field == 'id' or key == 'FK'):
            datatype = 'INT UNSIGNED'
        elif datatype == 'DECIMAL':
            datatype = 'DECIMAL(10,2)'
        rows.append((datatype, field, key or '', note or ''))
    tables[name] = rows

W, HEADER, ROW, GAP = 660, 52, 32, 80
COLUMNS = [  # (x, tables stacked top to bottom)
    (60, ['departments', 'faculty', 'achievements']),
    (920, ['courses', 'testimonials', 'saved_courses']),
    (1780, ['admission_enquiries', 'enquiry_notes', 'site_settings']),
    (2640, ['users', 'password_resets', 'news']),
    (3500, ['hero_slides', 'events', 'gallery_images']),
]
TOP = 250
positions = {}
for x, names in COLUMNS:
    y = TOP
    for name in names:
        positions[name] = (x, y)
        y += HEADER + ROW * len(tables[name]) + GAP
assert sorted(positions) == sorted(tables)
BOTTOM = max(y + HEADER + ROW * len(tables[n]) for n, (x, y) in positions.items())
PAGE_W = 4300
NOTES_TOP = BOTTOM + 90
PAGE_H = NOTES_TOP + 5 * 40 + 80

document = ET.Element('mxfile', host='app.diagrams.net', type='device')
diagram = ET.SubElement(document, 'diagram', id='college-expanded-schema', name='College website schema')
model = ET.SubElement(diagram, 'mxGraphModel', dx=str(PAGE_W), dy=str(PAGE_H), grid='1', gridSize='10',
                      guides='1', tooltips='1', connect='1', arrows='1', fold='1', page='1', pageScale='1',
                      pageWidth=str(PAGE_W), pageHeight=str(PAGE_H), math='0', shadow='0')
root = ET.SubElement(model, 'root')
ET.SubElement(root, 'mxCell', id='0')
ET.SubElement(root, 'mxCell', id='1', parent='0')


def vertex(identifier, value, x, y, w, h, style, parent='1'):
    cell = ET.SubElement(root, 'mxCell', id=identifier, value=value, style=style, vertex='1', parent=parent)
    ET.SubElement(cell, 'mxGeometry', x=str(x), y=str(y), width=str(w), height=str(h), attrib={'as': 'geometry'})
    return cell


vertex('title', 'COLLEGE WEBSITE DATABASE SCHEMA', 60, 40, 4000, 60,
       'text;html=0;align=left;fontSize=40;fontStyle=1;fontColor=#17395D;')
vertex('subtitle', f'college_website | {len(tables)} tables | MariaDB / XAMPP | Roles: admin, user | '
       'PK: Primary key | FK: Foreign key | UK: Unique | NULL: Optional',
       60, 110, 4000, 45, 'text;html=0;align=left;fontSize=23;fontColor=#52667F;')

HEADER_COLORS = {'users': '#7A3E9D', 'password_resets': '#7A3E9D'}
for name, rows in tables.items():
    x, y = positions[name]
    color = HEADER_COLORS.get(name, '#174C83')
    vertex(name, '', x, y, W, HEADER + ROW * len(rows), 'group;container=1;collapsible=0;')
    vertex(name + '-header', name, 0, 0, W, HEADER,
           f'rounded=0;whiteSpace=wrap;html=0;fillColor={color};strokeColor={color};fontColor=#FFFFFF;'
           'fontSize=27;fontStyle=1;align=left;spacingLeft=16;', name)
    for i, (datatype, field, key, note) in enumerate(rows):
        top = HEADER + i * ROW
        fill = '#EEF8F7' if key == 'FK' else '#F0F6FC' if key else '#FFFFFF' if i % 2 == 0 else '#F7F9FC'
        cell_id = name + '-' + field
        vertex(cell_id, '', 0, top, W, ROW, f'rounded=0;fillColor={fill};strokeColor=#D6E0EB;', name)
        vertex(cell_id + '-key', key, 0, 0, 58, ROW,
               'text;html=0;align=center;verticalAlign=middle;fontSize=17;fontStyle=1;fontColor=#2474AF;', cell_id)
        vertex(cell_id + '-name', field, 58, 0, 308, ROW,
               'text;html=0;align=left;verticalAlign=middle;fontSize=18;fontColor=#172B43;spacingLeft=7;', cell_id)
        label = datatype + (' NULL' if 'nullable' in note else '')
        vertex(cell_id + '-type', label, 366, 0, 294, ROW,
               'text;html=0;align=left;verticalAlign=middle;fontSize=17;fontColor=#53677F;spacingLeft=5;', cell_id)
        # Shape data keeps allowed values and defaults available as a tooltip.
        if note:
            entry = root.find(f"mxCell[@id='{cell_id}-name']")
            index = list(root).index(entry)
            root.remove(entry)
            wrapper = ET.Element('object', id=entry.attrib.pop('id'), label=field, tooltip=note)
            wrapper.append(entry)
            root.insert(index, wrapper)


def center(table, field):
    x, y = positions[table]
    idx = [r[1] for r in tables[table]].index(field)
    return y + HEADER + ROW * idx + ROW / 2


def left(table):
    return positions[table][0]


def right(table):
    return positions[table][0] + W


EDGES = []


def edge(identifier, parent, child, field, label, side='right', target_side='left', nullable=False,
         waypoints=(), parent_field='id'):
    source_x = 1 if side == 'right' else 0
    target_x = 0 if target_side == 'left' else 1
    style = ('edgeStyle=orthogonalEdgeStyle;rounded=0;orthogonalLoop=1;jettySize=auto;html=0;'
             'strokeColor=#557D9F;strokeWidth=2;dashed=1;fontSize=17;fontColor=#254866;labelBackgroundColor=#FFFFFF;'
             f'startArrow={"ERzeroToOne" if nullable else "ERmandOne"};startFill=0;startSize=18;'
             'endArrow=ERzeroToMany;endFill=0;endSize=18;'
             f'exitX={source_x};exitY=0.5;exitDx=0;exitDy=0;entryX={target_x};entryY=0.5;entryDx=0;entryDy=0;')
    cell = ET.SubElement(root, 'mxCell', id=identifier, value=label, edge='1', parent='1',
                         source=f'{parent}-{parent_field}', target=f'{child}-{field}', style=style)
    geom = ET.SubElement(cell, 'mxGeometry', relative='1', attrib={'as': 'geometry'})
    if waypoints:
        points = ET.SubElement(geom, 'Array', attrib={'as': 'points'})
        for x, y in waypoints:
            ET.SubElement(points, 'mxPoint', x=str(x), y=str(y))
    EDGES.append(identifier)


dept_id, course_id, user_id = center('departments', 'id'), center('courses', 'id'), center('users', 'id')
enq_id = center('admission_enquiries', 'id')

# Academics
edge('dept-courses', 'departments', 'courses', 'department_id', 'offers',
     waypoints=[(right('departments') + 100, dept_id), (right('departments') + 100, center('courses', 'department_id'))])
edge('dept-faculty', 'departments', 'faculty', 'department_id', 'employs', side='left',
     waypoints=[(20, dept_id), (20, center('faculty', 'department_id'))])
edge('dept-achievements', 'departments', 'achievements', 'department_id', 'recognizes',
     side='left', nullable=True,
     waypoints=[(35, dept_id), (35, center('achievements', 'department_id'))])
edge('course-testimonials', 'courses', 'testimonials', 'course_id', 'features',
     target_side='right', nullable=True,
     waypoints=[(right('courses') + 50, course_id), (right('courses') + 50, center('testimonials', 'course_id'))])
# Admissions
edge('dept-enquiries', 'departments', 'admission_enquiries', 'preferred_department_id', 'receives',
     waypoints=[(right('departments') + 70, dept_id), (right('departments') + 70, TOP - 50),
                (left('admission_enquiries') - 40, TOP - 50),
                (left('admission_enquiries') - 40, center('admission_enquiries', 'preferred_department_id'))])
edge('course-enquiries', 'courses', 'admission_enquiries', 'course_id', 'interests',
     waypoints=[(right('courses') + 90, course_id), (right('courses') + 90, center('admission_enquiries', 'course_id'))])
edge('enquiry-notes', 'admission_enquiries', 'enquiry_notes', 'enquiry_id', 'logs',
     target_side='right',
     waypoints=[(right('admission_enquiries') + 40, enq_id),
                (right('admission_enquiries') + 40, center('enquiry_notes', 'enquiry_id'))])
# Accounts
edge('user-enquiries', 'users', 'admission_enquiries', 'user_id', 'submits (student)',
     side='left', target_side='right', nullable=True,
     waypoints=[(left('users') - 70, user_id), (left('users') - 70, center('admission_enquiries', 'user_id'))])
edge('admin-enquiries', 'users', 'admission_enquiries', 'handled_by', 'handles (admin)',
     side='left', target_side='right', nullable=True,
     waypoints=[(left('users') - 100, user_id), (left('users') - 100, center('admission_enquiries', 'handled_by'))])
edge('admin-notes', 'users', 'enquiry_notes', 'created_by', 'writes (admin)',
     side='left', target_side='right',
     waypoints=[(left('users') - 130, user_id), (left('users') - 130, center('enquiry_notes', 'created_by'))])
edge('user-resets', 'users', 'password_resets', 'user_id', 'requests', target_side='right',
     waypoints=[(right('users') + 40, user_id), (right('users') + 40, center('password_resets', 'user_id'))])
edge('course-shortlist', 'courses', 'saved_courses', 'course_id', 'shortlisted as', side='left',
     waypoints=[(left('courses') - 30, course_id), (left('courses') - 30, center('saved_courses', 'course_id'))])
edge('user-shortlist', 'users', 'saved_courses', 'user_id', 'saves', side='left', target_side='right',
     waypoints=[(left('users') - 25, user_id), (left('users') - 25, center('saved_courses', 'user_id'))])

notes = [
    'ROLES: users.role = admin (college staff: manages content, handles enquiries) or user (student who signed up: submits and tracks own enquiries).',
    'AUDIT: created_by / updated_by on departments, courses, faculty, news, events, gallery_images, testimonials, achievements, hero_slides '
    '(and site_settings.updated_by) reference users.id. Lines omitted for readability; the app must check role = admin.',
    'INTEGRITY: Enquiry (course_id, preferred_department_id) must match courses (id, department_id). Guests may enquire with user_id NULL.',
    'STATUS: enquiries = new / contacted / closed (contacted or closed needs handled_by); news = draft / published (published needs published_at); '
    'events = draft / published / cancelled (ends_at >= starts_at).',
    'Surrogate IDs: INT UNSIGNED AUTO_INCREMENT. Fields are required unless marked NULL. updated_at refreshes automatically. '
    'Deactivate referenced records (is_active = 0) instead of deleting them.',
]
for i, note in enumerate(notes):
    vertex('note-' + str(i), note, 60, NOTES_TOP + i * 40, PAGE_W - 120, 40,
           'text;html=0;align=left;verticalAlign=middle;fontSize=21;fontColor=#405C78;whiteSpace=wrap;')

ET.indent(document, space='  ')
path = ROOT / 'docs/college-expanded-schema.drawio'
ET.ElementTree(document).write(path, encoding='utf-8', xml_declaration=True)
parsed = ET.parse(path)
ids = [element.attrib['id'] for element in parsed.iter() if 'id' in element.attrib]
assert len(ids) == len(set(ids)), 'Duplicate identifiers'
all_ids = set(ids)
for cell in parsed.findall('.//mxCell[@edge="1"]'):
    assert cell.attrib['source'] in all_ids and cell.attrib['target'] in all_ids, cell.attrib['id']
print(f'Created {path.name}: {len(tables)} tables, {sum(map(len, tables.values()))} fields, '
      f'{len(EDGES)} drawn relationships (+ audit columns noted).')
