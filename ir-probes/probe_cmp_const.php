<?php
// CMP with constants: distinguish EQ/NE/LT/LE/GT/GE so a wrong "<" cannot hide.
function f($x) {
  $a = ($x == 5) ? 1 : 0;
  $b = ($x != 5) ? 2 : 0;
  $c = ($x < 5) ? 4 : 0;
  $d = ($x <= 5) ? 8 : 0;
  $e = ($x > 5) ? 16 : 0;
  $g = ($x >= 5) ? 32 : 0;
  return $a+$b+$c+$d+$e+$g;
}
$r=[]; foreach ([4,5,6] as $x) { $r[]=$x; $r[]=f($x); }
echo md5(serialize($r)),"\n";
