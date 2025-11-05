<?php
$dataFile = '../data/bureaus.json';
$bureaus = file_exists($dataFile) ? json_decode(file_get_contents($dataFile), true) : [];
if($_SERVER['REQUEST_METHOD']=='POST'){
  // add or update bureau
  $id = isset($_POST['id'])?intval($_POST['id']):0;
  $entry = [
    'id' => $id ? $id : (time()%100000),
    'name'=>$_POST['name'],
    'location'=>$_POST['location'],
    'lat'=>$_POST['lat']?floatval($_POST['lat']):null,
    'lng'=>$_POST['lng']?floatval($_POST['lng']):null,
    'rate'=>floatval($_POST['rate']),
    'max_limit'=>floatval($_POST['max_limit']),
    'contact'=>$_POST['contact']
  ];
  // replace if exists
  $found=false;
  foreach($bureaus as $i=>$b){ if($b['id']==$entry['id']){ $bureaus[$i]=$entry;$found=true;break; } }
  if(!$found) $bureaus[]=$entry;
  file_put_contents($dataFile, json_encode($bureaus, JSON_PRETTY_PRINT));
  header("Location: bureaus.php"); exit;
}
$edit = null;
if(isset($_GET['edit'])){
  foreach($bureaus as $b){ if($b['id']==intval($_GET['edit'])){ $edit=$b; break; } }
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Manage Bureaus</title><link rel="stylesheet" href="../assets/css/style.css"></head><body><div class="wrap"><h1>Manage Bureaus</h1>
<p><a href="index.php">Admin Home</a></p>
<form method="post" class="card form">
  <input type="hidden" name="id" value="<?= $edit ? $edit['id'] : '' ?>">
  <label>Name: <input name="name" value="<?= $edit ? htmlspecialchars($edit['name']) : '' ?>" required></label>
  <label>Location: <input name="location" value="<?= $edit ? htmlspecialchars($edit['location']) : '' ?>" ></label>
  <label>Latitude: <input name="lat" value="<?= $edit ? htmlspecialchars($edit['lat']) : '' ?>"></label>
  <label>Longitude: <input name="lng" value="<?= $edit ? htmlspecialchars($edit['lng']) : '' ?>"></label>
  <label>Rate: <input name="rate" value="<?= $edit ? htmlspecialchars($edit['rate']) : '' ?>" required></label>
  <label>Max limit: <input name="max_limit" value="<?= $edit ? htmlspecialchars($edit['max_limit']) : '' ?>" required></label>
  <label>Contact: <input name="contact" value="<?= $edit ? htmlspecialchars($edit['contact']) : '' ?>"></label>
  <button type="submit">Save</button>
</form>

<h2>Existing Bureaus</h2>
<?php foreach($bureaus as $b): ?>
  <div class="card"><strong><?=htmlspecialchars($b['name'])?></strong> - Rate: <?=htmlspecialchars($b['rate'])?> - Max: <?=htmlspecialchars($b['max_limit'])?> - <a href="bureaus.php?edit=<?=$b['id']?>">Edit</a></div>
<?php endforeach; ?>

</div></body></html>