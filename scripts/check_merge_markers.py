#!/usr/bin/env python3
"""Reject unresolved Git conflict markers before testing or publishing OpenShop."""
from __future__ import annotations
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
DIRS = ('app', 'bootstrap', 'config', 'database', 'public', 'resources',
        'routes', 'scripts', 'tests', '.github', 'deployment')
EXTS = ('.php', '.js', '.jsx', '.ts', '.tsx', '.css', '.scss', '.html',
        '.json', '.yml', '.yaml', '.xml', '.vue', '.ps1', '.htaccess')
ROOT_FILES = ('artisan', 'composer.json', 'composer.lock', '.env.example')
SKIP_DIRS = {'vendor', 'node_modules', 'dist-hosting', '.git',
             'storage', '__pycache__'}
MARKER = re.compile(r'^[ \t]*(?:<{7}|>{7}|={7}|\|{7})(?=\s|$)')

def source_files() -> list[Path]:
    found = set()
    for name in DIRS:
        base = ROOT / name
        if not base.exists():
            continue
        for path in base.rglob('*'):
            if not path.is_file() or path.is_symlink():
                continue
            if any(part in SKIP_DIRS for part in path.relative_to(ROOT).parts):
                continue
            if path.suffix.lower() in EXTS or path.name == '.htaccess':
                found.add(path)
    found.update(ROOT / name for name in ROOT_FILES if (ROOT / name).is_file())
    return sorted(found)

def main(files: list[Path]) -> int:
    errors = 0
    for file in files:
        try:
            lines = file.read_text(encoding='utf-8-sig').splitlines()
        except (UnicodeError, OSError) as exc:
            print(f'ERROR reading {file}: {exc}', file=sys.stderr)
            return 2
        for number, line in enumerate(lines, 1):
            if MARKER.match(line):
                errors += 1
                try:
                    name = str(file.relative_to(ROOT))
                except ValueError:
                    name = str(file)
                print(f'FAIL {name}:{number} unresolved merge marker: {line.strip()[:130]}',
                      file=sys.stderr)
    if errors:
        print(f'FAIL: {errors} unresolved Git conflict marker(s).', file=sys.stderr)
        return 1
    print(f'PASS: scanned {len(files)} source files; no unresolved merge markers.')
    return 0

if __name__ == '__main__':
    files = [Path(arg).resolve() for arg in sys.argv[1:]] or source_files()
    raise SystemExit(main(files))
