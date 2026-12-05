<?php
// Bitwise NOT with 32-bit mask, then sign/zero interpretation.
function f($x) { return (~$x) & 0xffffffff; }
$r=[]; foreach ([0,1,0x7fffffff,0x80000000,0xffffffff,-1] as $x) { $r[]=$x; $r[]=f($x); }
echo md5(serialize($r)),"\n";
