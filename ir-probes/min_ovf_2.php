<?php
// O2: addition only
function a($x){ $r=0; for($i=1;$i<=$x;$i++) $r+=$i; return $r; }
$r=0; for($j=0;$j<200;$j++) $r+=a(50);
printf("%.17g\n",$r);
