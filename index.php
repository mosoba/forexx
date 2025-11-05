<?php
// index.php — show cities near user via Overpass when coords provided
require_once __DIR__ . '/lib/exchange_rates.php';
require_once __DIR__ . '/lib/geo_overpass.php';

// Inputs: amount, from (source), to (target), optional lat/lng or city
$amount = isset($_GET['amount']) ? (float)$_GET['amount'] : 0.0;
$fromCurrency = strtoupper(trim($_GET['from'] ?? 'USD'));
$toCurrency = strtoupper(trim($_GET['to'] ?? 'USD'));
$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
$cityParam = isset($_GET['city']) ? trim($_GET['city']) : '';

// site-level fee percent (platform takes this on top of bureau fee)
$siteFeePercent = 0.75; // change as needed

// fetch exchange points depending on user input
$exchanges = [];
if ($cityParam !== '') {
    $exchanges = find_exchanges_for_city($cityParam, 20000); // search around city center
    if (empty($exchanges)) {
        // geocode city to give user useful feedback and retry with larger radius
        $loc = nominatim_search_cached($cityParam);
        if ($loc && !empty($loc['lat']) && !empty($loc['lon'])) {
            $cityLat = (float)$loc['lat'];
            $cityLng = (float)$loc['lon'];
            // retry with larger radius (30 km)
            $exchanges = overpass_find_exchanges($cityLat, $cityLng, 30000, 800);
            // attach debug info for template (useful in dev)
            $city_debug = [
                'found_coords' => true,
                'lat' => $cityLat,
                'lng' => $cityLng,
                'retry_radius_km' => 30,
                'result_count' => count($exchanges)
            ];
        } else {
            $city_debug = ['found_coords' => false];
        }
    } else {
        $city_debug = ['found_coords' => true, 'result_count' => count($exchanges)];
    }
} elseif ($lat !== null && $lng !== null) {
    $exchanges = overpass_find_exchanges($lat, $lng, 20000, 500);
    $city_debug = ['found_coords' => true, 'result_count' => count($exchanges)];
} else {
    $city_debug = ['found_coords' => false];
}

// helper: distance (km) — uses haversine if not present in lib
function distance_km($lat1, $lon1, $lat2, $lon2){
  $R = 6371;
  $dLat = deg2rad($lat2 - $lat1);
  $dLon = deg2rad($lon2 - $lon1);
  $a = sin($dLat/2)*sin($dLat/2) + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLon/2)*sin($dLon/2);
  return $R * 2 * asin(min(1, sqrt($a)));
}

// Optionally load bureau metadata overrides (name, max_amount, service_fee_percent) if present.
// This file is optional — not required for the system to work.
$metaFile = __DIR__ . '/data/bureau_meta.json';
$meta = [];
if (file_exists($metaFile)) {
    $meta = json_decode(file_get_contents($metaFile), true) ?: [];
}

// Build enriched list with computed converted amounts and distances
$items = [];
foreach ($exchanges as $ex) {
    $name = $ex['name'] ?? 'Exchange';
    $latEx = (float)($ex['lat'] ?? 0);
    $lngEx = (float)($ex['lng'] ?? 0);
    $osm_id = $ex['osm_id'] ?? ($ex['tags']['ref'] ?? ($name . '_' . $latEx . '_' . $lngEx));
    $metaItem = $meta[$osm_id] ?? $meta[$name] ?? [];

    // detect source: explicit, fallback id prefix, or assume 'osm'
    $source = $ex['source'] ?? (strpos($osm_id, 'fb/') === 0 ? 'fallback' : 'osm');

    // target currency for this bureau: prefer meta, then exchange record, else use user-selected target
    $bureauCurrency = strtoupper($metaItem['currency'] ?? ($ex['currency'] ?? $toCurrency));

    // compute converted amount using live API (amount in source -> target currency)
    $converted = null;
    $is_sample = false;
    $sample_amount = null;
    if ($amount > 0) {
        $converted = fx_convert($amount, $fromCurrency, $bureauCurrency);
    } else {
        // When this item is a fallback, auto-run an fx conversion for a sample amount so UI isn't empty.
        if ($source === 'fallback') {
            $sample_amount = isset($metaItem['sample_amount']) ? (float)$metaItem['sample_amount'] : 1000.0;
            $converted = fx_convert($sample_amount, $fromCurrency, $bureauCurrency);
            $is_sample = true;
        }
    }

    // computed bureau fee percent (per-bureau) and total fee
    $bureauFeePercent = isset($metaItem['service_fee_percent']) ? (float)$metaItem['service_fee_percent']
                       : (isset($ex['service_fee_percent']) ? (float)$ex['service_fee_percent'] : 0.0);
    $totalFeePercent = $siteFeePercent + $bureauFeePercent;

    $fee_amount = null;
    $net_received = null;
    if ($converted !== null) {
        $fee_amount = ($totalFeePercent / 100.0) * $converted;
        $net_received = $converted - $fee_amount;
    }

    // max amount: prefer meta, then exchange record
    $max_amount = isset($metaItem['max_amount']) ? (float)$metaItem['max_amount']
                 : (isset($ex['max_amount']) ? (float)$ex['max_amount'] : null);

    // distance if we have user coords
    $dist = null;
    if ($lat !== null && $lng !== null && $latEx && $lngEx) {
        $dist = distance_km($lat, $lng, $latEx, $lngEx);
    }

    $items[] = [
        'osm_id' => $osm_id,
        'name' => $name,
        'lat' => $latEx,
        'lng' => $lngEx,
        'addr_city' => $ex['addr_city'] ?? '',
        'tags' => $ex['tags'] ?? [],
        'bureau_currency' => $bureauCurrency,
        'converted' => $converted,
        'fee_amount' => $fee_amount,
        'net_received' => $net_received,
        'total_fee_percent' => $totalFeePercent,
        'bureau_fee_percent' => $bureauFeePercent,
        'max_amount' => $max_amount,
        'distance_km' => $dist,
        'source' => $source,
        'is_sample' => $is_sample,
        'sample_amount' => $sample_amount,
    ];
}

// Prepare three sorted lists
$byRate = $items;
usort($byRate, function($a,$b){
    $ar = $a['net_received'] ?? -INF;
    $br = $b['net_received'] ?? -INF;
    return $br <=> $ar; // best net received first
});

$byDistance = $items;
usort($byDistance, function($a,$b){
    $ad = $a['distance_km'] ?? INF;
    $bd = $b['distance_km'] ?? INF;
    return $ad <=> $bd; // nearest first
});

$byMax = $items;
usort($byMax, function($a,$b){
    $am = $a['max_amount'] ?? 0;
    $bm = $b['max_amount'] ?? 0;
    return $bm <=> $am; // highest max first
});
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>FXLink — Find Bureaus</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/header.php'; ?>

<main class="py-4">
  <div class="container">
    <?php if ($cityParam !== ''): ?>
      <h3 class="mb-3">Exchange offices in <?php echo htmlspecialchars($cityParam); ?></h3>

      <?php if (empty($exchanges)): ?>
        <div class="alert alert-warning">
          No exchange offices found for <?php echo htmlspecialchars($cityParam); ?>.
          <?php if (!empty($city_debug['found_coords'])): ?>
            <div class="small text-muted">Geocoded to <?php echo htmlspecialchars($city_debug['lat'] . ', ' . $city_debug['lng']); ?> — retried radius <?php echo intval($city_debug['retry_radius_km'] ?? 20); ?> km. Results: <?php echo intval($city_debug['result_count'] ?? 0); ?>.</div>
            <div class="mt-2">
              <a class="btn btn-sm btn-outline-primary" href="https://www.openstreetmap.org/#map=12/<?php echo rawurlencode($city_debug['lat']); ?>/<?php echo rawurlencode($city_debug['lng']); ?>" target="_blank">Open area on map</a>
              <a class="btn btn-sm btn-outline-secondary" href="index.php?city=<?php echo urlencode($cityParam); ?>&radius=50000">Retry with larger radius</a>
            </div>
          <?php else: ?>
            <div class="small text-muted">Could not geocode the city name. Try a different spelling or use "Find cities near me".</div>
          <?php endif; ?>
        </div>
      <?php else: ?>

        <ul class="nav nav-pills mb-3" id="tabs">
          <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-rate">By best rate</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-distance">Nearest</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-max">By max amount</a></li>
        </ul>

        <div class="tab-content">
          <!-- By rate -->
          <div id="tab-rate" class="tab-pane fade show active">
            <div class="row g-3">
              <?php foreach ($byRate as $b): ?>
                <div class="col-12 col-md-6 col-lg-4">
                  <div class="card p-3 h-100">
                    <div class="d-flex justify-content-between">
                      <div>
                        <div class="fw-semibold"><?php echo htmlspecialchars($b['name']); ?></div>
                        <div class="meta"><?php echo htmlspecialchars($b['addr_city'] ?? ''); ?></div>
                      </div>
                      <div class="text-end">
                        <?php if (!empty($b['net_received'])): ?>
                          <div class="rate"><?php echo htmlspecialchars(number_format($b['net_received'],2)) . ' ' . htmlspecialchars($b['bureau_currency']); ?>
                            <?php if (!empty($b['is_sample'])): ?> <small class="text-muted">(est.)</small><?php endif; ?>
                          </div>
                        <?php else: ?>
                          <div class="rate">N/A</div>
                        <?php endif; ?>
                        <div class="meta small">Fee: <?php echo htmlspecialchars(number_format($b['total_fee_percent'],2)); ?>%</div>
                        <div class="small mt-1"><span class="badge bg-secondary"><?php echo htmlspecialchars(ucfirst($b['source'] ?? 'unknown')); ?></span></div>
                      </div>
                    </div>
                    <div class="mt-2">
                      <small class="text-muted">Market → <?php echo htmlspecialchars($b['bureau_currency']); ?> </small>
                      <?php if ($b['distance_km']!==null): ?><div class="small text-muted">Distance: <?php echo number_format($b['distance_km'],2);?> km</div><?php endif; ?>
                      <div class="small text-muted">Max: <?php echo $b['max_amount']?number_format($b['max_amount'],2):'—'; ?></div>
                    </div>
                    <div class="mt-3 d-flex gap-2">
                      <form method="get" action="exchange_stub.php" class="m-0">
                        <input type="hidden" name="osm_id" value="<?php echo htmlspecialchars($b['osm_id']); ?>">
                        <input type="hidden" name="name" value="<?php echo htmlspecialchars($b['name']); ?>">
                        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
                        <input type="hidden" name="from" value="<?php echo htmlspecialchars($fromCurrency); ?>">
                        <input type="hidden" name="to" value="<?php echo htmlspecialchars($b['bureau_currency']); ?>">
                        <button class="btn btn-sm btn-primary">Exchange</button>
                      </form>
                      <a class="btn btn-sm btn-outline-secondary" href="index.php?lat=<?php echo rawurlencode($b['lat']); ?>&lng=<?php echo rawurlencode($b['lng']); ?>">Locate</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Nearest -->
          <div id="tab-distance" class="tab-pane fade">
            <div class="row g-3">
              <?php foreach ($byDistance as $b): ?>
                <div class="col-12 col-md-6 col-lg-4">
                  <div class="card p-3 h-100">
                    <div class="fw-semibold"><?php echo htmlspecialchars($b['name']); ?></div>
                    <div class="meta"><?php echo htmlspecialchars($b['addr_city'] ?? ''); ?> — <?php echo $b['distance_km']!==null?number_format($b['distance_km'],2).' km':'';?></div>
                    <div class="mt-2 small text-muted">Receive: <?php echo $b['net_received']!==null?number_format($b['net_received'],2).' '.$b['bureau_currency']:'N/A'; ?></div>
                    <div class="mt-3 d-flex gap-2">
                      <form method="get" action="exchange_stub.php" class="m-0">
                        <input type="hidden" name="osm_id" value="<?php echo htmlspecialchars($b['osm_id']); ?>">
                        <input type="hidden" name="name" value="<?php echo htmlspecialchars($b['name']); ?>">
                        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
                        <input type="hidden" name="from" value="<?php echo htmlspecialchars($fromCurrency); ?>">
                        <input type="hidden" name="to" value="<?php echo htmlspecialchars($b['bureau_currency']); ?>">
                        <button class="btn btn-sm btn-primary">Exchange</button>
                      </form>
                      <a class="btn btn-sm btn-outline-secondary" href="index.php?lat=<?php echo rawurlencode($b['lat']); ?>&lng=<?php echo rawurlencode($b['lng']); ?>">Locate</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- By max -->
          <div id="tab-max" class="tab-pane fade">
            <div class="row g-3">
              <?php foreach ($byMax as $b): ?>
                <div class="col-12 col-md-6 col-lg-4">
                  <div class="card p-3 h-100">
                    <div class="fw-semibold"><?php echo htmlspecialchars($b['name']); ?></div>
                    <div class="meta">Max: <?php echo $b['max_amount']?number_format($b['max_amount'],2):'—'; ?></div>
                    <div class="mt-2 small text-muted">Receive: <?php echo $b['net_received']!==null?number_format($b['net_received'],2).' '.$b['bureau_currency']:'N/A'; ?></div>
                    <div class="mt-3 d-flex gap-2">
                      <form method="get" action="exchange_stub.php" class="m-0">
                        <input type="hidden" name="osm_id" value="<?php echo htmlspecialchars($b['osm_id']); ?>">
                        <input type="hidden" name="name" value="<?php echo htmlspecialchars($b['name']); ?>">
                        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
                        <input type="hidden" name="from" value="<?php echo htmlspecialchars($fromCurrency); ?>">
                        <input type="hidden" name="to" value="<?php echo htmlspecialchars($b['bureau_currency']); ?>">
                        <button class="btn btn-sm btn-primary">Exchange</button>
                      </form>
                      <a class="btn btn-sm btn-outline-secondary" href="index.php?lat=<?php echo rawurlencode($b['lat']); ?>&lng=<?php echo rawurlencode($b['lng']); ?>">Locate</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

      <?php endif; ?>

    <?php else: ?>
      <?php
        // recommended fallback (international popular cities) shown when no nearby results
        $recommendedCities = [
          'London','New York','Dubai','Nairobi','Mumbai','Paris','Tokyo','Los Angeles','Singapore','Johannesburg'
        ];
      ?>
      <div class="alert alert-info mb-3">
        No location provided. You can use your location or pick a recommended city below.
      </div>

      <div class="row g-3 mb-4">
        <?php foreach ($recommendedCities as $rc): ?>
          <div class="col-12 col-md-6 col-lg-4">
            <div class="card p-3 h-100">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="fw-semibold"><?php echo htmlspecialchars($rc); ?></div>
                  <div class="meta">Popular city</div>
                </div>
                <div class="text-end">
                  <a class="btn btn-sm btn-primary" href="index.php?city=<?php echo urlencode($rc); ?>">View</a>
                </div>
              </div>
              <p class="mb-0 mt-2 small text-muted">Click "View" to search exchange offices in this city.</p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="mb-4">
        <button id="locateBtnInline" class="btn btn-primary">Find cities near me</button>
        <a class="btn btn-outline-secondary ms-2" href="index.php">Refresh</a>
      </div>

      <script>
      (function(){
        const btn = document.getElementById('locateBtnInline');
        if (!btn) return;
        btn.addEventListener('click', function(){
          if (!navigator.geolocation) return alert('Geolocation not supported in your browser.');
          btn.disabled = true;
          btn.textContent = 'Locating...';
          navigator.geolocation.getCurrentPosition(function(pos){
            const q = new URLSearchParams(window.location.search);
            q.set('lat', pos.coords.latitude);
            q.set('lng', pos.coords.longitude);
            window.location.search = q.toString();
          }, function(err){
            btn.disabled = false;
            btn.textContent = 'Find cities near me';
            alert('Unable to get location: ' + (err.message || 'permission denied'));
          }, {timeout:10000, maximumAge:60000});
        });
      })();
      </script>
    <?php endif; ?>
  </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
