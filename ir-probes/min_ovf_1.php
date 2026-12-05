<?php
// O1: multiplication only
function m($x){ $r=1; for($i=1;$i<=$x;$i++) $r*=$i; return $r; }
$r=0; for($j=0;$j<200;$j++) $r+=m(50);
printf("%.17g\n",$r);
