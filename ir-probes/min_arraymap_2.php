<?php
// M2: array_map with named function (no closure)
function g($x){ return $x*2; }
for($j=0;$j<2300;$j++) $r = array_map('g',[1,2,3]);
echo "done\n";
