# x86 oracle — numerical results (provided 2026-12-06)

来源：用户提供的 x86 侧运行结果（PHP 8.4.28 x86_64）。
注意：仅数值结果，未附 x86 侧 IR dump，故阶段 0 的跨架构 dump difftest 仍 BLOCKED。

## x86 原始结果（逐字）
```
fixture 值
bitvariants/v1.php、v8.php、tools/repro-bit.php  r=121239200
bitvariants/probe.php  r=121239200 one=606196
min_bit_1 / min_bit_4 / min_bit_5  12800  /  200000  /  606196
min_ovf_1 / min_ovf_2  6.0828186403426505e+66  /  255000
min_arraymap_2.php  done，不崩
```

## 与 LA JIT=off 对照（本仓库归档的实测值）
| fixture | x86 | LA JIT off | 一致 |
|---|---|---|---|
| v1/v8/repro-bit | 121239200 | 121239200 | 是 |
| probe | 121239200 one=606196 | 121239200 one=606196 | 是 |
| min_bit_1 | 12800 | 12800 | 是 |
| min_bit_4 | 200000 | 200000 | 是 |
| min_bit_5 | 606196 | 606196 | 是 |
| min_ovf_1 | 6.0828186403426505e+66 | 6.0828186403426505e+66 | 是 |
| min_ovf_2 | 255000 | 255000 | 是 |
| min_arraymap_2 | done, 不崩 | done, 不崩 | 是 |

结论：数值 oracle 侧 LA 解释器路径与 x86 逐项一致；LA 的缺陷是 JIT 发射路径引入，
不是解释器或 PHP 语义差异。
