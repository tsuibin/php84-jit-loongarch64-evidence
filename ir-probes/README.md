# Minimal PHP probes for JIT backend defect localization

Each file targets one suspected defect with the smallest PHP-level method.
Run: `./run.sh probe_*.php` — compares last output line under JIT=tracing vs JIT=off.

## Results (2026-12-06, current build)

FAIL (PHP-visible, known issues):
- probe_arraymap.php — array_map closure callback segfault (8/8)
- probe_bit.php — r=9966 vs 121239200 (P3, trace-link/config sensitive)
- probe_ovf.php — 3.04e64 vs 6.08e66 (100x, known independent issue)

PASS (code-level defects exist but are NOT reachable from PHP-level code in this build):
- probe_cmp_const.php / _big.php — CMP with constants; no wrong value observed
- probe_not.php / probe_neg.php / probe_abs.php — 32-bit NOT/NEG/ABS; PHP longs are 64-bit so IR size==4 path not exercised
- probe_fcmp_nan.php — NaN comparisons; PHP-level compare uses own logic, fcmp.cne path not reached
- probe_shift.php — shift boundaries 31/32/63
- probe_ctpop.php — CTPOP is not emitted by zend_jit_ir.c (grep count 0); placeholder documenting unreachability

## Interpretation
A PASS means "this PHP-level pattern does not trigger the suspected code defect",
not "the backend code is correct". Static gaps (e.g. ir_emit_cmp_int lacking
op2_reg==IR_REG_NONE handling, LA CTPOP SWAR width defect) remain as documented TODOs.
