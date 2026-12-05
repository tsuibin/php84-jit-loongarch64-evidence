#include <stdio.h>
#include <stdint.h>
#include <stdlib.h>
#include <string.h>
void *_emalloc(size_t s){return malloc(s);}
void *_ecalloc(size_t n,size_t s){return calloc(n,s);}
void *_erealloc(void*p,size_t s){return realloc(p,s);}
void _efree(void*p){free(p);}
void *_emalloc_24(void){return malloc(24);}
void *_emalloc_32(void){return malloc(32);}
void *_emalloc_48(void){return malloc(48);}
void *_emalloc_64(void){return malloc(64);}
void *_emalloc_40(void){return malloc(40);}
void zend_jit_snapshot_handler(void *x, void *y){ (void)x;(void)y; }
#define IR_TARGET_LOONGARCH64 1
#define IR_PHP 1
#include "ir.h"
#undef _ir_CTX
#define _ir_CTX ctx
#include "ir_builder.h"

typedef int64_t (*fn_t)(int64_t);

int main(int argc, char **argv){
  ir_ctx context;
  ir_ctx *ctx = &context;
  ir_init(ctx, IR_FUNCTION|IR_OPT_FOLDING|IR_OPT_CFG|IR_OPT_CODEGEN, 256, 1024);
  ctx->ret_type = IR_I64;
  const char *tc = argc>1 ? argv[1] : "add_i64";
  ir_ref p;
  ir_ref v;
  ir_START();
  if (!strcmp(tc,"add_i64")) {
    p = ir_PARAM(IR_I64,"x",1); v = ir_ADD_I64(p, ir_CONST_I64(5));
  } else if (!strcmp(tc,"add_i32")) {
    p = ir_PARAM(IR_I32,"x",1); v = ir_ADD_I32(p, ir_CONST_I32(5));
  } else if (!strcmp(tc,"add_u32")) {
    p = ir_PARAM(IR_U32,"x",1); v = ir_ADD_U32(p, ir_CONST_U32(5));
  } else if (!strcmp(tc,"ctpop_u32")) {
    p = ir_PARAM(IR_U32,"x",1); v = ir_CTPOP_U32(p);
  } else if (!strcmp(tc,"ctpop_i32")) {
    p = ir_PARAM(IR_I32,"x",1); v = ir_CTPOP_I32(p);
  } else { fprintf(stderr,"unknown case %s\n",tc); return 2; }
  ir_RETURN(v);
  ir_END();
  fprintf(stderr,"PASS ir_build_def_use_lists\n"); ir_build_def_use_lists(ctx);
  fprintf(stderr,"PASS ir_sccp\n"); ir_sccp(ctx);
  fprintf(stderr,"PASS ir_build_cfg\n"); ir_build_cfg(ctx);
  fprintf(stderr,"PASS ir_build_dominators_tree\n"); ir_build_dominators_tree(ctx);
  fprintf(stderr,"PASS ir_find_loops\n"); ir_find_loops(ctx);
  fprintf(stderr,"PASS ir_gcm\n"); ir_gcm(ctx);
  fprintf(stderr,"PASS ir_schedule\n"); ir_schedule(ctx);
  fprintf(stderr,"PASS ir_match\n"); ir_match(ctx);
  fprintf(stderr,"PASS ir_assign_virtual_registers\n"); ir_assign_virtual_registers(ctx);
  fprintf(stderr,"PASS ir_compute_live_ranges\n"); ir_compute_live_ranges(ctx);
  fprintf(stderr,"PASS ir_coalesce\n"); ir_coalesce(ctx);
  fprintf(stderr,"PASS ir_reg_alloc\n"); ir_reg_alloc(ctx);
  fprintf(stderr,"PASS ir_schedule_blocks\n"); ir_schedule_blocks(ctx);
  size_t size=0;
  void *code = ir_emit_code(ctx, &size);
  if(!code){printf("emit failed status=%d\n",(int)ctx->status);return 1;}
  fn_t f=(fn_t)code;
  if (!strcmp(tc,"ctpop_u32") || !strcmp(tc,"ctpop_i32")) {
    printf("case=%s x=0xffffffffffffffff -> %ld ; x=0xffffffff -> %ld ; x=1 -> %ld size=%zu\n",
           tc,(long)f(0xffffffffffffffffUL),(long)f(0xffffffffUL),(long)f(1),size);
  } else {
    printf("case=%s f(10)=%ld f(-3)=%ld size=%zu\n",tc,(long)f(10),(long)f(-3),size);
  }
  return 0;
}
