<?php
// IEEE: NaN != x must be true; LA uses ordered fcmp.cne -> false if that path is taken.
function f($a,$b) {
  return (($a == $b) ? 1 : 0) + (($a != $b) ? 2 : 0) + (($a < $b) ? 4 : 0);
}
$n=NAN; $r=[];
foreach ([[$n,1.0],[1.0,$n],[$n,$n],[1.0,2.0],[1.0,1.0]] as $p) { $r[]=f($p[0],$p[1]); }
echo md5(serialize($r)),"\n";
