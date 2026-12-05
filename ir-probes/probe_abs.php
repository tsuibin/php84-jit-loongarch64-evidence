<?php
function f($x) { return abs($x); }
$r=[]; foreach ([1,-1,0x7fffffff,-2147483648] as $x) { $r[]=$x; $r[]=f($x); }
echo md5(serialize($r)),"\n";
