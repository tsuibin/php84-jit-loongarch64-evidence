<?php
// B3: + and & but no shift/^/|
function f($n){ $s=0; for($i=1;$i<=$n;$i++){ $s=($s+$i)&0x7fffffff; } return $s; }
$r=0; for($j=0;$j<200;$j++) $r+=f(1000); echo "r=$r\n";
