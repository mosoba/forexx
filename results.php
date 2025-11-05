<?php
function load_bureaus(){ return json_decode(file_get_contents('data/bureaus.json'), true); }
$amount = isset($_GET['amount']) ? floatval($_GET['amount']) : 0;
$from = isset($_GET['from']) ? strtoupper(substr($_GET['from'],0,3)) : 'USD';
$to = isset($_GET['to']) ? strtoupper(substr($_GET['to'],0,3)) : 'KES';
$bureaus = load_bureaus();
// For demo, assume each bureau has a rate field as KES per USD (or generic rate).
foreach($bureaus as &$b){
  // compute converted and effective price multiple - this is demo logic
  $b['converted'] = round($amount * $b['rate'], 2);
}
unset($b);

$byRate = $bureaus;
usort($byRate, function($a,$b){ return $a['rate'] <=> $b['rate']; });

$byLimit = $bureaus;
usort($byLimit, function($a,$b){ return $b['max_limit'] <=> $a['max_limit']; });

// For location sorting we need lat/lng and user's coords. We'll fallback to unsorted list and allow mock user coords.
$userLat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$userLng = isset($_GET['lng']) ? floatval($_GET['lng']) : null;
function distance($lat1,$lon1,$lat2,$lon2){
  // Haversine (km)
  $R=6371;
  $dLat=deg2rad($lat2-$lat1); $dLon=deg2rad($lon2-$lon1);
  $a=sin($dLat/2)*sin($dLat/2)+cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLon/2)*sin($dLon/2);
  $c=2*asin(min(1,sqrt($a)));
  return $R*$c;
}
$byLocation = $bureaus;
if($userLat && $userLng){
  foreach($byLocation as &$b){
    $b['distance'] = isset($b['lat']) ? distance($userLat,$userLng,$b['lat'],$b['lng']) : 99999;
  }
  usort($byLocation, function($a,$b){ return $a['distance'] <=> $b['distance']; });
}else{
  foreach($byLocation as &$b){ $b['distance'] = null; }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Results - FXLink</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<main class="container">
  <h1>Results for <?=htmlspecialchars($amount)?> <?=htmlspecialchars($from)?> → <?=htmlspecialchars($to)?></h1>

  <section class="tabs card">
    <h2>Sorted by best rate</h2>
    <?php foreach($byRate as $b): ?>
      <div class="bureau">
        <strong><?=htmlspecialchars($b['name'])?></strong>
        <div>Rate: <?=htmlspecialchars($b['rate'])?> (converted: <?=htmlspecialchars($b['converted'])?>)</div>
        <div>Max limit: <?=htmlspecialchars($b['max_limit'])?></div>
        <div><a href="bureau.php?id=<?=urlencode($b['id'])?>&amount=<?=urlencode($amount)?>&from=<?=urlencode($from)?>&to=<?=urlencode($to)?>">Exchange Now</a></div>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="tabs card">
    <h2>Sorted by maximum limit</h2>
    <?php foreach($byLimit as $b): ?>
      <div class="bureau">
        <strong><?=htmlspecialchars($b['name'])?></strong>
        <div>Max limit: <?=htmlspecialchars($b['max_limit'])?></div>
        <div>Rate: <?=htmlspecialchars($b['rate'])?></div>
        <div><a href="bureau.php?id=<?=urlencode($b['id'])?>&amount=<?=urlencode($amount)?>&from=<?=urlencode($from)?>&to=<?=urlencode($to)?>">Exchange Now</a></div>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="tabs card">
    <h2>Nearest bureaus (provide lat & lng to sort)</h2>
    <form method="get" class="inline">
      <input type="hidden" name="amount" value="<?=htmlspecialchars($amount)?>">
      <input type="hidden" name="from" value="<?=htmlspecialchars($from)?>">
      <input type="hidden" name="to" value="<?=htmlspecialchars($to)?>">
      <label>Latitude: <input name="lat" step="0.0001" value="<?=htmlspecialchars($userLat)?>"></label>
      <label>Longitude: <input name="lng" step="0.0001" value="<?=htmlspecialchars($userLng)?>"></label>
      <button>Sort by location</button>
    </form>
    <?php foreach($byLocation as $b): ?>
      <div class="bureau">
        <strong><?=htmlspecialchars($b['name'])?></strong>
        <div>Distance: <?=isset($b['distance'])?round($b['distance'],2).' km':'N/A'?></div>
        <div>Rate: <?=htmlspecialchars($b['rate'])?></div>
        <div><a href="bureau.php?id=<?=urlencode($b['id'])?>&amount=<?=urlencode($amount)?>&from=<?=urlencode($from)?>&to=<?=urlencode($to)?>">Exchange Now</a></div>
      </div>
    <?php endforeach; ?>
  </section>

</main>
<?php include 'includes/footer.php'; ?>
</body>
</html>
