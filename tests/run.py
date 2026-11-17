#!/usr/bin/env python3
"""Sintaxis, validaciones y pruebas del instalador; sin base de datos."""
import argparse
import ast
from pathlib import Path
import shutil
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument('--php', default='/opt/lampp/bin/php' if Path('/opt/lampp/bin/php').exists() else shutil.which('php'))
args = parser.parse_args()
if not args.php:
    raise SystemExit('Indica PHP con --php RUTA')
files = list(ROOT.rglob('*.php'))
for path in files:
    result = subprocess.run([args.php, '-l', str(path)], capture_output=True, text=True)
    if result.returncode:
        print(result.stdout + result.stderr)
        raise SystemExit(result.returncode)
print(f'Sintaxis: {len(files)} archivos PHP correctos.', flush=True)
python_files = list(ROOT.rglob('*.py'))
for path in python_files:
    ast.parse(path.read_text(encoding='utf-8'), filename=str(path))
print(f'Sintaxis: {len(python_files)} archivos Python correctos.', flush=True)
subprocess.run([args.php, str(ROOT / 'tests/unit.php')], check=True, cwd=ROOT)
subprocess.run([sys.executable, '-m', 'unittest', 'discover', '-s', 'tests', '-p', 'test_*.py', '-v'], check=True, cwd=ROOT)
