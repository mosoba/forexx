<?php
// Lightweight fx_convert using exchangerate.host with simple file cache.

function rate_cache_dir(): string {
    $d = __DIR__ . '/../data/cache';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return $d;
}

function fetch_rate(string $from, string $to): ?float {
    $from = strtoupper(trim($from));
    $to = strtoupper(trim($to));
    if ($from === $to) return 1.0;

    $cacheDir = rate_cache_dir();
    $key = 'rate_' . $from . '_' . $to . '.json';
    $path = $cacheDir . '/' . $key;

    // cache for 1 hour
    if (file_exists($path) && (time() - filemtime($path) < 3600)) {
        $data = json_decode(file_get_contents($path), true);
        if (!empty($data['rate'])) return (float)$data['rate'];
    }

    $url = "https://api.exchangerate.host/convert?from=" . rawurlencode($from) . "&to=" . rawurlencode($to) . "&amount=1";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: FXLink/1.0 (dev@example.com)']);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if (!$resp || $code >= 400) return null;
    $json = json_decode($resp, true);
    if (empty($json) || !isset($json['result'])) return null;
    $rate = (float)$json['result'];
    file_put_contents($path, json_encode(['rate' => $rate, 'fetched' => time()], JSON_PRETTY_PRINT));
    return $rate;
}

function fx_convert(float $amount, string $from, string $to): ?float {
    if ($amount <= 0) return null;
    $r = fetch_rate($from, $to);
    if ($r === null) return null;
    return $amount * $r;
}