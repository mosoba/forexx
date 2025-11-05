<?php
// Robust Overpass + Nominatim helpers with caching and progressive backoff.

function http_post_form(string $url, array $fields, array $headers = [], int $timeout = 15) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false || $code >= 400) return null;
    return $res;
}

function overpass_find_exchanges(float $lat, float $lng, int $radius = 8000, int $limit = 200) : array {
    $ua = 'FXLink/1.0 (dev@example.com)'; // replace contact if needed
    $endpoints = [
        'https://overpass-api.de/api/interpreter',
        'https://overpass.kumi.systems/api/interpreter',
        'https://overpass.openstreetmap.fr/api/interpreter'
    ];

    $build_query = function(int $r, string $expr) use ($limit) {
        return '[out:json][timeout:25];(' . $expr . ')(around:' . $r . ',{lat},{lon});out center ' . $limit . ';';
    };

    // Primary strict query for currency_exchange/shop tags (nodes/ways/relations)
    $primary = 'node["amenity"="currency_exchange"](around:{r},{lat},{lon});'
             . 'node["shop"="currency_exchange"](around:{r},{lat},{lon});'
             . 'way["amenity"="currency_exchange"](around:{r},{lat},{lon});'
             . 'way["shop"="currency_exchange"](around:{r},{lat},{lon});'
             . 'relation["amenity"="currency_exchange"](around:{r},{lat},{lon});'
             . 'relation["shop"="currency_exchange"](around:{r},{lat},{lon});';

    $run = function(string $query) use ($endpoints, $ua, $lat, $lng) : ?array {
        foreach ($endpoints as $endpoint) {
            // Overpass requires 'data' param
            $resp = http_post_form($endpoint, ['data' => $query], ['User-Agent: ' . $ua], 25);
            if (!$resp) continue;
            $json = json_decode($resp, true);
            if (isset($json['elements']) && is_array($json['elements'])) return $json['elements'];
        }
        return null;
    };

    // try tiered strategies
    // 1) strict currency_exchange tags
    $q = str_replace(['{r}','{lat}','{lon}'], [$radius, $lat, $lng], $primary);
    $elements = $run($q);

    // 2) name-based search (exchange/bureau/forex/money)
    if (empty($elements)) {
        $nameRegex = 'exchange|currency|bureau|change|forex|money';
        $q2 = '[out:json][timeout:25];('
            . 'node["name"~"' . $nameRegex . '",i](around:' . $radius . ',' . $lat . ',' . $lng . ');'
            . 'way["name"~"' . $nameRegex . '",i](around:' . $radius . ',' . $lat . ',' . $lng . ');'
            . 'relation["name"~"' . $nameRegex . '",i](around:' . $radius . ',' . $lat . ',' . $lng . ');'
            . ');out center ' . $limit . ';';
        $elements = $run($q2);
    }

    // 3) include banks as fallback (banks sometimes provide exchange)
    if (empty($elements)) {
        $q3 = '[out:json][timeout:25];('
            . 'node["amenity"="bank"](around:' . $radius . ',' . $lat . ',' . $lng . ');'
            . 'way["amenity"="bank"](around:' . $radius . ',' . $lat . ',' . $lng . ');'
            . 'relation["amenity"="bank"](around:' . $radius . ',' . $lat . ',' . $lng . ');'
            . ');out center ' . $limit . ';';
        $elements = $run($q3);
    }

    // 4) progressive radius expansion
    if (empty($elements) && $radius < 50000) {
        $larger = min(50000, $radius * 3);
        return overpass_find_exchanges($lat, $lng, $larger, $limit);
    }
    if (empty($elements)) return [];

    // normalize, dedupe by osm id
    $items = [];
    foreach ($elements as $el) {
        $tags = $el['tags'] ?? [];
        $latv = $el['lat'] ?? ($el['center']['lat'] ?? null);
        $lngv = $el['lon'] ?? ($el['center']['lon'] ?? null);
        if ($latv === null || $lngv === null) continue;
        $osm_id = ($el['type'] ?? '') . '/' . ($el['id'] ?? '');
        if (isset($items[$osm_id])) continue;
        $items[$osm_id] = [
            'osm_id' => $osm_id,
            'name' => $tags['name'] ?? ($tags['operator'] ?? 'Exchange'),
            'lat' => (float)$latv,
            'lng' => (float)$lngv,
            'addr_city' => $tags['addr:city'] ?? ($tags['city'] ?? null),
            'opening' => $tags['opening_hours'] ?? null,
            'operator' => $tags['operator'] ?? null,
            'tags' => $tags,
            // allow downstream code to detect source
            'source' => 'osm'
        ];
    }

    return array_values($items);
}

function nominatim_cache_dir(): string {
    $dir = __DIR__ . '/../data/cache';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir;
}

function nominatim_reverse_cached(float $lat, float $lng) : ?array {
    $cacheDir = nominatim_cache_dir();
    $k = round($lat,4) . ',' . round($lng,4);
    $cacheFile = $cacheDir . '/reverse_' . str_replace(['.','-'],['_','m'],$k) . '.json';
    if (file_exists($cacheFile)) {
        $c = json_decode(file_get_contents($cacheFile), true);
        if ($c) return $c;
    }
    $url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' . rawurlencode($lat) . '&lon=' . rawurlencode($lng) . '&zoom=10&addressdetails=1';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: FXLink/1.0 (dev@example.com)']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!$resp || $code >= 400) return null;
    $json = json_decode($resp, true);
    if ($json) file_put_contents($cacheFile, json_encode($json));
    return $json;
}

function nominatim_search_cached(string $query) : ?array {
    $cacheDir = nominatim_cache_dir();
    $k = preg_replace('/[^a-z0-9]+/i','_', mb_strtolower($query));
    $cacheFile = $cacheDir . '/search_' . substr($k,0,120) . '.json';
    if (file_exists($cacheFile)) {
        $c = json_decode(file_get_contents($cacheFile), true);
        if ($c) return $c;
    }
    $url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' . rawurlencode($query);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: FXLink/1.0 (dev@example.com)']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!$resp || $code >= 400) return null;
    $json = json_decode($resp, true);
    if (empty($json) || !isset($json[0])) return null;
    $res = $json[0];
    file_put_contents($cacheFile, json_encode($res));
    return $res;
}

function find_nearby_cities_from_coords(float $lat, float $lng, int $radius = 5000) : array {
    $exchanges = overpass_find_exchanges($lat, $lng, $radius, 300);
    $cities = [];
    foreach ($exchanges as $ex) {
        $city = $ex['addr_city'] ?? null;
        if (!$city) {
            $rev = nominatim_reverse_cached($ex['lat'], $ex['lng']);
            $city = $rev['address']['city'] ?? $rev['address']['town'] ?? $rev['address']['village'] ?? $rev['address']['county'] ?? null;
        }
        if (!$city) $city = 'Unknown';
        $cityNorm = mb_convert_case(trim($city), MB_CASE_TITLE, "UTF-8");
        if (!isset($cities[$cityNorm])) {
            $cities[$cityNorm] = [
                'name' => $cityNorm,
                'count' => 0,
                'sample' => $ex,
            ];
        }
        $cities[$cityNorm]['count']++;
    }
    uasort($cities, function($a,$b){ return $b['count'] <=> $a['count']; });
    return array_values($cities);
}

function find_exchanges_for_city(string $cityName, int $radius = 8000) : array {
    $loc = nominatim_search_cached($cityName);
    if ($loc && !empty($loc['lat']) && !empty($loc['lon'])) {
        $lat = (float)$loc['lat'];
        $lon = (float)$loc['lon'];
        $results = overpass_find_exchanges($lat, $lon, $radius, 400);
        if (empty($results)) {
            $results = overpass_find_exchanges($lat, $lon, min(50000, $radius * 4), 800);
        }
        if (!empty($results)) return $results;
    }

    // final fallback: curated local list so UI isn't empty
    $fb = __DIR__ . '/fallback_exchanges.php';
    if (file_exists($fb)) {
        $getter = require $fb;
        if (is_callable($getter)) {
            $items = $getter($cityName);
            // tag fallback items if not already tagged
            foreach ($items as &$it) {
                if (!isset($it['source'])) $it['source'] = 'fallback';
                if (!isset($it['osm_id'])) $it['osm_id'] = 'fb/' . strtolower(preg_replace('/[^a-z0-9]+/','_', $cityName)) . '/' . uniqid();
            }
            return $items;
        }
    }
    return [];
}