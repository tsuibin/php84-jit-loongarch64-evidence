#!/usr/bin/env bash
# LoongArch 侧一键：重新生成 dump → 规范化 → 与 x86 oracle 逐行 diff
# 用法:  ./difftest.sh <解压后的 x86-oracle 目录> [php] [opcache.so]
# 目录约定: 在证据仓库根目录执行（需要 tools/normdump.py 与 fixture 文件）
set -u
X86=${1:?用法: ./difftest.sh <x86-oracle 目录> [php] [opcache.so]}
PHP=${2:-$HOME/php84/install-jit/bin/php}
OPC=${3:-$HOME/php84/install-jit/lib/php/extensions/no-debug-non-zts-20240924/opcache.so}
FIX=${FIX:-.}
ND=${ND:-tools/normdump.py}
OUT=${OUT:-la-out}
B="-d zend_extension=$OPC -d opcache.enable_cli=1"
mkdir -p "$OUT"

FILES="bitvariants/v1.php bitvariants/v8.php bitvariants/probe.php tools/repro-bit.php \
ir-probes/min_bit_1.php ir-probes/min_bit_4.php ir-probes/min_bit_5.php \
ir-probes/min_ovf_1.php ir-probes/min_ovf_2.php ir-probes/min_arraymap_2.php"

printf "%-24s %-12s %-8s %-10s %-12s %s\n" fixture behavior IR trace/ref lines/ref stage
fail=0
for f in $FILES; do
  n=$(echo "$f" | tr '/' '_' | sed 's/\.php$//')
  off=$(timeout 30 "$PHP" $B -d opcache.jit=off "$FIX/$f" 2>&1 | tail -1)
  on=$(timeout 30 "$PHP" $B -d opcache.jit=tracing -d opcache.jit_buffer_size=128M "$FIX/$f" 2>&1 | tail -1)
  timeout 60 "$PHP" $B -d opcache.jit=tracing -d opcache.jit_buffer_size=128M \
        -d opcache.jit_debug=16777216 "$FIX/$f" > "$OUT/$n.dump" 2>&1
  python3 "$ND" < "$OUT/$n.dump" > "$OUT/$n.norm"

  stage=$(grep -m1 -o 'after folding\|after SSA\|before RA' "$OUT/$n.dump" || echo 'STAGE?')
  trc=$(grep -c 'TRACE-[0-9]' "$OUT/$n.dump")
  xtrc=$(grep -c 'TRACE-N' "$X86/$n.norm")
  lines=$(wc -l < "$OUT/$n.norm")
  xlines=$(wc -l < "$X86/$n.norm")

  if [ "$on" = "$off" ]; then beh="behav-ok"; else beh="BEHAV-FAIL"; fail=1; fi
  if diff -q "$X86/$n.norm" "$OUT/$n.norm" >/dev/null 2>&1; then ir="IR-SAME"; else ir="IR-DIFF"; fi

  diff -u "$X86/$n.norm" "$OUT/$n.norm" > "$OUT/$n.diff" 2>&1
  printf "%-24s %-12s %-8s %-10s %-12s %s\n" "$n" "$beh" "$ir" "$trc/$xtrc" "$lines/$xlines" "$stage"
  [ "$beh" = "BEHAV-FAIL" ] && printf "    off=%s\n    on =%s\n" "$off" "$on"
done

echo
echo "判定规则:"
echo "  IR-SAME + BEHAV-FAIL  -> 后端错（范围: 发射函数/RA）"
echo "  IR-DIFF               -> 前端/优化/配置差异，先对齐参数再看行为"
echo "  IR-SAME + behav-ok    -> 该 fixture 后端清白"
echo "逐文件差异见 $OUT/*.diff"
exit $fail
