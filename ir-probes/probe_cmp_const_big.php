<?php
// Same but with a constant > 0xfff (would need materialization even on x86 style).
function f($x) {
  return (($x == 100000) ? 1 : 0) + (($x < 100000) ? 2 : 0) + (($x >= 100000) ? 4 : 0);
}
$r=[]; foreach ([99999,100000,100001] as $x) { $r[]=$x; $r[]=f($x); }
echo md5(serialize($r)),"\n";
