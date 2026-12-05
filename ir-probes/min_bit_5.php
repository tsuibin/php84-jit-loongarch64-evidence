<?php
// B5: full expression but no outer accumulation
function f($n){ $s=0; for($i=1;$i<=$n;$i++){ $s=($s+(($i<<3)&0xff)^($i>>2)|($i<<1))&0x7fffffff; } return $s; }
echo "r=",f(1000),"\n";
