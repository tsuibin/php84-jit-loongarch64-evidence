# PHP 8.4 Zend JIT LoongArch64 - P3/P4 evidence

Reproduction scripts, regression harness and raw evidence for:
- P3: repro-bit.php JIT=tracing r=9966 vs JIT off r=121239200
- P4: JIT=function spurious "Maximum execution time of 0 seconds exceeded"

evidence/ G0-G2 gate outputs; bitvariants/ 8 layout variants; tools/ harness; source/ backend files.
arrayMap callback segfault and ovf 100x mismatch are independent and untouched.
