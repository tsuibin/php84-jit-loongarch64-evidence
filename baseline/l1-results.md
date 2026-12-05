# L1 handwritten-IR criteria — first results (2026-12-06)

观测对象：直接构造 IR 序列、经完整 ir_* 流水线发射并执行；断言 JIT 结果 == 期望值。
工具：tools/l1_ir_test.c（独立编译，链接 13 个 IR 源文件），build 命令见 tools/build-l1.sh。

## 原始输出（全文）
```
case=add_i64 f(10)=15 f(-3)=2 size=12
case=add_i32 f(10)=15 f(-3)=2 size=12
case=add_u32 f(10)=15 f(-3)=2 size=12
case=ctpop_u32 x=0xffffffffffffffff -> 0 ; x=0xffffffff -> 32 ; x=1 -> 1 size=128
case=ctpop_i32 x=0xffffffffffffffff -> 0 ; x=0xffffffff -> 32 ; x=1 -> 1 size=128
```

## 判定
- ADD_i64/i32/u32：PASS（f(10)=15、f(-3)=2，与解释器语义一致）。
- CTPOP_u32/i32：FAIL。输入 0xffffffffffffffff（I32 -1 的符号扩展形态）时 JIT 返回 0，
  正确值应为 32。输入 0xffffffff（零扩展形态）时返回 32，正确。
  这与静态契约中的 CTPOP 宽度缺陷一致，且是首次通过手写 IR 在运行时复现。
- 注意：0xffffffffffffffff 是作为 64 位实参传入 IR_I32/IR_U32 形参的；
  JIT 的函数入口是否对该形参做 32 位截断属于观测对象的一部分，本轮未单独验证。

## 意义
L1 判据可用：手写 IR → 发射 → 执行 → 数值断言的闭环已建立。
此前"FAIL-latent"的 CTPOP 缺陷现已升级为 L1 可见的 FAIL，
说明 L1 是阶段 2 metatest 所需的可行判据层。
