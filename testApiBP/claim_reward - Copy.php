<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set("Asia/Kuala_Lumpur");
include 'config.php';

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

// ===== CHECK IF USER HAS ACTIVE BATTLEPASS =====
$bpTable = "user_battlepass";
$checkBP = "SELECT * FROM $bpTable WHERE UID=? AND purchased=1";
$stmtBP = odbc_prepare($Get_User, $checkBP);
odbc_execute($stmtBP, [$UID]);
$bpRow = odbc_fetch_array($stmtBP);

if (!$bpRow) {
    echo json_encode(["success"=>false,"message"=>"You must purchase Battlepass to claim rewards."]);
    exit;
}

// expired ikut season global
if (strtotime($today) > strtotime($seasonEnd)) {
    echo json_encode([
        "success"=>false,
        "message"=>"Season has ended. Cannot claim rewards.",
        "season_start"=>$seasonStart,
        "season_end"=>$seasonEnd
    ]);
    exit;
}

// ===== PROGRESS FILE =====
$progressFile = __DIR__ . "/progress.json";
$progressData = file_exists($progressFile) ? json_decode(file_get_contents($progressFile), true) : [];

if (!isset($progressData[$UID])) {
    $progressData[$UID] = [
        "claimed_days" => [],
        "last_claim_date" => null,
        "progress_points" => 0,
        "season_reward_claimed" => false
    ];
}

$claimedDays = $progressData[$UID]["claimed_days"];

// ===== CURRENT DAY BASED ON SEASON =====
$daysSinceStart = (strtotime($today) - strtotime($seasonStart)) / 86400 + 1;
if ($daysSinceStart < 1) $daysSinceStart = 1;
if ($daysSinceStart > 30) $daysSinceStart = 30;

// ===== REWARD LIST 30 HARI =====
$rewardMapping = [
    1  => ['item_id'=>1938,'amount'=>20,'points'=>5,'item_name'=>'Jade Stone','rarity'=>'legendary'],
    2  => ['item_id'=>2008,'amount'=>20,'points'=>5,'item_name'=>'Awaken Stone','rarity'=>'common'],
    3  => ['item_id'=>1938,'amount'=>20,'points'=>5,'item_name'=>'Jade Stone','rarity'=>'common'],
    4  => ['item_id'=>2008,'amount'=>20,'points'=>10,'item_name'=>'Awaken Stone','rarity'=>'common'],
    5  => ['item_id'=>1938,'amount'=>20,'points'=>10,'item_name'=>'Jade Stone','rarity'=>'uncommon'],
    6  => ['item_id'=>34364,'amount'=>10,'points'=>10,'item_name'=>'Token Eter','rarity'=>'common'],
    7  => ['item_id'=>1938,'amount'=>20,'points'=>15,'item_name'=>'Jade Stone','rarity'=>'rare'],
    8  => ['item_id'=>34364,'amount'=>20,'points'=>15,'item_name'=>'Token Eter','rarity'=>'uncommon'],
    9  => ['item_id'=>2008,'amount'=>20,'points'=>15,'item_name'=>'Awaken Stone','rarity'=>'uncommon'],
    10 => ['item_id'=>1,'amount'=>1,'points'=>20,'item_name'=>'Battlepass Token','rarity'=>'epic'],
    11 => ['item_id'=>1938,'amount'=>20,'points'=>5,'item_name'=>'Jade Stone','rarity'=>'common'],
    12 => ['item_id'=>2008,'amount'=>20,'points'=>10,'item_name'=>'Awaken Stone','rarity'=>'uncommon'],
    13 => ['item_id'=>2008,'amount'=>20,'points'=>10,'item_name'=>'Awaken Stone','rarity'=>'uncommon'],
    14 => ['item_id'=>1938,'amount'=>20,'points'=>15,'item_name'=>'Jade Stone','rarity'=>'uncommon'],
    15 => ['item_id'=>34364,'amount'=>20,'points'=>20,'item_name'=>'Token Eter','rarity'=>'legendary'],
    16 => ['item_id'=>1,'amount'=>1,'points'=>5,'item_name'=>'Special Box','rarity'=>'common'],
    17 => ['item_id'=>2008,'amount'=>20,'points'=>10,'item_name'=>'Awaken Stone','rarity'=>'common'],
    18 => ['item_id'=>1938,'amount'=>20,'points'=>15,'item_name'=>'Jade Stone','rarity'=>'rare'],
    19 => ['item_id'=>27008,'amount'=>250,'points'=>15,'item_name'=>'Anniversary Cake','rarity'=>'rare'],
    20 => ['item_id'=>27008,'amount'=>250,'points'=>25,'item_name'=>'Anniversary Cake','rarity'=>'mythic'],
    21 => ['item_id'=>1938,'amount'=>20,'points'=>10,'item_name'=>'Jade Stone','rarity'=>'uncommon'],
    22 => ['item_id'=>1,'amount'=>1,'points'=>10,'item_name'=>'Medal 10K','rarity'=>'uncommon'],
    23 => ['item_id'=>1938,'amount'=>20,'points'=>15,'item_name'=>'Jade Stone','rarity'=>'rare'],
    24 => ['item_id'=>34364,'amount'=>20,'points'=>20,'item_name'=>'Token Eter','rarity'=>'rare'],
    25 => ['item_id'=>1,'amount'=>1,'points'=>25,'item_name'=>'Medal 10K','rarity'=>'epic'],
    26 => ['item_id'=>1970,'amount'=>10,'points'=>15,'item_name'=>'Downgrade Stone','rarity'=>'epic'],
    27 => ['item_id'=>1938,'amount'=>20,'points'=>20,'item_name'=>'Jade Stone','rarity'=>'epic'],
    28 => ['item_id'=>34364,'amount'=>50,'points'=>25,'item_name'=>'Token Eter','rarity'=>'legendary'],
    29 => ['item_id'=>1970,'amount'=>20,'points'=>30,'item_name'=>'Downgrade Stone','rarity'=>'legendary'],
    30 => ['item_id'=>1,'amount'=>1,'points'=>50,'item_name'=>'Helmet BP Season 1','rarity'=>'mythic'],
];

// ===== AUTO CLAIM LOOP =====
$claimedNow = [];
$startDay = empty($claimedDays) ? 1 : (max($claimedDays) + 1);

for ($d = $startDay; $d <= $daysSinceStart; $d++) {
    if (!isset($rewardMapping[$d])) break;

    $item = $rewardMapping[$d];
    $sqlInsert = "INSERT INTO TblWebItemInfo (UID,CID,ItemPrototypeID,Amount) VALUES (?,?,?,?)";
    $stmtInsert = odbc_prepare($Get_Game, $sqlInsert);
    $ok = odbc_execute($stmtInsert, [$UID,$CharCID,$item['item_id'],$item['amount']]);

    if ($ok) {
        $claimedDays[] = $d;
        $progressData[$UID]["progress_points"] += $item['points'];
        $claimedNow[] = [
            "day"=>$d,
            "itemid"=>$item['item_id'],
            "item_name"=>$item['item_name'],
            "amount"=>$item['amount'],
            "rarity"=>$item['rarity'],
            "points"=>$item['points']
        ];
    }
}

$progressData[$UID]["claimed_days"] = $claimedDays;
$progressData[$UID]["last_claim_date"] = $today;
file_put_contents($progressFile, json_encode($progressData, JSON_PRETTY_PRINT));

$seasonTarget = 100;
$currentPoints = $progressData[$UID]["progress_points"];

echo json_encode([
    "success"=>true,
    "message"=>"🎉 Rewards claimed successfully!",
    "claimed_today"=>$claimedNow,
    "claimed_days"=>$claimedDays,
    "total_claimed"=>count($claimedDays),
    "progress_points"=>$currentPoints,
    "season_complete"=>($currentPoints >= $seasonTarget),
    "season_progress_percent"=>round(($currentPoints/$seasonTarget)*100,1),
    "next_reward_day"=>($daysSinceStart<30)?$daysSinceStart+1:null,
    "season_start"=>$seasonStart,
    "season_end"=>$seasonEnd,
    "battlepass_expiry"=>$seasonEnd
]);
?>
