<?php require 'includes/db.php';
handle(function($a){
 if($a==='delete'){$g=one('SELECT * FROM grain_types WHERE id=?',[(int)$_POST['id']]);need($g&&$g['stock_kg']==0,'Only a grain type with zero stock and no transactions can be deleted.');q('DELETE FROM grain_types WHERE id=?',[$g['id']]);return;}
 $name=text('name');$r=$_POST['reorder']??'';need(is_numeric($r)&&$r>=0&&$r<=1000000,'Enter a valid low-stock level.');
 if($a==='edit')q('UPDATE grain_types SET name=?,reorder_kg=? WHERE id=?',[$name,$r,(int)$_POST['id']]);
 else{$o=$_POST['opening']??'';need(is_numeric($o)&&$o>=0&&$o<=1000000,'Enter a valid opening stock.');q('INSERT INTO grain_types(name,opening_stock_kg,stock_kg,reorder_kg) VALUES(?,?,?,?)',[$name,$o,$o,$r]);}});
top('Grain types');$ed=one('SELECT * FROM grain_types WHERE id=?',[(int)($_GET['edit']??0)]);
?>
<form method="post" class="panel row g-2"><?=hidden($ed?'edit':'add')?><input type="hidden" name="id" value="<?=$ed['id']??''?>">
<label class="col-md-4">Name<input class="form-control" name="name" maxlength="60" required value="<?=e($ed['name']??'')?>"></label>
<?php if(!$ed):?><label class="col-md-3">Opening stock (kg)<input class="form-control" type="number" step="0.01" min="0" name="opening" value="0" required></label><?php endif?>
<label class="col-md-3">Low-stock level (kg)<input class="form-control" type="number" step="0.01" min="0" name="reorder" required value="<?=$ed['reorder_kg']??1000?>"></label>
<div class="col-md-2 align-self-end"><button class="btn btn-main w-100"><?=$ed?'Save changes':'Add grain'?></button></div></form>
<div class="panel table-responsive"><table class="table"><tr><th>Grain</th><th>Stock</th><th>Low-stock level</th><th>Actions</th></tr>
<?php foreach(all('SELECT * FROM grain_types') as $g)echo '<tr><td>'.e($g['name']).'</td><td>'.kg($g['stock_kg']).'</td><td>'.kg($g['reorder_kg']).'</td><td class="d-flex gap-1"><a class="btn btn-sm btn-alt" href="?edit='.$g['id'].'">Edit</a><form method="post" data-confirm="Delete this grain type?">'.hidden('delete').'<input type="hidden" name="id" value="'.$g['id'].'"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>';?></table></div><?php bottom();
