#!/usr/bin/env python3
"""Enumerate IR opcodes from php-src ir.h and emit a semantics-contract skeleton.
Usage: opcov.py ir.h [out.md]
"""
import re,sys
src=open(sys.argv[1]).read()
m=re.search(r'#define IR_OPS\(\_\)\s*\\?\n(.*?)(?=\n#define|\n\})',src,re.S)
if not m:
    sys.exit('IR_OPS not found')
body=m.group(1)
ops=[]
for line in body.splitlines():
    mm=re.match(r'\s*_\(\s*([A-Z0-9_]+)\s*,',line)
    if mm: ops.append(mm.group(1))
out=sys.stdin if len(sys.argv)<3 else open(sys.argv[2],'w')
out.write('# Zend IR semantics contract (generated skeleton)\n\n')
out.write(f'Source: {sys.argv[1]}\nOp count: {len(ops)}\n\n')
out.write('| op | 输入前提 | 输出保证 | 归一化责任 | x86 | aarch64 | LA | 判定 |\n')
out.write('|---|---|---|---|---|---|---|---|\n')
for op in ops:
    out.write(f'| IR_{op} | TODO | TODO | TODO | TODO | TODO | TODO | TODO |\n')
out.write('\nDEAD 判定须给出理由；FAIL 集合即待修清单。\n')
if len(sys.argv)>=3: out.close()
print(f'ops={len(ops)}')
