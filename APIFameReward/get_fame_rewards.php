<?php
header('Content-Type: application/json; charset=utf-8');
include 'config.php';

// ===== GET POST DATA =====
$UID = isset($_GET['UID']) ? (int)$_GET['UID'] : 0;
$CharCID = isset($_GET['CharCID']) ? (int)$_GET['CharCID'] : 0;

$sqlFame = "SELECT Fame FROM CharInfo WHERE CID=?";
$stmt = odbc_prepare($Get_Game, $sqlFame);
odbc_execute($stmt, [$CharCID]);
$row = odbc_fetch_array($stmt);
$currentFame = $row ? (int)$row['Fame'] : 0;

// ===== FAME MILESTONES =====
$fameMilestones = [
    100000  => ['item_id'=>1938,'item_name'=>'Jade Stone','rarity'=>'common'],
    200000  => ['item_id'=>1938,'item_name'=>'Jade Stone','rarity'=>'uncommon'],
    300000  => ['item_id'=>2008,'item_name'=>'Awaken Stone','rarity'=>'rare'],
    500000  => ['item_id'=>2008,'item_name'=>'Awaken Stone','rarity'=>'epic'],
    750000 => ['item_id'=>1970,'item_name'=>'Downgrade Stone','rarity'=>'legendary'],
    1000000 => ['item_id'=>1,'item_name'=>'Trophy 4.5K','rarity'=>'epic'],
    25000000 => ['item_id'=>2007,'item_name'=>'Emerald Medal','rarity'=>'legendary'],
    50000000 => ['item_id'=>2008,'item_name'=>'Sapphire Medal','rarity'=>'mythic'],
    100000000=> ['item_id'=>2009,'item_name'=>'Diamond Medal','rarity'=>'divine']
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

// ===== BUILD LIST =====
$iconBaseUrl = "http://31.58.143.7/APIFameReward/images/";
$list = [];

foreach ($fameMilestones as $fame=>$data) {
    $reward = $data;
    $reward['fame_required'] = $fame;

    $imageName = $data['item_id'] . ".png";
    $localImagePath = __DIR__."/images/".$imageName;
    $reward['image'] = file_exists($localImagePath) ? $iconBaseUrl.$imageName : $iconBaseUrl."default_item.png";

    if (in_array($fame, $progressData[$CharCID]['claimed'])) {
        $reward['status'] = "claimed";
    } elseif ($currentFame >= $fame) {
        $reward['status'] = "available";
    } else {
        $reward['status'] = "locked";
    }

    $list[] = $reward;
}

echo json_encode([
    "success"=>true,
    "currentFame"=>$currentFame,
    "rewards"=>$list
]);
