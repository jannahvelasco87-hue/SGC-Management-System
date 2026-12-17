<?php require 'includes/db.php'; top('Monthly report');
$m=$_GET['m']??date('Y-m');if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$m))$m=date('Y-m');
$a="$m-01";$b=date('Y-m-d',strtotime("$a +1 month"));
$sum=fn($t,$d,$s,$g,$from,$to)=>(float)one("SELECT COALESCE(SUM(qty_kg),0) n FROM $t WHERE grain_id=? AND status='$s' AND $d>=? AND $d<?",[$g,$from,$to])['n'];
$rows=[];foreach(all('SELECT * FROM grain_types') as $g){
 $beg=$g['opening_stock_kg']+$sum('deliveries','delivered_at','active',$g['id'],'1000-01-01',$a)-$sum('orders','ordered_at','confirmed',$g['id'],'1000-01-01',$a);
 $in=$sum('deliveries','delivered_at','active',$g['id'],$a,$b);$out=$sum('orders','ordered_at','confirmed',$g['id'],$a,$b);
 $rows[]=[$g['name'],$beg,$in,$out,$beg+$in-$out];}
echo '<form class="d-flex gap-2 mb-3 no-print"><input type="month" class="form-control w-auto" name="m" value="'.$m.'"><button class="btn btn-main">View</button><button type="button" id="print" class="btn btn-alt">Print</button></form><div class="panel table-responsive"><h2>'.date('F Y',strtotime($a)).'</h2><table class="table"><tr><th>Grain</th><th>Beginning</th><th>Deliveries</th><th>Orders</th><th>Ending</th></tr>';
foreach($rows as $r)echo '<tr><td>'.e($r[0]).'</td><td>'.implode('</td><td>',array_map('kg',array_slice($r,1))).'</td></tr>';
$sets=[['label'=>'Deliveries','data'=>array_column($rows,2),'backgroundColor'=>'#795548'],['label'=>'Orders','data'=>array_column($rows,3),'backgroundColor'=>'#A67C52']];
echo '</table></div><div class="panel"><canvas data-labels="'.e(json_encode(array_column($rows,0))).'" data-sets="'.e(json_encode($sets)).'"></canvas></div><script src="assets/vendor/chart.umd.js"></script>';bottom();
