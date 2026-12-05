#!/bin/bash
# Run each minimal probe with JIT on/off; compare last output line. 3 runs each for stability.
PHP=${PHP:-/home/username/php84/install-jit/bin/php}
OPC=${OPC:-/home/username/php84/install-jit/lib/php/extensions/no-debug-non-zts-20240924/opcache.so}
BASE="-d zend_extension=$OPC -d opcache.enable_cli=1"
fail=0
for f in "$@"; do
  on=""; off=""
  for i in 1 2 3; do
    o=$(timeout 20 $PHP $BASE -d opcache.jit=tracing -d opcache.jit_buffer_size=128M "$f" 2>&1 | tail -1)
    n=$(timeout 20 $PHP $BASE -d opcache.jit=off "$f" 2>&1 | tail -1)
    [ -z "$on" ] && on="$o" && off="$n"
  done
  if [ "$on" = "$off" ]; then echo "PASS $(basename $f) $on"; else echo "FAIL $(basename $f) ON=$on OFF=$off"; fail=1; fi
done
exit $fail
