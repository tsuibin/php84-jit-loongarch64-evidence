<?php
class C { public function arrayMap(): void { $a=range(1,100); $f=fn($x)=>$x*2; array_map($f,$a); } }
$c=new C(); for($j=0;$j<300;$j++) $c->arrayMap(); for($j=0;$j<2000;$j++) $c->arrayMap(); echo "done\n";
