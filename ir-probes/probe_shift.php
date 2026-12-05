<?php
// Shift boundaries: 31/32/63 on 64-bit and masked to 32.
function f($x,$s) { return (($x << $s) & 0xffffffff); }
$r=[]; foreach ([1,0x7fffffff,0x80000000,-1] as $x) foreach ([0,1,31,32,63] as $s) { $r[]=f($x,$s); }
echo md5(serialize($r)),"\n";
