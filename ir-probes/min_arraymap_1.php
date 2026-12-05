<?php
// M1: bare closure call, no array_map
$f = fn($x) => $x * 2;
for($j=0;$j<2300;$j++) $r = $f(5);
echo "done\n";
