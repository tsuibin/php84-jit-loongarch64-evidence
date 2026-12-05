<?php
// Known ovf line: 100x mismatch under JIT.
function m($x){ $r=1; for($i=1;$i<=$x;$i++) $r*=$i; return $r; }
function a($x){ $r=0; for($i=1;$i<=$x;$i++) $r+=$i; return $r; }
$r=0; for($j=0;$j<200;$j++){ $r+=m(50); $r+=a(50); }
printf("%.17g\n",$r);
