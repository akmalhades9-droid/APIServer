<?php
header('Content-Type: application/json; charset=utf-8');
include 'config.php';

// ===== GLOBAL SEASON SETTING =====
$seasonStart = "2025-09-01";
$seasonEnd   = date("Y-m-d", strtotime("$seasonStart +29 days"));

// ===== USE SAME REWARD MAPPING AS claim_reward.php =====
$rewardMapping = [
    1  => ['item_id'=>1938,'amount'=>20,'points'=>5,'item_name'=>'Jade Stone','rarity'=>'legendary'],
    2  => ['item_id'=>2008,'amount'=>20,'points'=>5,'item_name'=>'Awaken Stone','rarity'=>'common'],
    3  => ['item_id'=>1938,'amount'=>20,'points'=>5,'item_name'=>'Jade Stone','rarity'=>'common'],
    4  => ['item_id'=>2008,'amount'=>20,'points'=>10,'item_name'=>'Awaken Stone','rarity'=>'common'],
    5  => ['item_id'=>1938,'amount'=>20,'points'=>10,'item_name'=>'Jade Stone','rarity'=>'uncommon'],
    6  => ['item_id'=>201,'amount'=>1,'points'=>10,'item_name'=>'Token Eter','rarity'=>'common'],
    7  => ['item_id'=>1938,'amount'=>20,'points'=>15,'item_name'=>'Jade Stone','rarity'=>'rare'],
    8  => ['item_id'=>201,'amount'=>1,'points'=>15,'item_name'=>'Token Eter','rarity'=>'uncommon'],
    9  => ['item_id'=>2008,'amount'=>20,'points'=>15,'item_name'=>'Awaken Stone','rarity'=>'uncommon'],
    10 => ['item_id'=>1,'amount'=>1,'points'=>20,'item_name'=>'Battlepass Token','rarity'=>'epic'],
    11 => ['item_id'=>1938,'amount'=>20,'points'=>5,'item_name'=>'Jade Stone','rarity'=>'common'],
    12 => ['item_id'=>2008,'amount'=>20,'points'=>10,'item_name'=>'Awaken Stone','rarity'=>'uncommon'],
    13 => ['item_id'=>2008,'amount'=>20,'points'=>10,'item_name'=>'Awaken Stone','rarity'=>'uncommon'],
    14 => ['item_id'=>1938,'amount'=>20,'points'=>15,'item_name'=>'Jade Stone','rarity'=>'uncommon'],
    15 => ['item_id'=>201,'amount'=>1,'points'=>20,'item_name'=>'Token Eter','rarity'=>'legendary'],
    16 => ['item_id'=>1,'amount'=>1,'points'=>5,'item_name'=>'Special Box','rarity'=>'common'],
    17 => ['item_id'=>2008,'amount'=>20,'points'=>10,'item_name'=>'Awaken Stone','rarity'=>'common'],
    18 => ['item_id'=>1938,'amount'=>20,'points'=>15,'item_name'=>'Jade Stone','rarity'=>'rare'],
    19 => ['item_id'=>27008,'amount'=>250,'points'=>15,'item_name'=>'Anniversary Cake','rarity'=>'rare'],
    20 => ['item_id'=>27008,'amount'=>250,'points'=>25,'item_name'=>'Anniversary Cake','rarity'=>'mythic'],
    21 => ['item_id'=>1938,'amount'=>20,'points'=>10,'item_name'=>'Jade Stone','rarity'=>'uncommon'],
    22 => ['item_id'=>1,'amount'=>1,'points'=>10,'item_name'=>'Medal 10K','rarity'=>'uncommon'],
    23 => ['item_id'=>1938,'amount'=>20,'points'=>15,'item_name'=>'Jade Stone','rarity'=>'rare'],
    24 => ['item_id'=>201,'amount'=>1,'points'=>20,'item_name'=>'Token Eter','rarity'=>'rare'],
    25 => ['item_id'=>1,'amount'=>1,'points'=>25,'item_name'=>'Medal 10K','rarity'=>'epic'],
    26 => ['item_id'=>1970,'amount'=>10,'points'=>15,'item_name'=>'Downgrade Stone','rarity'=>'epic'],
    27 => ['item_id'=>1938,'amount'=>20,'points'=>20,'item_name'=>'Jade Stone','rarity'=>'epic'],
    28 => ['item_id'=>201,'amount'=>1,'points'=>25,'item_name'=>'Token Eter','rarity'=>'legendary'],
    29 => ['item_id'=>1970,'amount'=>20,'points'=>30,'item_name'=>'Downgrade Stone','rarity'=>'legendary'],
    30 => ['item_id'=>1,'amount'=>1,'points'=>50,'item_name'=>'Helmet BP Season 1','rarity'=>'mythic'],
];

// ===== BUILD REWARDS ARRAY WITH PROPER IMAGES =====
$rewards = [];
$iconBaseUrl = "http://31.58.143.7/testApiBP/images/";

foreach ($rewardMapping as $day => $data) {
    $itemId = $data['item_id'];
    $imageName = $itemId . ".png";
    $localImagePath = __DIR__ . "/images/" . $imageName;

    $imageExists = file_exists($localImagePath);
    $imageUrl = $imageExists ? $iconBaseUrl . $imageName : $iconBaseUrl . "default_item.png";

    $rewards[] = [
        'day' => $day,
        'item_id' => $itemId,
        'item_name' => $data['item_name'],
        'item_type' => 'item',
        'reward_value' => $data['amount'],
        'amount' => $data['amount'],
        'points' => $data['points'],
        'rarity' => $data['rarity'],
        'icon' => $imageUrl,
        'image_exists' => $imageExists,
        'description' => "Day {$day}: {$data['item_name']} x{$data['amount']}"
    ];
}

// ===== RESPONSE =====
$response = [
    'success' => true,
    'name' => 'Battle Pass - Season 1',
    'start_date' => $seasonStart,
    'end_date' => $seasonEnd,
    'total_days' => 30,
    'rewards' => $rewards,
    'images_base_url' => $iconBaseUrl
];

echo json_encode($response, JSON_PRETTY_PRINT);
?>
