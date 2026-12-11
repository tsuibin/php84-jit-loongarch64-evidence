# LG200 / loonggpu 驱动栈只读审计（2026-12-08）

范围：四个 phorcys 仓库的状态核查 + v2 驱动栈 intrinsics 对照 LoongArch ISA 文档。
方式：GitHub API + codeload 整包下载，全部只读，未改任何仓库。

## 1. 仓库状态（api.github.com/repos）

| 仓库 | 默认分支 | stars/forks | size_KB | 最近 push | license |
|---|---|---|---|---|---|
| unofficial-loongarch-intrinsics-guide | master | 0/0 | 2678 | 2026-12-09 | MIT |
| loonggpu-kernel-dkms | lg200_oss_v2_packed | 1/0 | 2574 | 2026-12-11 | 无 |
| libdrm-loonggpu | lg200_oss_dev | 1/1 | 9181 | 2026-12-09 | 无 |
| mesa-loonggpu | lg200_oss_v2_packed | 2/1 | 514465 | 2026-12-11 | 无 |

分支：intrinsics guide 有 master / lg200_wip / lbt_dev / fix_fnmadd_typo；
内核 v2 分支 17 个（含 aosc/*、xry111/* 内核适配、lg200_oss_dev/v2_packed）；
libdrm 仅 lg200_oss_dev；mesa 有 lg200_oss_dev / lg200_oss_v2_packed。

最近提交（默认分支）：内核 v2 主线集中在 2026-11-28..12-10（contract suites、
smoke/verification harness、硬件 probe、EXEC VM lock contention 修复）；mesa v2
12-10/12-11 多在 lco 优化（FP32 min/max NaN、插值系数、UBO 处理）与显式提交作用域。

## 2. intrinsics 使用审计

- 内核驱动 v2（207 个 .c/.h）：grep __lsx_/__lasx_/__loongarch_* → 0 命中。
  唯一内联汇编在 tools/probe/lgalias.c。主体是标准内核 API + drm_gpuvm/drm_exec。
- mesa v2：LSX intrinsics 只出现在 `src/util/xxhash.h`（通用 xxhash 的 LoongArch
  SIMD 加速），用到 8 个：__lsx_vld / vxor_v / vsrli_d / vmulwev_d_wu /
  vshuf4i_w / vadd_d / vslli_d / vreplgr2vr_w。全部在 lg200_wip guide 中有对应条目
  （code/<name>.cpp/.h），属标准 LSX（非 LG200 特有 GPU 指令）。
- 结论：v2 驱动栈的 host 侧代码没有直接使用 LG200 特有 GPU intrinsics
  （atomic_sm_* / atomic_v_buff_* / load_v_flat_* 等）；那些在 guide 的 code/lg200/
  下有定义（2227 个 gpu/lg200 相关路径），但不在驱动 C 代码里出现。GPU 指令由
  mesa 编译器后端经 `src/loonggpu/isa/lg200.xml` 生成，而非手写 intrinsic。

## 3. guide 结构校验 + mesa 交叉校验（实际运行）

命令：`python3 check_gpu.py --mesa ../mesa-loonggpu.../src/loonggpu/isa/lg200.xml`
输出：`check_gpu: 768 rows, 12 formats, 7 families, 33 state blocks - all invariants hold`
check_gpu.py 共 10 项检查全部执行通过：masks/formats/families/index_coverage/
state_map/nav_and_links/figures/codec_consistency/generator_links/mesa 交叉。

## 4. guide 历史缺陷（脚本自述，非本轮观测）

check_gpu.py 头部明确记载：GPU 章节曾有 9 行掩码转录错误，其中 4 行满足全部内部
不变量、只有与 mesa 独立转录的 lg200.xml 交叉比对才暴露；flat memory 形式 vendor
汇编器实际置 lo[30](bl1)/hi[28]（u16/i16 还置 hi[29]），而 artifact 把这些位标成
parameter/reserved，导致 guide 与 driver 都生成被 vendor MCSDisassembler 拒绝的词。
MESA_KNOWN_DIVERGENCE 列出 41 个 flat 形式作为已知差异（atomic_v_flat_*、
load_v_flat_*、store_v_flat_*），在 driver 表修正前预期不一致。

## 5. 溯源链验证（实测）

mesa `src/loonggpu/isa/pinned/provenance.json` 记录：
- upstream: jiegec/unofficial-loongarch-intrinsics-guide
- revision: 90e1824786a52ee63683518aa3addb6c10143be2
- code/lg200-instructions.tsv sha256: 2d285998167d3472fccda4d7f71065082bc17cf4d2910894febf8cec12fd10e3

实测 guide `lg200_wip` 分支该文件 sha256 = 2d285998...，与 provenance 完全一致（MATCH）。
注意：mesa 的 pinned/lg200-encoding.tsv 是 guide tsv 的 20 列投影（guide 为 26 列，
去掉 description/semantic_model 等），两者 md5 不同属正常，不是漂移。

## 未覆盖 / TODO
- 未对 mesa 编译器生成的 LG200 机器码与卷一 ISA 逐条比对（需要构建 mesa + 运行
  check_flat_encoding.py / check_buffer_encoding.py 的硬件依赖）。
- guard/控制流相关 guide 项（check_gpu.py 注释里 "deliberately not checked" 的
  operand_layout 全字段）未逐项验证。
