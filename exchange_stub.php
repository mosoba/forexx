<?php
// Minimal exchange/transfer stub: shows breakdown and saves a pending transaction.
// Not a production payment integration. For production integrate a payment/transfer provider.

require_once __DIR__ . '/lib/exchange_rates.php';

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $osm_id = $_GET['osm_id'] ?? '';
    $name = $_GET['name'] ?? 'Exchange';
    $amount = isset($_GET['amount']) ? (float)$_GET['amount'] : 0.0;
    $from = strtoupper($_GET['from'] ?? 'USD');
    $to = strtoupper($_GET['to'] ?? 'USD');

    $converted = $amount > 0 ? fx_convert($amount, $from, $to) : null;
    $siteFeePercent = 0.75;
    $bureauFeePercent = 0.0; // could be loaded from meta if present
    $totalFeePercent = $siteFeePercent + $bureauFeePercent;
    $fee_amount = $converted !== null ? ($totalFeePercent/100.0)*$converted : null;
    $net = $converted !== null ? $converted - $fee_amount : null;
    ?>
    <!doctype html><html><head><meta charset="utf-8"><title>Confirm Exchange</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="p-4">
      <div class="container">
        <h3>Confirm exchange at <?php echo htmlspecialchars($name); ?></h3>
        <dl class="row">
          <dt class="col-sm-4">You send</dt><dd class="col-sm-8"><?php echo number_format($amount,2) . ' ' . htmlspecialchars($from); ?></dd>
          <dt class="col-sm-4">Market converted</dt><dd class="col-sm-8"><?php echo $converted!==null?number_format($converted,2).' '.$to:'N/A'; ?></dd>
          <dt class="col-sm-4">Service fee</dt><dd class="col-sm-8"><?php echo number_format($totalFeePercent,2); ?>% (<?php echo $fee_amount!==null?number_format($fee_amount,2).' '.$to:''; ?>)</dd>
          <dt class="col-sm-4">You receive</dt><dd class="col-sm-8"><?php echo $net!==null?number_format($net,2).' '.$to:'N/A'; ?></dd>
        </dl>

        <form method="post">
          <input type="hidden" name="osm_id" value="<?php echo htmlspecialchars($osm_id); ?>">
          <input type="hidden" name="name" value="<?php echo htmlspecialchars($name); ?>">
          <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
          <input type="hidden" name="from" value="<?php echo htmlspecialchars($from); ?>">
          <input type="hidden" name="to" value="<?php echo htmlspecialchars($to); ?>">
          <div class="mb-3">
            <label class="form-label">Your phone / account for transfer</label>
            <input name="recipient" class="form-control" required>
          </div>
          <button class="btn btn-primary" type="submit">Initiate transfer (stub)</button>
          <a class="btn btn-secondary" href="index.php">Cancel</a>
        </form>
      </div>
    </body></html>
    <?php
    exit;
}

// POST: create a simple pending transaction record (file)
if ($method === 'POST') {
    $osm_id = $_POST['osm_id'] ?? '';
    $name = $_POST['name'] ?? 'Exchange';
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.0;
    $from = strtoupper($_POST['from'] ?? 'USD');
    $to = strtoupper($_POST['to'] ?? 'USD');
    $recipient = trim($_POST['recipient'] ?? '');

    $converted = $amount > 0 ? fx_convert($amount, $from, $to) : null;
    $siteFeePercent = 0.75;
    $bureauFeePercent = 0.0;
    $totalFeePercent = $siteFeePercent + $bureauFeePercent;
    $fee_amount = $converted !== null ? ($totalFeePercent/100.0)*$converted : null;
    $net = $converted !== null ? $converted - $fee_amount : null;

    $tx = [
      'id' => uniqid('tx_'),
      'osm_id' => $osm_id,
      'bureau_name' => $name,
      'amount' => $amount,
      'from' => $from,
      'to' => $to,
      'converted' => $converted,
      'fee' => $fee_amount,
      'net_received' => $net,
      'recipient' => $recipient,
      'status' => 'pending',
      'created' => time(),
    ];

    $txFile = __DIR__ . '/data/transactions.json';
    $all = [];
    if (file_exists($txFile)) {
        $all = json_decode(file_get_contents($txFile), true) ?: [];
    }
    $all[] = $tx;
    file_put_contents($txFile, json_encode($all, JSON_PRETTY_PRINT));

    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!doctype html><html><head><meta charset="utf-8"><title>Transfer started</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="p-4">
      <div class="container">
        <div class="alert alert-success">Transaction created (stub). ID: <?php echo htmlspecialchars($tx['id']); ?></div>
        <p>Keep in mind this is a stub. Integrate a payments provider for real transfers.</p>
        <a class="btn btn-primary" href="index.php">Back to search</a>
      </div>
    </body></html>
    <?php
    exit;
}