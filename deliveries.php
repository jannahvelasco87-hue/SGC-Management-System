<?php require 'includes/db.php';
handle(function($a){
 $old=$a==='add'?null:one("SELECT * FROM deliveries WHERE id=? AND status='active'",[(int)$_POST['id']]);
 need($a==='add'||$old,'This delivery is already void or does not exist.');
 if($a==='void'){q("UPDATE deliveries SET status='void' WHERE id=?",[$old['id']]);stock($old['grain_id'],-$old['qty_kg']);}
 else{$f=pick('farmers','farmer_id');$g=pick('grain_types','grain_id');$n=qty();
  if($old){stock($old['grain_id'],-$old['qty_kg']);q('UPDATE deliveries SET farmer_id=?,grain_id=?,qty_kg=? WHERE id=?',[$f,$g,$n,$old['id']]);}
  else q('INSERT INTO deliveries(farmer_id,grain_id,qty_kg,token) VALUES(?,?,?,?)',[$f,$g,$n,$_POST['token']]);
  stock($g,$n);}
 check_stock();});
top('Grain deliveries');
$ed=one("SELECT * FROM deliveries WHERE id=? AND status='active'",[(int)($_GET['edit']??0)]);
$s='%'.($_GET['s']??'').'%';
?>
<form method="post" class="panel row g-2"><?=hidden($ed?'edit':'add')?><input type="hidden" name="id" value="<?=$ed['id']??''?>">
<label class="col-md-4">Farmer<input class="form-control" type="number" name="farmer_id" list="fl" placeholder="Type Farmer ID" required autofocus value="<?=$ed['farmer_id']??''?>"></label>
<datalist id="fl"><?php foreach(all('SELECT * FROM farmers ORDER BY name') as $f)echo '<option value="'.$f['id'].'">'.e($f['name']).'</option>';?></datalist>
<label class="col-md-3">Grain type<select class="form-select" name="grain_id" required><?=options(all('SELECT id,name FROM grain_types'),$ed['grain_id']??0)?></select></label>
<label class="col-md-3">Quantity (kg)<input class="form-control" type="number" step="0.01" min="0.01" name="qty" required value="<?=$ed['qty_kg']??''?>"></label>
<div class="col-md-2 align-self-end"><button class="btn btn-main w-100"><?=$ed?'Save changes':'Record'?></button></div></form>
<form class="d-flex gap-2 mb-3"><input class="form-control" name="s" placeholder="Search farmer ID, name, grain or date" value="<?=e($_GET['s']??'')?>"><button class="btn btn-main">Search</button></form>
<div class="panel table-responsive"><table class="table"><tr><th>No.</th><th>Date</th><th>Farmer</th><th>Grain</th><th>Quantity</th><th>Actions</th></tr>
<?php foreach(all("SELECT d.*,f.name farmer,g.name grain FROM deliveries d JOIN farmers f ON f.id=d.farmer_id JOIN grain_types g ON g.id=d.grain_id WHERE CONCAT_WS(' ',f.id,f.name,g.name,d.delivered_at) LIKE ? ORDER BY delivered_at DESC,d.id DESC",[$s]) as $r){
echo "<tr><td>{$r['id']}</td><td>{$r['delivered_at']}</td><td>#{$r['farmer_id']} ".e($r['farmer']).'</td><td>'.e($r['grain']).'</td><td>'.kg($r['qty_kg']).'</td><td>';
if($r['status']=='void')echo 'Void';else echo '<div class="d-flex gap-1"><a class="btn btn-sm btn-alt" href="?edit='.$r['id'].'">Edit</a><form method="post" data-confirm="Void this delivery and deduct its stock?">'.hidden('void').'<input type="hidden" name="id" value="'.$r['id'].'"><button class="btn btn-sm btn-outline-danger">Void</button></form></div>';
echo '</td></tr>';}?></table></div><?php bottom();
