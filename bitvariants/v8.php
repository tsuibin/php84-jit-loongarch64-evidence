<?php
function bitwork($n) {
    $s = 0;
    for ($i = 1; $i <= $n; $i++) {
        $a = ($i << 3) & 0xff;
        $b = $i >> 2;
        $s = ($s + $a ^ $b | ($i << 1)) & 0x7fffffff;
    }
    return $s;
}
$r = 0;
for ($j = 0; $j < 200; $j++) {
    $r += bitwork(1000);
}
echo "bit ok r=$r\n";
