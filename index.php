<?php require 'includes/db.php'; top('Manager dashboard');
$g=all('SELECT * FROM grain_types');
foreach($g as $x)if($x['stock_kg']<=$x['reorder_kg'])echo '<div class="alert alert-warning">Low stock: '.e($x['name']).' has '.kg($x['stock_kg']).' left.</div>';
echo '<div class="row g-3 mb-3">';foreach($g as $x)echo '<div class="col-sm-6 col-xl-3"><div class="stat">'.e($x['name']).'<strong>'.kg($x['stock_kg']).'</strong></div></div>';echo '</div>';
echo '<div class="panel"><h2>Current inventory</h2><canvas data-labels="'.e(json_encode(array_column($g,'name'))).'" data-sets="'.e(json_encode([['label'=>'Stock (kg)','data'=>array_column($g,'stock_kg'),'backgroundColor'=>'#795548']])).'"></canvas></div>';
$t=all("SELECT d.delivered_at at,'Delivery' type,f.name who,g.name grain,d.qty_kg,d.status FROM deliveries d JOIN farmers f ON f.id=d.farmer_id JOIN grain_types g ON g.id=d.grain_id UNION ALL SELECT o.ordered_at,'Order',b.name,g.name,o.qty_kg,o.status FROM orders o JOIN buyers b ON b.id=o.buyer_id JOIN grain_types g ON g.id=o.grain_id ORDER BY at DESC LIMIT 8");
echo '<div class="panel table-responsive"><h2>Recent transactions</h2><table class="table"><tr><th>Date</th><th>Type</th><th>Name</th><th>Grain</th><th>Quantity</th><th>Status</th></tr>';
foreach($t as $r)echo '<tr><td>'.implode('</td><td>',array_map('e',[$r['at'],$r['type'],$r['who'],$r['grain'],kg($r['qty_kg']),$r['status']])).'</td></tr>';
echo '</table></div><script src="assets/vendor/chart.umd.js"></script>';bottom();
