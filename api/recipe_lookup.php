<?php
declare(strict_types=1);

/**
 * Savourly — Proxy for pakistani.recipes open JSON API (CC BY 4.0)
 * Endpoint: https://pakistani.recipes/api/recipes.json (no API key needed)
 */
header('Content-Type: application/json; charset=UTF-8');

$url = 'https://pakistani.recipes/api/recipes.json';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
]);
$raw = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($raw !== false && $httpCode >= 200 && $httpCode < 300) {
    echo $raw;
    exit;
}

http_response_code(502);
echo json_encode(['error' => 'Unable to reach pakistani.recipes API right now.']);
