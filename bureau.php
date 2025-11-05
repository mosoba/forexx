<?php
function load_bureaus(){ return json_decode(file_get_contents('data/bureaus.json'), true); }
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$amount = isset($_GET['amount']) ? floatval($_GET['amount']) : 0;
$from = isset($_GET['from']) ? $_GET['from'] : 'USD';
$to = isset($_GET['to']) ? $_GET['to'] : 'KES';
$bureaus = load_bureaus();
$bureau = null;
foreach($bureaus as $b){ if($b['id']==$id){ $bureau = $b; break; } }
if(!$bureau){ header("Location: index.php"); exit; }
$converted = round($amount * $bureau['rate'],2);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title><?=htmlspecialchars($bureau['name'])?> - FXLink</title><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<?php include 'includes/header.php'; ?>
<main class="container">
  <h1><?=htmlspecialchars($bureau['name'])?></h1>
  <div class="card">
    <p><strong>Rate:</strong> <?=$bureau['rate']?></p>
    <p><strong>Max limit:</strong> <?=$bureau['max_limit']?></p>
    <p><strong>Location:</strong> <?=$bureau['location']?></p>
    <p><strong>Contact:</strong> <?=$bureau['contact']?></p>
    <p><strong>Amount:</strong> <?=htmlspecialchars($amount)?> <?=$from?> = <strong><?=$converted?> <?=$to?></strong></p>
    <form action="exchange.php" method="post">
      <input type="hidden" name="bureau_id" value="<?=htmlspecialchars($bureau['id'])?>">
      <input type="hidden" name="amount" value="<?=htmlspecialchars($amount)?>">
      <input type="hidden" name="from" value="<?=htmlspecialchars($from)?>">
      <input type="hidden" name="to" value="<?=htmlspecialchars($to)?>">
      <label>Your phone (for M-Pesa): <input name="phone" required placeholder="2547..."></label>
      <button type="submit">Proceed to Payment (M-Pesa stub)</button>
    </form>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
</body>
</html>
