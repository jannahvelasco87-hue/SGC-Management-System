<?php require 'includes/db.php';
$r=one('SELECT o.*,b.name buyer,b.address,g.name grain FROM orders o JOIN buyers b ON b.id=o.buyer_id JOIN grain_types g ON g.id=o.grain_id WHERE o.id=?',[(int)($_GET['id']??0)]);
top('Order receipt');
if(!$r)echo '<div class="alert alert-danger">Receipt not found.</div>';else{
echo '<div class="panel receipt"><h2>Sintang Grains Cooperative</h2><table class="table">';
foreach(['Receipt no.'=>'SGC-'.str_pad($r['id'],5,'0',STR_PAD_LEFT),'Date'=>$r['ordered_at'],'Buyer'=>$r['buyer'],'Address'=>$r['address'],'Grain type'=>$r['grain'],'Quantity'=>kg($r['qty_kg']),'Status'=>ucfirst($r['status'])] as $k=>$v)echo "<tr><th>$k</th><td>".e($v).'</td></tr>';
echo '</table><p>Received by: ______________________</p><button class="btn btn-main no-print" id="print">Print receipt</button></div>';}
bottom();
