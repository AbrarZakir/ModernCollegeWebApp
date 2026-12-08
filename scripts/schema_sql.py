"""Parse database/schema.sql into plain Python data.

Shared by generate-expanded-dbml.py and check-schema-sync.py so both read the
real SQL definition instead of keeping their own copies of keys and indexes.
It understands the formatting used in schema.sql, not arbitrary SQL.
"""
from dataclasses import dataclass, field
from pathlib import Path
import re

ROOT = Path(__file__).resolve().parents[1]
SCHEMA_PATH = ROOT / 'database/schema.sql'


@dataclass
class Column:
    name: str
    sql_type: str            # e.g. 'INT UNSIGNED', "ENUM('admin', 'user')"
    nullable: bool
    default: str | None      # raw SQL default, e.g. "'user'", '1', 'CURRENT_TIMESTAMP'
    auto_increment: bool
    on_update_now: bool
    comment: str

    @property
    def enum_values(self):
        match = re.fullmatch(r"ENUM\((.*)\)", self.sql_type)
        return re.findall(r"'([^']*)'", match[1]) if match else None


@dataclass
class ForeignKey:
    name: str
    columns: list
    ref_table: str
    ref_columns: list
    on_delete: str
    on_update: str


@dataclass
class Table:
    name: str
    columns: list = field(default_factory=list)
    primary_key: list = field(default_factory=list)
    uniques: list = field(default_factory=list)    # (name, [columns])
    indexes: list = field(default_factory=list)    # (name, [columns])
    foreign_keys: list = field(default_factory=list)
    checks: list = field(default_factory=list)     # constraint names

    def column(self, name):
        return next(c for c in self.columns if c.name == name)


COLUMN_RE = re.compile(
    r"^    (?P<name>\w+) "
    r"(?P<type>ENUM\([^)]*\)|[A-Z]+(?:\(\d+(?:, ?\d+)?\))?(?: UNSIGNED)?) "
    r"(?P<null>NOT NULL|NULL)"
    r"(?: DEFAULT (?P<default>'[^']*'|[\w.]+))?"
    r"(?P<onupdate> ON UPDATE CURRENT_TIMESTAMP)?"
    r"(?P<ai> AUTO_INCREMENT)?"
    r",?\s*(?:--\s*(?P<comment>.*))?$")
KEYWORDS = {'PRIMARY', 'CONSTRAINT', 'INDEX', 'UNIQUE', 'FOREIGN', 'ON', 'REFERENCES',
            'CHECK', 'OR', 'AND'}


def _cols(text):
    return [c.strip() for c in text.split(',')]


def parse(path=SCHEMA_PATH):
    sql = Path(path).read_text()
    tables = {}
    for name, body in re.findall(r'^CREATE TABLE (\w+) \((.*?)^\) ENGINE', sql, re.M | re.S):
        table = Table(name)
        for line in body.splitlines():
            first = line.strip().split(' ', 1)[0]
            if not line.startswith('    ') or line.startswith('     ') or first in KEYWORDS or not re.match(r'\w', first):
                continue
            match = COLUMN_RE.match(line)
            if not match:
                raise ValueError(f'{name}: cannot parse column line: {line!r}')
            table.columns.append(Column(
                match['name'], match['type'], match['null'] == 'NULL', match['default'],
                bool(match['ai']), bool(match['onupdate']), (match['comment'] or '').strip()))
        if m := re.search(r'PRIMARY KEY \(([^)]*)\)', body):
            table.primary_key = _cols(m[1])
        table.uniques = [(n, _cols(c)) for n, c in re.findall(r'CONSTRAINT (\w+) UNIQUE \(([^)]*)\)', body)]
        table.indexes = [(n, _cols(c)) for n, c in re.findall(r'^\s+INDEX (\w+) \(([^)]*)\)', body, re.M)]
        table.checks = re.findall(r'CONSTRAINT (\w+)\s+CHECK', body)
        for n, cols, ref, ref_cols, on_delete, on_update in re.findall(
                r'CONSTRAINT (\w+)\s+FOREIGN KEY \(([^)]*)\)\s+REFERENCES (\w+) \(([^)]*)\)\s+'
                r'ON DELETE (SET NULL|CASCADE|RESTRICT) ON UPDATE (SET NULL|CASCADE|RESTRICT)', body):
            table.foreign_keys.append(ForeignKey(n, _cols(cols), ref, _cols(ref_cols), on_delete, on_update))
        tables[name] = table
    return tables


if __name__ == '__main__':
    for t in parse().values():
        print(f'{t.name}: {len(t.columns)} columns, {len(t.foreign_keys)} FKs, '
              f'{len(t.indexes)} indexes, {len(t.uniques)} unique, {len(t.checks)} checks')
