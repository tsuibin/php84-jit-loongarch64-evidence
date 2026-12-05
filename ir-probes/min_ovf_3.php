<?php
// O3: multiplication in loop, no function
$r=0; for($j=0;$j<200;$j++){ $p=1; for($i=1;$i<=50;$i++) $p*=$i; $r+=$p; }
printf("%.17g\n",$r);
