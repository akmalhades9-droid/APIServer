<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set("Asia/Kuala_Lumpur");
include 'config.php';

// ===== GET POST DATA =====
$data = json_decode(file_get_contents('php://input'), true);
$UID = isset($data['UID']) ? (int)$data['UID'] : 0;
$CharCID = isset($data['CharCID']) ? (int)$data['CharCID'] : 0;

if ($UID <= 0 || $CharCID <= 0) {
    echo json_encode(["success"=>false,"message"=>"Invalid request"]);
    exit;
}

// ===== GET CURRENT FAME (DB RYL) =====
$sqlFame = "SELECT Fame, Name FROM CharInfo WHERE CID=?";
$stmt = odbc_prepare($Get_Game, $sqlFame);
odbc_execute($stmt, [$CharCID]);
$row = odbc_fetch_array($stmt);

if (!$row) {
    echo json_encode(["success"=>false,"message"=>"Character not found"]);
    exit;
}
$currentFame = (int)$row['Fame'];
$CharName    = $row['Name'];

// ===== FAME MILESTONES =====
$fameMilestones = [
    100000   => ['item_id'=>1938,'amount'=>50,'item_name'=>'Jade Stone','rarity'=>'common'],
    200000   => ['item_id'=>1938,'amount'=>200,'item_name'=>'Jade Stone','rarity'=>'uncommon'],
    300000   => ['item_id'=>2008,'amount'=>50,'item_name'=>'Awaken Stone','rarity'=>'rare'],
    500000   => ['item_id'=>2008,'amount'=>200,'item_name'=>'Awaken Stone','rarity'=>'epic'],
    750000   => ['item_id'=>1970,'amount'=>50,'item_name'=>'Downgrade Stone','rarity'=>'legendary'],
    1000000  => ['item_id'=>1,'amount'=>1,'item_name'=>'Trophy 4.5K','rarity'=>'epic'],
    25000000 => ['item_id'=>2007,'amount'=>1,'item_name'=>'Emerald Medal','rarity'=>'legendary'],
    50000000 => ['item_id'=>2008,'amount'=>1,'item_name'=>'Sapphire Medal','rarity'=>'mythic'],
    100000000=> ['item_id'=>2009,'amount'=>1,'item_name'=>'Diamond Medal','rarity'=>'divine']
];

// ===== LOAD PROGRESS JSON =====
$progressFile = __DIR__."/fame_progress.json";
if (!file_exists($progressFile)) {
    file_put_contents($progressFile, "{}");
}
$progressData = json_decode(file_get_contents($progressFile), true);
if (!isset($progressData[$CharCID])) {
    $progressData[$CharCID] = ["last_fame"=>0, "claimed"=>[]];
}

// ===== CHECK CLAIMABLE =====
$claimable = null;
$milestoneReached = 0;
foreach ($fameMilestones as $milestone => $reward) {
    if ($currentFame >= $milestone && !in_array($milestone, $progressData[$CharCID]['claimed'])) {
        $claimable = $reward;
        $milestoneReached = $milestone;
        break;
    }
}

if (!$claimable) {
    echo json_encode(["success"=>false,"message"=>"No claimable reward or already claimed"]);
    exit;
}

// ===== INSERT ITEM TO WEB INVENTORY =====
$ItemID = $claimable['item_id'];
$Amount = $claimable['amount'];

$sqlInsert = "INSERT INTO TblWebItemInfo (UID, CID, ItemPrototypeID, Amount) VALUES (?, ?, ?, ?)";
$stmtInsert = odbc_prepare($Get_Game, $sqlInsert);
$ok = odbc_execute($stmtInsert, [$UID, $CharCID, $ItemID, $Amount]);

if (!$ok) {
    echo json_encode([
        "success"=>false,
        "message"=>"Failed to insert item",
        "sql"=>$sqlInsert,
        "params"=>[$UID, $CharCID, $ItemID, $Amount],
        "error"=>odbc_errormsg($Get_Game)
    ]);
    exit;
}

// ===== UPDATE JSON PROGRESS =====
$progressData[$CharCID]['last_fame'] = max($progressData[$CharCID]['last_fame'], $milestoneReached);
$progressData[$CharCID]['claimed'][] = $milestoneReached;
file_put_contents($progressFile, json_encode($progressData, JSON_PRETTY_PRINT));

// ===== IMAGE (untuk API response sahaja) =====
$iconBaseUrl = "http://31.58.143.7/APIFameReward/images/";
$imageName = $claimable['item_id'] . ".png";
$localImagePath = __DIR__."/images/".$imageName;
$finalImagePath = file_exists($localImagePath) ? $iconBaseUrl.$imageName : $iconBaseUrl."default_item.png";

// ===== DISCORD WEBHOOK LOG =====
$webhookUrl = "https://discordapp.com/api/webhooks/1415441465689112647/N_mOX0Xv95Wrx5Xw8w08FF5Ij256qtlVmwTLdICyQQzlQPlaUNOQWCRxFp0PWPHiPHQV";

$discordEmbed = [
    "username" => "FameRewardBot",
    "content"  => "🎉 Fame reward claimed by **$CharName**!",
    "embeds" => [
        [
            "title" => "🎉 Fame Reward Claimed!",
            "color" => 0x1abc9c,
            "fields" => [
                ["name" => "Character", "value" => $CharName, "inline" => true],
                ["name" => "Fame", "value" => (string)$currentFame, "inline" => true],
                ["name" => "Reward", "value" => $claimable['item_name']." x".$claimable['amount']." (".$claimable['rarity'].")", "inline" => false],
            ],
            "thumbnail" => ["url" => $finalImagePath],
            "timestamp" => date("c")
        ]
    ]
];

$ch = curl_init($webhookUrl);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($discordEmbed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // bypass kalau server takde cert
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

// Debug log
$logMsg = date("Y-m-d H:i:s")." HTTP $httpcode | cURL Error: $curlErr | Response: ".$response."\n";
file_put_contents(__DIR__."/webhook_debug.log", $logMsg, FILE_APPEND);

// ===== RESPONSE =====
echo json_encode([
    "success"=>true,
    "message"=>"🎉 You claimed reward for $milestoneReached Fame!",
    "fame"=>$currentFame,
    "milestone"=>$milestoneReached,
    "item_id"=>$claimable['item_id'],
    "item_name"=>$claimable['item_name'],
    "amount"=>$claimable['amount'],
    "rarity"=>$claimable['rarity'],
    "image"=>$finalImagePath
]);
