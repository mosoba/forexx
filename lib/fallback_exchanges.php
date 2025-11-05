<?php
// Curated fallback exchange points (used only when OSM lookups fail).
return function(string $cityName) : array {
    $c = mb_strtolower(trim($cityName));
    $items = [];

    if (strpos($c, 'london') !== false) {
        $items[] = [
            'osm_id' => 'fb/london/1',
            'name' => 'London Forex Central',
            'lat' => 51.5074,
            'lng' => -0.1278,
            'addr_city' => 'London',
            'opening' => '09:00-18:00',
            'tags' => [],
            'max_amount' => 5000.00,
            'service_fee_percent' => 1.0,
            'currency' => 'GBP',
            'source' => 'fallback'
        ];
        $items[] = [
            'osm_id' => 'fb/london/2',
            'name' => 'Piccadilly Exchange',
            'lat' => 51.5090,
            'lng' => -0.1347,
            'addr_city' => 'London',
            'opening' => '09:00-17:00',
            'tags' => [],
            'max_amount' => 15000.00,
            'service_fee_percent' => 0.8,
            'currency' => 'GBP',
            'source' => 'fallback'
        ];
    } elseif (strpos($c, 'new york') !== false || strpos($c, 'nyc') !== false) {
        $items[] = [
            'osm_id' => 'fb/nyc/1',
            'name' => 'Manhattan Forex',
            'lat' => 40.7580,
            'lng' => -73.9855,
            'addr_city' => 'New York',
            'opening' => '09:00-18:00',
            'tags' => [],
            'max_amount' => 10000.00,
            'service_fee_percent' => 1.2,
            'currency' => 'USD',
            'source' => 'fallback'
        ];
    } elseif (strpos($c, 'dubai') !== false) {
        $items[] = [
            'osm_id' => 'fb/dubai/1',
            'name' => 'Dubai Currency Exchange',
            'lat' => 25.2048,
            'lng' => 55.2708,
            'addr_city' => 'Dubai',
            'opening' => '09:00-20:00',
            'tags' => [],
            'max_amount' => 20000.00,
            'service_fee_percent' => 0.9,
            'currency' => 'AED',
            'source' => 'fallback'
        ];
    } else {
        // Generic sample for other cities
        $items[] = [
            'osm_id' => 'fb/global/1',
            'name' => 'Central Forex Office',
            'lat' => 0.0,
            'lng' => 0.0,
            'addr_city' => $cityName,
            'opening' => '09:00-17:00',
            'tags' => [],
            'max_amount' => 5000.00,
            'service_fee_percent' => 1.0,
            'currency' => 'USD',
            'source' => 'fallback'
        ];
    }

    return $items;
};