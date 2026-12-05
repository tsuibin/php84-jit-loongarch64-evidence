#!/bin/bash
set -e
P=${P:-/home/username/php84/php-8.4.28}
IR=$P/ext/opcache/jit/ir
gcc -O0 -g -DIR_TARGET_LOONGARCH64 -DIR_PHP \
  -I$IR -I$P/ext/opcache/jit -I$P/Zend -I$P/main -I$P/TSRM -I$P \
  -I$P/ext/date/lib -I/home/username/php84/usr/include \
  "$1" $IR/{ir.c,ir_cfg.c,ir_check.c,ir_dump.c,ir_emit.c,ir_gcm.c,ir_gdb.c,ir_patch.c,ir_perf.c,ir_ra.c,ir_save.c,ir_sccp.c,ir_strtab.c} \
  -o "$2"
