<?php
// M5: multiple methods, dynamic dispatch (original shape)
class C {
  public function m(): void { $f=fn($x)=>$x*2; array_map($f,[1,2,3]); }
  public function other(): void { $s=0; for($i=0;$i<10;$i++) $s+=$i; }
}
$c=new C(); for($j=0;$j<2300;$j++) $c->m();
echo "done\n";
