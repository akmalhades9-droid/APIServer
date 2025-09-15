<?php
// testapiBP.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

$bpFile = __DIR__ . '/bpclaims.json';
if (!file_exists($bpFile)) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "bpclaims.json not found"]);
    exit;
}

$season = json_decode(file_get_contents($bpFile), true);
if (!is_array($season)) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "bpclaims.json invalid"]);
    exit;
}

// derive season_days if missing
if (empty($season['season_days'])) {
    if (!empty($season['start_date']) && !empty($season['end_date'])) {
        $s = new DateTime($season['start_date']);
        $e = new DateTime($season['end_date']);
        $season['season_days'] = $s->diff($e)->days + 1;
    } else {
        $season['season_days'] = BP_FALLBACK_SEASON_DAYS;
    }
}

$response = [
    "success" => true,
    "season_id" => $season['id'] ?? 0,
    "name" => $season['name'] ?? 'Battle Pass',
    "start_date" => $season['start_date'] ?? null,
    "end_date" => $season['end_date'] ?? null,
    "season_days" => (int)$season['season_days'],
    "rewards" => $season['rewards'] ?? []
];

echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
