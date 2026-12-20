#!/usr/bin/env python3
"""Write build provenance for the current working tree to the given output file."""
import json
import pathlib
import subprocess
import sys

root = pathlib.Path(__file__).resolve().parent.parent

def git(*args):
    return subprocess.check_output(['git', '-C', str(root), *args], text=True).strip()

if len(sys.argv) != 2:
    raise SystemExit('Usage: build-info.py OUTPUT_FILE')

# Read status before writing; generated metadata must not mark itself as modified.
metadata = {
    'commit': git('rev-parse', 'HEAD'),
    'commitDate': git('show', '-s', '--format=%cI', 'HEAD'),
    'modified': bool(git('status', '--porcelain', '--untracked-files=normal')),
}
pathlib.Path(sys.argv[1]).write_text(json.dumps(metadata, indent=2) + '\n')
