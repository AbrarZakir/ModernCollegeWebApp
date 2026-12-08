"""Check that the Mermaid diagram source matches database/schema.sql.

Compares, table by table: column names and order, nullability, and the
PK / FK / UK markers. Exits with status 1 and lists every difference found.
Run after editing either file:  python3 scripts/check-schema-sync.py
"""
from pathlib import Path
import re
import sys

sys.path.insert(0, str(Path(__file__).resolve().parent))
from schema_sql import ROOT, parse  # noqa: E402

MMD_PATH = ROOT / 'docs/college-expanded-schema.mmd'
ROW_RE = re.compile(r'\s*(\S+) (\w+)(?: (PK|FK|UK))?(?: "([^"]*)")?\s*')


def parse_mermaid():
    tables = {}
    for name, body in re.findall(r'^    (\w+) \{\n(.*?)^    \}', MMD_PATH.read_text(), re.M | re.S):
        rows = []
        for raw in body.splitlines():
            datatype, column, key, note = ROW_RE.fullmatch(raw).groups()
            rows.append((column, key or '', 'nullable' in (note or '')))
        tables[name] = rows
    return tables


def main():
    sql, mmd = parse(), parse_mermaid()
    problems = []
    if list(sql) != list(mmd):
        problems.append(f'table list differs:\n  sql: {list(sql)}\n  mmd: {list(mmd)}')
    for name in sql.keys() & mmd.keys():
        table = sql[name]
        fk_columns = {c for fk in table.foreign_keys for c in fk.columns}
        unique_columns = {cols[0] for _, cols in table.uniques if len(cols) == 1}
        expected = []
        for col in table.columns:
            key = ('PK' if col.name in table.primary_key else
                   'FK' if col.name in fk_columns else
                   'UK' if col.name in unique_columns else '')
            expected.append((col.name, key, col.nullable))
        if [r[0] for r in expected] != [r[0] for r in mmd[name]]:
            problems.append(f'{name}: columns differ\n  sql: {[r[0] for r in expected]}\n'
                            f'  mmd: {[r[0] for r in mmd[name]]}')
            continue
        for want, have in zip(expected, mmd[name]):
            if want[1] != have[1]:
                problems.append(f'{name}.{want[0]}: key marker sql={want[1] or "-"} mmd={have[1] or "-"}')
            if want[2] != have[2]:
                problems.append(f'{name}.{want[0]}: nullable sql={want[2]} mmd={have[2]}')
    if problems:
        print('Schema files are OUT OF SYNC:\n' + '\n'.join('- ' + p for p in problems))
        sys.exit(1)
    columns = sum(len(t.columns) for t in sql.values())
    fks = sum(len(t.foreign_keys) for t in sql.values())
    print(f'In sync: {len(sql)} tables, {columns} columns, {fks} foreign keys.')


if __name__ == '__main__':
    main()
