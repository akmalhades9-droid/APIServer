<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'config.php';

// Hardcode data contoh
$items = [
    ["ItemPrototypeID"=>156, "ItemName"=>"SuperJade x50",  "Amount"=>50, "Cash"=>300],
    ["ItemPrototypeID"=>158, "ItemName"=>"Awaken Stone x200", "Amount"=>200, "Cash"=>100],
    ["ItemPrototypeID"=>159, "ItemName"=>"Jade Stone x200", "Amount"=>200, "Cash"=>100],
    ["ItemPrototypeID"=>115, "ItemName"=>"Downgrade Stone x250", "Amount"=>250, "Cash"=>200],
    ["ItemPrototypeID"=>165, "ItemName"=>"Cape VIP",  "Amount"=>1, "Cash"=>350]
];

$response = [
    'success' => true,
    'items'   => []
];

$iconBaseUrl = "http://31.58.143.7/testapi1/images/";

foreach ($items as $it) {
    $response['items'][] = [
        'ItemPrototypeID' => $it['ItemPrototypeID'],
        'ItemName'        => $it['ItemName'],
        'Cash'           => $it['Cash'],
        'Amount'          => $it['Amount'],
        'Icon'            => $iconBaseUrl . $it['ItemPrototypeID'] . ".png"
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>