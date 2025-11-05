<?php
// Exchange page — uses live rates via lib/exchange_rates.php (manual rates removed)
require_once __DIR__ . '/lib/exchange_rates.php';

$dataFile = __DIR__ . '/data/bureaus.json';
$bureaus = [];
if (file_exists($dataFile)) {
    $raw = file_get_contents($dataFile);
    $bureaus = json_decode($raw, true) ?: [];
}

// normalize deterministically (same logic as index.php) and build id map
$idMap = [];
foreach ($bureaus as &$b) {
    $b['id'] = $b['id'] ?? substr(md5(($b['name'] ?? '').'|'.($b['city'] ?? '').'|'.($b['notes'] ?? '')), 0, 12);
    $b['name'] = $b['name'] ?? 'Unknown Bureau';
    $b['city'] = $b['city'] ?? 'Unknown';
    $b['currency'] = $b['currency'] ?? 'KES'; // default target currency for bureau
    $b['fee'] = $b['fee'] ?? '';
    $b['hours'] = $b['hours'] ?? '';
    $b['notes'] = $b['notes'] ?? '';
    $idMap[$b['id']] = $b;
}
unset($b);

function find_bureau($idMap, $bureaus, $id) {
    if (!$id) return null;
    if (isset($idMap[$id])) return $idMap[$id];

    $decoded = urldecode($id);
    foreach ($bureaus as $b) {
        $hay = strtolower(($b['name'] ?? '') . ' ' . ($b['city'] ?? ''));
        if ($decoded && stripos($hay, strtolower($decoded)) !== false) {
            return $b;
        }
        $computed = substr(md5(($b['name'] ?? '').'|'.($b['city'] ?? '').'|'.($b['notes'] ?? '')), 0, 12);
        if ($id === $computed) return $b;
    }
    return null;
}

$bureauId = filter_input(INPUT_GET, 'bureau', FILTER_SANITIZE_STRING) ?: filter_input(INPUT_POST, 'bureau', FILTER_SANITIZE_STRING);
$bureau = $bureauId ? find_bureau($idMap, $bureaus, $bureauId) : null;

if ($bureauId && !$bureau) {
    error_log("exchange.php: bureau lookup failed for '{$bureauId}'");
}

// compute header live-example so we can display current market rate
if ($bureau) {
    $to_currency = strtoupper($bureau['currency'] ?? 'KES');
    $live_usd_to_target = fx_convert(1.0, 'USD', $to_currency);
} else {
    $to_currency = 'KES';
    $live_usd_to_target = null;
}

$errors = [];
$success = null;
$received = null;
$used_rate = null;

// Default source currency for user -> can be changed in the form
$from_currency = strtoupper(filter_input(INPUT_POST, 'from_currency', FILTER_SANITIZE_STRING) ?: filter_input(INPUT_GET, 'from', FILTER_SANITIZE_STRING) ?: 'USD');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amountRaw = filter_input(INPUT_POST, 'amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $amount = $amountRaw !== null ? (float)$amountRaw : 0.0;
    $from_currency = strtoupper(filter_input(INPUT_POST, 'from_currency', FILTER_SANITIZE_STRING) ?: $from_currency);

    if ($amount <= 0) $errors[] = 'Enter a valid amount.';
    if (!$bureau) $errors[] = 'Bureau not found.';

    if (empty($errors)) {
        $to_currency = strtoupper($bureau['currency'] ?? 'KES');

        // Use live API rate only
        $live_unit_rate = fx_convert(1.0, $from_currency, $to_currency);
        if ($live_unit_rate !== null) {
            $used_rate = (float)$live_unit_rate;
            $received = $amount * $used_rate;
            $rate_source = 'live';
        } else {
            $errors[] = "Live rate unavailable for {$from_currency} → {$to_currency}. Try again later.";
        }

        if (empty($errors)) {
            // ensure user amount <= bureau max
            if (isset($bureau['max_amount']) && $bureau['max_amount'] !== null && $amount > (float)$bureau['max_amount']) {
                $errors[] = 'Requested amount exceeds this bureau\'s maximum exchange limit: ' . number_format($bureau['max_amount'],2);
            } else {
                // compute service fee (use per-bureau percent or site default)
                $siteFeePercent = 0.0; // site-level fee (you can change)
                $bureauFee = isset($bureau['service_fee_percent']) ? (float)$bureau['service_fee_percent'] : 0.0;
                $totalFeePercent = $siteFeePercent + $bureauFee;
                $fee_amount = ($totalFeePercent/100.0) * $received;
                $net_received = $received - $fee_amount;

                // present breakdown to user
                $success = sprintf(
                  'Simulated: %.2f %s → %.2f %s (market rate: %s) — Fee: %s (%.2f%%) → You receive: %.2f %s',
                  $amount, $from_currency, $received, $to_currency, number_format($used_rate,6),
                  number_format($fee_amount,2), $totalFeePercent, $net_received, $to_currency
                );
            }
        }
    }
}

// Safe header/footer include if present
$hasHeader = file_exists(__DIR__ . '/includes/header.php');
$hasFooter = file_exists(__DIR__ . '/includes/footer.php');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>FXLink — Exchange</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php if ($hasHeader) { include 'includes/header.php'; } ?>

<main class="py-4">
  <div class="container">
    <a href="index.php" class="btn btn-sm btn-link mb-3">&larr; Back</a>

    <?php if (!$bureau): ?>
      <div class="alert alert-warning">Bureau not found. Select a valid bureau from the list.</div>
    <?php else: ?>
      <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-1"><?php echo htmlspecialchars($bureau['name']); ?></h5>
            <div class="meta"><?php echo htmlspecialchars($bureau['city']); ?> · <?php echo htmlspecialchars($bureau['hours'] ?: 'Hours N/A'); ?></div>
          </div>
          <div class="text-end">
            <div class="rate">
<?php
    if ($live_usd_to_target !== null) {
        echo htmlspecialchars(number_format((float)$live_usd_to_target, 6))
             . ' ' . htmlspecialchars($to_currency)
             . ' per USD <small class="text-muted">[live]</small>';
    } else {
        echo 'Live rates: ' . htmlspecialchars($to_currency) . ' <small class="text-muted">via API</small>';
    }
?>
            </div>
          </div>
        </div>

        <div class="meta"><?php echo $bureau['fee'] ? htmlspecialchars($bureau['fee']) : 'No fee'; ?></div>

        <?php if ($errors): ?>
          <div class="alert alert-danger mt-3">
            <?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?>
          </div>
        <?php endif; ?>

      </div>

      <?php if ($success): ?>
        <div class="alert alert-success">
          <?php echo htmlspecialchars($success); ?>
          <?php if ($received !== null): ?>
            <div class="mt-2 small text-muted">Simulated received amount: <?php echo htmlspecialchars(number_format($received,2)); ?></div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <!-- Form (live rates only) -->
      <form method="post" class="card p-3 mb-4">
        <input type="hidden" name="bureau" value="<?php echo htmlspecialchars($bureau['id']); ?>">

        <div class="row g-2 mb-3">
          <div class="col-12 col-md-6">
            <label class="form-label">From currency</label>
            <select name="from_currency" class="form-select form-select-sm form-control">
              <?php
                $common = ['USD','EUR','GBP','KES','UGX','TZS'];
                foreach ($common as $c) {
                  $sel = ($from_currency === $c) ? ' selected' : '';
                  echo "<option value=\"{$c}\"{$sel}>{$c}</option>";
                }
              ?>
            </select>
          </div>

          <div class="col-12 col-md-6">
            <label class="form-label">To (bureau)</label>
            <input class="form-control" type="text" value="<?php echo htmlspecialchars(strtoupper($bureau['currency'] ?? 'KES')); ?>" readonly>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Amount to exchange</label>
          <input name="amount" type="number" step="0.01" class="form-control" placeholder="e.g. 100.00" value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>" required>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit">Confirm Exchange</button>
          <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
        </div>
      </form>

    <?php endif; ?>
  </div>
</main>

<?php if ($hasFooter) { include 'includes/footer.php'; } ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
