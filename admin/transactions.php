<?php
$dataFile = '../data/transactions.json';
$txs = file_exists($dataFile) ? json_decode(file_get_contents($dataFile), true) : [];
?>
<!doctype html><html><head><meta charset="utf-8"><title>Transactions</title><link rel="stylesheet" href="../assets/css/style.css"></head><body><div class="wrap"><h1>Transactions</h1><p><a href="index.php">Admin Home</a></p><?php foreach($txs as $t): ?><div class="card"><strong>ID: <?=$t['id']?></strong><div>Amt: <?=$t['amount']?> <?=$t['from']?></div><div>Converted: <?=$t['converted']?> <?=$t['to']?></div><div>Fee: <?=$t['service_fee']?></div><div>Status: <?=$t['status']?></div></div><?php endforeach; ?></div></body></html>