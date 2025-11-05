<?php
// Simple admin portal (no auth) - demo only
$bureaus = json_decode(file_get_contents('../data/bureaus.json'), true);
?>
<!doctype html><html><head><meta charset="utf-8"><title>Admin - FXLink</title><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="../assets/css/style.css"></head><body><div class="wrap"><h1>Admin - FXLink (Demo)</h1><p><a href="bureaus.php">Manage Bureaus</a> | <a href="transactions.php">Transactions</a></p></div></body></html>