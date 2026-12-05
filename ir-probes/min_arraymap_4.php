<?php
// M4: array_map with closure inside class method
class C { public function m(): void { $f=fn($x)=>$x*2; array_map($f,[1,2,3]); } }
$c=new C(); for($j=0;$j<2300;$j++) $c->m();
echo "done\n";
