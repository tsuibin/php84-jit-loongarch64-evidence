<?php
// B1: only << and & 0xff
function f($n){ $s=0; for($i=1;$i<=$n;$i++){ $s=($i<<3)&0xff; } return $s; }
$r=0; for($j=0;$j<200;$j++) $r+=f(1000); echo "r=$r\n";
