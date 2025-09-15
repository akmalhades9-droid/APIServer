<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set("Asia/Kuala_Lumpur");
include 'config.php';

$BattlepassPrice = 250;

// ===== GLOBAL SEASON SETTING =====
$seasonStart = "2025-09-01";
$seasonEnd   = date("Y-m-d", strtotime("$seasonStart +29 days"));
$today       = date("Y-m-d");

// ===== GET POST DATA =====
$data = json_decode(file_get_contents('php://input'), true);
$UID = isset($data['UID']) ? (int)$data['UID'] : 0;
$CharCID = isset($data['CharCID']) ? (int)$data['CharCID'] : 0;

if ($UID <= 0 || $CharCID <= 0) {
    echo json_encode(["success"=>false,"message"=>"Invalid request"]);
    exit;
}

$bpTable = "user_battlepass";

// ===== CHECK ALREADY PURCHASED =====
$checkQuery = "SELECT * FROM $bpTable WHERE UID=? AND purchased=1";
$stmtCheck = odbc_prepare($Get_User, $checkQuery);
odbc_execute($stmtCheck, [$UID]);
$row = odbc_fetch_array($stmtCheck);

if ($row) {
    echo json_encode([
        "success"=>false,
        "message"=>"Battlepass already purchased for this season.",
        "season_start"=>$seasonStart,
        "season_end"=>$seasonEnd
    ]);
    exit;
}

// ===== CHECK USER CASH =====
$query = "SELECT Cash FROM usertbl WHERE UID=?";
$stmt = odbc_prepare($Get_User, $query);
odbc_execute($stmt, [$UID]);
$userRow = odbc_fetch_array($stmt);

if (!$userRow || !isset($userRow['Cash'])) {
    echo json_encode(["success"=>false,"message"=>"User not found or Cash missing"]);
    exit;
}

$Cash = (int)$userRow['Cash'];
if ($Cash < $BattlepassPrice) {
    echo json_encode(["success"=>false,"message"=>"Not enough Cash"]);
    exit;
}

// ===== DEDUCT CASH =====
$updateCash = "UPDATE usertbl SET Cash=? WHERE UID=?";
$stmtCash = odbc_prepare($Get_User, $updateCash);
$okCash = odbc_execute($stmtCash, [$Cash - $BattlepassPrice, $UID]);

if (!$okCash) {
    echo json_encode(["success"=>false,"message"=>"Failed to deduct Cash"]);
    exit;
}

// ===== INSERT battlepass purchase =====
$insertBP = "INSERT INTO $bpTable (UID, CharCID, purchase_date, expiry_date, purchased) VALUES (?,?,?,?,1)";
$stmtBP = odbc_prepare($Get_User, $insertBP);
odbc_execute($stmtBP, [$UID, $CharCID, $today, $seasonEnd]);

// ===== GET CHARACTER NAME =====
$CharName = "Unknown";
$sqlChar = "SELECT Name FROM ROLGame.dbo.CharInfo WHERE CID = ?";
$stmtChar = odbc_prepare($Get_Game, $sqlChar);
if (odbc_execute($stmtChar, [$CharCID]) && ($rowChar = odbc_fetch_array($stmtChar))) {
    $CharName = $rowChar['Name'];
}

// ===== SUCCESS RESPONSE =====
echo json_encode([
    "success"=>true,
    "message"=>"Battlepass purchased successfully!",
    "UID"=>$UID,
    "CharCID"=>$CharCID,
    "CharName"=>$CharName,
    "purchase_date"=>$today,
    "expiry_date"=>$seasonEnd,
    "newCash"=>$Cash - $BattlepassPrice,
    "season_start"=>$seasonStart,
    "season_end"=>$seasonEnd
]);

// ===== SEND DISCORD WEBHOOK =====
try {
    $webhookURL = "https://discordapp.com/api/webhooks/1413654342845861970/s9AJ_FPMtWt4bDLCy7j6Ny1jM8naYSbHjkgZ5sWiOde4jGqLaLGyijvwY0OR_Z4SeBdA";

    $message = [
        'embeds' => [[
            'title' => '🎟️ Battlepass Purchased',
            'color' => 15844367,
            'fields' => [
                ['name' => '👤 UID', 'value' => $UID, 'inline' => true],
                ['name' => '🎮 Character', 'value' => $CharName . " (CID: $CharCID)", 'inline' => true],
                ['name' => '📅 Purchased On', 'value' => $today, 'inline' => true],
                ['name' => '⏳ Expiry Date', 'value' => $seasonEnd, 'inline' => true],
                ['name' => '💎 Cash Left', 'value' => ($Cash - $BattlepassPrice), 'inline' => true],
            ],
            'timestamp' => date('c')
        ]]
    ];

    $ch = curl_init($webhookURL);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    curl_exec($ch);
    curl_close($ch);
} catch (Exception $e) {
    error_log("Webhook error: " . $e->getMessage());
}
?>
