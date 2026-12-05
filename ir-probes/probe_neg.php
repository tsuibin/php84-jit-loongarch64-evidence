<?php
// NEG at the 32-bit boundary.
function f($x) { return -$x; }
$r=[]; foreach ([1,-1,0x7fffffff,0x80000000,-2147483648] as $x) { $r[]=$x; $r[]=f($x); }
echo md5(serialize($r)),"\n";
