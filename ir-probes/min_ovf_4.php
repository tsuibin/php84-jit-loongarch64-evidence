<?php
// O4: single call, no accumulation loop
function m($x){ $r=1; for($i=1;$i<=$x;$i++) $r*=$i; return $r; }
printf("%.17g\n",m(50));
