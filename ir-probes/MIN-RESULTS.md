# Minimal decomposition of the three known issues (2026-12-06)

All files run with JIT=tracing vs JIT=off, comparing last output line.

## Problem 1: arrayMap callback segfault
| file | shape | tracing 5 runs | off |
|---|---|---|---|
| min_arraymap_1.php | bare `$f(5)` x2300 | 5/5 pass | pass |
| min_arraymap_2.php | `array_map('g',...)` named function | 0/5, segfault | pass |
| min_arraymap_3.php | `array_map($closure,...)` no class | 0/5, segfault | pass |
| min_arraymap_4.php | closure inside class method | 0/5, segfault | pass |
| min_arraymap_5.php | multiple methods dynamic dispatch | 0/5, segfault | pass |

Conclusion: trigger is the **array_map internal-function call itself**, not closure identity,
not class scope, not dynamic dispatch. A direct closure call (M1) never crashes.
JIT=function mode on M2 gives the same spurious timeout as P4.

## Problem 2: ovf 100x mismatch
| file | shape | JIT on | JIT off |
|---|---|---|---|
| min_ovf_1.php | mul in function + outer accumulation | 3.04e64 | 6.08e66 BAD |
| min_ovf_2.php | add in function + outer accumulation | 1366 | 255000 BAD |
| min_ovf_3.php | mul inline, no function | 3.04e64 | 6.08e66 BAD |
| min_ovf_4.php | single function call, no outer loop | 3.04e64 | 3.04e64 OK |

Conclusion: the function body alone computes correctly; wrong values appear only when
the compiled function is called repeatedly from a JIT-compiled outer loop.
Even plain addition (O2) is affected, so this is not specific to multiplication overflow.

## Problem 3: bit r=9966
| file | shape | JIT on | JIT off |
|---|---|---|---|
| min_bit_1.php | `<<` and `&0xff` only | r=0 | r=12800 BAD |
| min_bit_2.php | `>>` and `|` only | r=144 | r=408400 BAD |
| min_bit_3.php | `+` and `&0x7fffffff` only | r=2080 | r=100100000 BAD |
| min_bit_4.php | `^` only | r=64 | r=200000 BAD |
| min_bit_5.php | full expression, **single call** | r=9966 | r=606196 BAD |
| min_bit_6.php | full expression, one outer call | r=9966 | r=606196 BAD |

Conclusion: the bug is in the **inner loop** — a single call to bitwork(1000) is already
wrong under JIT. All four operators (`<<`, `>>`, `|`, `^`, `&`, `+`) fail independently.
min_bit_5 with max_exit_counters=4 gives the correct 606196, with 6 gives 9966 —
same exit-counter threshold as the earlier P3 matrix.
