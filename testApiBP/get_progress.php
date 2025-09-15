<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set("Asia/Kuala_Lumpur");
include 'config.php';

$UID = isset($_GET['UID']) ? (int)$_GET['UID'] : 0;
$CharCID = isset($_GET['CharCID']) ? (int)$_GET['CharCID'] : 0;

// ===== GLOBAL SEASON SETTING =====
$seasonStart = "2025-09-01";
$seasonEnd   = date("Y-m-d", strtotime("$seasonStart +29 days"));
$today       = date("Y-m-d");

if ($UID <= 0 || $CharCID <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

$progressFile = __DIR__ . "/progress.json";

$progressData = [];
if (file_exists($progressFile)) {
    $json = file_get_contents($progressFile);
    $progressData = json_decode($json, true) ?: [];
}

if (!isset($progressData[$UID])) {
    $progressData[$UID] = [
        "claimed_days"   => [],
        "last_claim_date"=> null,
        "progress_points"=> 0
    ];
}

$claimedDays    = $progressData[$UID]["claimed_days"];
$lastClaimDate  = $progressData[$UID]["last_claim_date"];
$progressPoints = $progressData[$UID]["progress_points"];

$daysSinceStart = (strtotime($today) - strtotime($seasonStart)) / 86400 + 1;
if ($daysSinceStart < 1) $daysSinceStart = 1;
if ($daysSinceStart > 30) $daysSinceStart = 30;

$progressMax = 100;
$progressPercent = ($progressMax > 0) ? min(100, round(($progressPoints / $progressMax) * 100, 2)) : 0;

echo json_encode([
    "success" => true,
    "data" => [
        "current_day"      => $daysSinceStart,
        "claimed_days"     => $claimedDays,
        "progress_points"  => $progressPoints,
        "progress_percent" => $progressPercent,
        "last_claim_date"  => $lastClaimDate,
        "season_start"     => $seasonStart,
        "season_end"       => $seasonEnd,
        "battlepass_expiry"=> $seasonEnd
    ]
]);
?>
