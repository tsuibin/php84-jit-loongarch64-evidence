#!/usr/bin/env python3
"""Normalize IR dumps for cross-build textual diff.
Strips addresses, physical register numbers, trace numbers and file paths.
Keeps IR opcodes, SSA refs, types and constants (structure-bearing).
"""
import sys, re
def norm(s):
    s = re.sub(r'0x[0-9a-fA-F]+', 'ADDR', s)              # addresses / immediates in hex
    s = re.sub(r'\b[%$][rfa]\d+\b', 'REG', s)              # physical registers
    s = re.sub(r'TRACE-\d+', 'TRACE-N', s)                 # trace numbering
    s = re.sub(r'/[^\s:"]+\.php', 'FILE.php', s)           # source paths
    s = re.sub(r'\bfunc \*ADDR\([^)]*\): [a-z0-9_]+', 'FUNC', s)
    s = re.sub(r'\b\d+\.\d+e[+-]\d+\b', 'FLOAT', s)       # float constants
    s = re.sub(r'[ \t]+', ' ', s)
    s = re.sub(r' +$', '', s, flags=re.M)
    return s
if __name__ == '__main__':
    sys.stdout.write(norm(sys.stdin.read()))
