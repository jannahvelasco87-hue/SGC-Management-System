<?php require 'includes/db.php';
handle(function($a){global $db;
 if($a==='cancel'){$o=one("SELECT * FROM orders WHERE id=? AND status='confirmed'",[(int)$_POST['id']]);need($o,'Order is already cancelled.');
  q("UPDATE orders SET status='cancelled' WHERE id=?",[$o['id']]);stock($o['grain_id'],$o['qty_kg']);return;}
 $dup=one('SELECT id FROM orders WHERE token=?',[$_POST['token']??'']);if($dup)return 'receipt.php?id='.$dup['id'];
 $b=pick('buyers','buyer_id');$g=pick('grain_types','grain_id');$n=qty();
 $have=one('SELECT stock_kg FROM grain_types WHERE id=?',[$g])['stock_kg'];
 need($n<=$have,'Insufficient stock. Only '.kg($have).' is available.');
 q('INSERT INTO orders(buyer_id,grain_id,qty_kg,token) VALUES(?,?,?,?)',[$b,$g,$n,$_POST['token']]);$id=$db->insert_id;
 stock($g,-$n);check_stock();return "receipt.php?id=$id";});
top('Buyer orders');
?>
<form method="post" class="panel row g-2" data-confirm="Confirm this order?"><?=hidden('add')?>
<label class="col-md-4">Buyer (<a href="buyers.php">register new</a>)<select class="form-select" name="buyer_id" required><?=options(all('SELECT id,name FROM buyers ORDER BY name'))?></select></label>
<label class="col-md-4">Grain type (available)<select class="form-select" name="grain_id" id="grain" required><?php echo '<option value="">Select…</option>';foreach(all('SELECT * FROM grain_types') as $g)echo '<option value="'.$g['id'].'" data-stock="'.$g['stock_kg'].'">'.e($g['name']).' ('.kg($g['stock_kg']).')</option>';?></select></label>
<label class="col-md-2">Quantity (kg)<input class="form-control" type="number" step="0.01" min="0.01" name="qty" id="qty" required></label>
<div class="col-md-2 align-self-end"><button class="btn btn-main w-100">Place order</button></div></form>
<div class="panel table-responsive"><h2>Order history</h2><table class="table"><tr><th>No.</th><th>Date</th><th>Buyer</th><th>Grain</th><th>Quantity</th><th>Actions</th></tr>
<?php foreach(all('SELECT o.*,b.name buyer,g.name grain FROM orders o JOIN buyers b ON b.id=o.buyer_id JOIN grain_types g ON g.id=o.grain_id ORDER BY ordered_at DESC,o.id DESC') as $r){
echo "<tr><td>{$r['id']}</td><td>{$r['ordered_at']}</td><td>".e($r['buyer']).'</td><td>'.e($r['grain']).'</td><td>'.kg($r['qty_kg']).'</td><td class="d-flex gap-1"><a class="btn btn-sm btn-alt" href="receipt.php?id='.$r['id'].'">Receipt</a>';
if($r['status']=='confirmed')echo '<form method="post" data-confirm="Cancel order and return stock?">'.hidden('cancel').'<input type="hidden" name="id" value="'.$r['id'].'"><button class="btn btn-sm btn-outline-danger">Cancel</button></form>';else echo 'Cancelled';
echo '</td></tr>';}?></table></div><?php bottom();
