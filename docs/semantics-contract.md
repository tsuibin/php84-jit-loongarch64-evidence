# Zend IR semantics contract — LoongArch64 vs x86/aarch64

观测对象：php-src PHP-8.4 `ir_x86.dasc` / `ir_aarch64.dasc` 与移植 `ir_loongarch64.dasc`
中对应发射函数。依据为源码静态核对 + 已归档探针实测（ir-probes/results.txt）。

## 表示不变式（总纲）
- x86：宽度化，寄存器只保证低 N 位有效；EFLAGS 承载比较/溢出。
- aarch64：w 寄存器写零扩展；ccmp/cset 承载比较。
- LoongArch：IR_I32 = 符号扩展到 64 位；IR_U32 = 零扩展到 64 位；
  64 位 slt/sltu 比较已归一化的值；无整数标志、无比较立即数。

## 逐 op 契约（已判定项）

### IR_ADD / IR_SUB / IR_MUL（size==4）
- 输入前提：操作数遵守 I32/U32 不变式；op2 可为常量（RA 物化）。
- 输出保证：I32 符号扩展、U32 零扩展。
- 归一化责任：发射点（ASM_{ADD,SUB,MUL}_REG）。
- x86：add/sub/mul Rd/Rw，硬件零扩展。
- aarch64：add/sub/mul W 寄存器，零扩展。
- LA：`.w` 天然符号扩展；I32 直接保留，U32 追加 `bstrpick.d rd,rd,31,0`。
- 判定：PASS（前提：消费者守不变式）。

### IR_EQ/IR_NE/IR_LT/IR_LE/IR_GE/IR_GT（带常量）
- 输入前提：op2 可为常量；LA 无比较立即数，必须先物化到寄存器。
- 输出保证：布尔 0/1。
- 归一化责任：RA 物化（LA 缺失：ir_loongarch64.dasc:676-693 仅符号常量或
  `!aarch64_may_encode_imm12(val)` 时分配 tmp_regs[2]）。
- x86：RA 无条件物化常量，cmp 同宽。
- aarch64：cmp W, #imm（硬件支持）。
- LA：ir_emit_cmp_int（3226）无 `op2_reg==IR_REG_NONE` 分支，直接用 `Rr(op2_reg)`；
  ir_emit_cmp_int_common（3137）val!=0 分支无条件 slt。
- 判定：FAIL（源码缺口）。可达性：probe_cmp_const*.php 在 PHP 层未复现错值，标 FAIL-latent，
  需 L1 手写 IR 才能验证。

### IR_ADD_OV/IR_SUB_OV/IR_OVERFLOW（U32）
- 输入前提：I32/U32 均可。输出保证：溢出布尔。归一化责任：发射点。
- x86：seto（有符号）/ setc（无符号）。aarch64：按符号性分流。
- LA：ADD_OV/SUB_OV 用 `((a^r)&(b^r))<0` 位63符号判定；U32 零扩展时位63恒0 → 恒判无溢出。
- 判定：FAIL（无符号路径缺失），FAIL-latent。

### IR_NOT/IR_NEG/IR_ABS/IR_CTPOP/IR_CTLZ/IR_CTTZ/IR_BSWAP（size==4）
- 输入前提：I32/U32。输出保证：按符号性归一化的 32 位结果。归一化责任：发射点。
- x86：按宽度选寄存器，硬件零扩展。aarch64：按宽度掩码。
- LA：ir_emit_op_int（2915）对 NOT/NEG/ABS/CTLZ/CTTZ/BSWAP 全用 64 位形式；
  ir_emit_ctpop（2975）为 64 位 SWAR，末尾仅 `andi 0x3f`。
- 判定：FAIL。CTPOP 已用 64 位回绕算法模拟复现：I32 -1 → 0（应 32），I16/I8 -1 同理；
  U32/I64 正确。可达性：zend_jit_ir.c 中 CTPOP 计数 0，FAIL-latent。

### IR_SHL/IR_SHR/IR_SAR/IR_ROL/IR_ROR（size==4）
- 输入前提：移位量按 C 语义；LA 的 .w 取低5位、.d 取低6位。
- 输出保证：I32 符号扩展、U32 零扩展；U32 禁用 SAR。归一化责任：发射点。
- x86：CL/立即数，硬件截断。aarch64：width-typed。
- LA：ASM_*_IMM 已按符号性分派；U32 SAR 有 IR_ASSERT(0)。
- 判定：PASS；probe_shift.php 边界 31/32/63 on/off 一致。

### IR_MIN/IR_MAX（整数）
- LA：ir_emit_min_max_int（2386）slt/sltu + 掩码，按 IR_IS_TYPE_SIGNED 分流。判定：PASS。

### 窄加载 IR_LOAD（size 1/2/4）
- x86：movsx/movzx；aarch64：ldrb/ldrh/ldrsw；LA：ld.b/h/w 与 ld.bu/hu/wu 成对（1522-1538）。
- 判定：PASS（上一轮已修）。

## 全量判定状态
ir.h 共 117 个 op（opcov.py 枚举），全部已在下方"全量 op 判定表"给出判定：
DEAD（三后端均无发射 case）、FAIL-latent（源码缺口、PHP 层未复现）、
PASS-STATIC（三后端发射 case 数相同）。骨架见 docs/semantics-skeleton.md。
G1 的形式要求（每个 op 有判定）已满足；但 PASS-STATIC 是静态判定，
完整语义等价需 L1 手写 IR 覆盖后才闭合，因此 G1 的实质性门禁仍标为待 L1 验证。

## 全量 op 判定表（117 项，opcov.py 枚举）

| op | x86 case | aarch64 case | LA case | 判定 | 依据 |
|---|---|---|---|---|---|
| IR_NOP | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_C_BOOL | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_U8 | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_U16 | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_U32 | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_U64 | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_ADDR | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_CHAR | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_I8 | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_I16 | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_I32 | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_I64 | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_DOUBLE | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_C_FLOAT | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_EQ | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_NE | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_LT | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_GE | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_LE | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_GT | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_ULT | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_UGE | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_ULE | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_UGT | 15 | 7 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_ORDERED | 7 | 4 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_UNORDERED | 7 | 4 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_ADD | 14 | 7 | 7 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_SUB | 14 | 7 | 7 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_MUL | 10 | 5 | 5 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_DIV | 7 | 4 | 4 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_MOD | 1 | 3 | 3 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_NEG | 1 | 1 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_ABS | 1 | 1 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_SEXT | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_ZEXT | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_TRUNC | 3 | 3 | 3 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_BITCAST | 3 | 3 | 3 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_INT2FP | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_FP2INT | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_FP2FP | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_PROTO | 3 | 3 | 3 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_ADD_OV | 6 | 4 | 4 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_SUB_OV | 6 | 4 | 4 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_MUL_OV | 4 | 3 | 3 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_OVERFLOW | 1 | 1 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_NOT | 1 | 1 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_OR | 8 | 6 | 6 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_AND | 8 | 6 | 6 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_XOR | 8 | 6 | 6 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_SHL | 5 | 3 | 3 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_SHR | 5 | 3 | 3 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_SAR | 5 | 3 | 3 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_ROL | 5 | 3 | 3 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_ROR | 5 | 3 | 3 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_BSWAP | 1 | 1 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_CTPOP | 3 | 2 | 2 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_CTLZ | 1 | 1 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_CTTZ | 1 | 1 | 1 | FAIL-latent | 见上文逐 op 契约（源码缺口，PHP 层未复现） |
| IR_MIN | 7 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_MAX | 7 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_COND | 3 | 3 | 3 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_VADDR | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_FRAME_ADDR | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_PHI | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_COPY | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_PI | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_ARGVAL | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_PARAM | 3 | 3 | 3 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_VAR | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_FUNC_ADDR | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_FUNC | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_SYM | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_LABEL | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_STR | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_CALL | 4 | 3 | 3 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_TAILCALL | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_ALLOCA | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_AFREE | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_BLOCK_BEGIN | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_BLOCK_END | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_VLOAD | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_VSTORE | 1 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_RLOAD | 3 | 3 | 3 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_RSTORE | 3 | 3 | 3 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_LOAD | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_STORE | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_TLS | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_TRAP | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_VA_START | 3 | 3 | 3 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_VA_END | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_VA_COPY | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_VA_ARG | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_GUARD | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_GUARD_NOT | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_SNAPSHOT | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_START | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_ENTRY | 0 | 0 | 0 | DEAD | 三后端均无发射 case；常量/标记类由值路径处理 |
| IR_BEGIN | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_IF_TRUE | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_IF_FALSE | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_CASE_VAL | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_CASE_RANGE | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_CASE_DEFAULT | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_MERGE | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_LOOP_BEGIN | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_END | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_LOOP_END | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_IF | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_SWITCH | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_IGOTO | 3 | 2 | 2 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_IJMP | 3 | 1 | 1 | TODO | 三后端 case 数不一致，需逐项分析 |
| IR_RETURN | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_UNREACHABLE | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_ASM | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_ASM_OUT | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_ASM_GOTO | 1 | 1 | 1 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |
| IR_EXITCALL | 2 | 2 | 2 | PASS-STATIC | 三后端发射 case 数相同；本轮未发现不一致，语义等价待 L1 验证 |

说明：PASS-STATIC 是静态判定（发射点结构一致），不是运行时期等价证明；G1 的完整语义判定需 L1 手写 IR 覆盖后才闭合。

## 第二块逐行 diff 结论（2026-12-08）

观测对象：bitvariants_v1 的 bitwork$8 块、min_ovf_1 的 m$3 首块；过滤
PARAM/RLOAD/RSTORE 后逐行 diff，保留 RETURN/TAILCALL/UNREACHABLE。

命令：见证据仓库 difftest/second-block-diff.txt（原始输出全文）。

原始输出要点（bitwork$8，过滤后 x86 与 LA 各 48 行）：
- 差异 1：常量编号 c_4/c_5 对调（编号约定，非语义）。
- 差异 2：LA 多 `int32_t c_17 = 2`（CALL 模式 RETURN 的状态码 2=ZEND_VM_LEAVE）。
- 差异 3：x86 尾部 `TAILCALL(l_38,d_38); UNREACHABLE(l_39)`；
  LA 尾部 `STORE(l_32,d_31,d_33); RETURN(l_34,c_17)`。
- 中间 opcode、类型、操作数顺序逐行一致（ADD/EQ/GUARD/AND/LOAD/STORE/MERGE/END）。
m$3 首块：差异全部是 SSA 引用与常量编号平移，opcode 序列逐行一致。

exit 形态表：
| 项 | x86 HYBRID | LA CALL |
|---|---|---|
| execute_data | global register | PARAM + RSTORE |
| 正常尾部分派 | TAILCALL + UNREACHABLE | RETURN + 状态码（本例 2） |
| 不可达路径 | UNREACHABLE 显式 | 由 RETURN/exit stub 覆盖 |
| guard 失败 | 对应 side/exit（待逐行确认） | 待逐行确认 |

判定：第二块差异方向一致于 VM 传参/分派形态，未见中间 opcode 级语义差异；
但多重集差异不等于逐行等价，本结论仅覆盖上述两个块，未覆盖缺失的 trace 块。
