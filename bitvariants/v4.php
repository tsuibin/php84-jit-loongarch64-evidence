<?php
function bitwork($n) {
    $s = 0;
    for ($i = 1; $i <= $n; $i++) {
        $s = ($s + (($i << 3) & 0xff) ^ ($i >> 2) | ($i << 1)) & 0x7fffffff;
    }
    return $s;
}
$r = 0; $last = 0;
for ($j = 0; $j < 200; $j++) { $v = bitwork(1000); $last = $v; $r += $v; }
echo "bit ok r=$r last=$last\n";
