<?php
// M3: array_map with closure, no class
$f = fn($x) => $x * 2;
for($j=0;$j<2300;$j++) $r = array_map($f,[1,2,3]);
echo "done\n";
