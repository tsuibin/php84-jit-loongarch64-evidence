# Baseline provenance (phase 0)

## Environment (observed 2026-12-06)
```
uname -m                    : loongarch64
uname -r                    : 6.6.52-1.12.lns23.loongarch64
gcc --version | head -1     : gcc (GCC) 12.3.0 20230508 (Loongnix OS 12.3.0-13)
PHP binary                  : /home/username/php84/install-jit/bin/php
PHP version                 : PHP 8.4.28 (cli) (built: Dec  4 2026 18:26:27) (NTS)
ELF                         : ELF 64-bit LSB executable, LoongArch ... BuildID[sha1]=002700591702238671e0d61026aa87b966bc4f96
opcache.so                  : /home/username/php84/install-jit/lib/php/extensions/no-debug-non-zts-20240924/opcache.so
```

## Source snapshot
```
dasc  : tsuibin/php84-jit-loongarch64 ir/ir_loongarch64.dasc @ 6047d2a38db1
header: tsuibin/php84-jit-loongarch64 ir/ir_emit_loongarch64.h @ d42d379716fb
```

## File md5 (local working copies)
ea2546fdc9b233fe1415b4bdab463ba2  ir_loongarch64.dasc
753881c7042aba492399211b1d025b5a  ir_emit_loongarch64.h

## Reproduction command (LA)
```
PHP=/home/username/php84/install-jit/bin/php
OPC=/home/username/php84/install-jit/lib/php/extensions/no-debug-non-zts-20240924/opcache.so
$PHP -d zend_extension=$OPC -d opcache.enable_cli=1 \
     -d opcache.jit=tracing -d opcache.jit_buffer_size=128M \
     -d opcache.jit_debug=16777216 /tmp/looponly.php \
  | tools/normdump.py > baseline/la_looponly_norm_N.txt
```

## G0 result (LA side only)
```
run1 raw_lines=157 norm_lines=157 md5=569cc5cc638b28450354bf2145bd2e44
run2 raw_lines=157 norm_lines=157 md5=569cc5cc638b28450354bf2145bd2e44
diff -u norm_1 norm_2 : rc=0
```

## BLOCKED: x86 oracle
No x86 PHP binary and no qemu-x86_64 in this environment (only loongarch64 binaries).
The x86 side of the baseline cannot be generated here. Needed: an x86_64 PHP 8.4.28
with the same configure flags and opcache build, or a cross-run service. Without it,
no cross-architecture normalized IR diff can be produced.
