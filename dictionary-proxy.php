<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$type = isset($_GET['type']) ? strtolower(trim((string) $_GET['type'])) : 'check';
$word = isset($_GET['word']) ? trim((string) $_GET['word']) : '';
$word = preg_replace('/[^A-Za-z]/', '', $word);

if ($word === '') {
    echo json_encode(['valid' => false, 'error' => 'Missing word']);
    exit;
}

$remoteUrl = 'https://api.dictionaryapi.dev/api/v2/entries/en/' . rawurlencode($word);
$ch = curl_init($remoteUrl);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_USERAGENT => 'SearchWord/1.0',
    CURLOPT_SSL_VERIFYPEER => true,
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($curlError || $httpCode >= 400) {
    echo json_encode([
        'valid' => false,
        'error' => 'Dictionary service unavailable',
        'httpCode' => $httpCode,
        'message' => $curlError ?: 'HTTP ' . $httpCode
    ]);
    exit;
}

$decoded = json_decode($response, true);
if (!is_array($decoded)) {
    echo json_encode(['valid' => false, 'error' => 'Invalid dictionary response']);
    exit;
}

if ($type === 'definition') {
    echo json_encode($decoded);
    exit;
}

$isValid = count($decoded) > 0 && isset($decoded[0]['word']) && strtolower((string) $decoded[0]['word']) === strtolower($word);

echo json_encode([
    'valid' => $isValid,
    'word' => $word,
    'data' => $decoded
]);
