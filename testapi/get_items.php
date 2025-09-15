<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'config.php';

// Hardcode data contoh
$items = [
    ["ItemPrototypeID"=>4, "ItemName"=>"Red Cape",  "Amount"=>1, "Point"=>6000],
    ["ItemPrototypeID"=>5, "ItemName"=>"Blue Cape", "Amount"=>1, "Point"=>6000],
    ["ItemPrototypeID"=>6, "ItemName"=>"Black Cape", "Amount"=>5, "Point"=>6000],
    ["ItemPrototypeID"=>1, "ItemName"=>"Human Santa RedBlack", "Amount"=>1, "Point"=>250],
    ["ItemPrototypeID"=>2, "ItemName"=>"Akkan Santa RedBlack",  "Amount"=>1, "Point"=>250],
    ["ItemPrototypeID"=>3, "ItemName"=>"Off Santa RedBlack", "Amount"=>1, "Point"=>250],
    ["ItemPrototypeID"=>9200, "ItemName"=>"Name Card", "Amount"=>1, "Point"=>3000],
    ["ItemPrototypeID"=>166, "ItemName"=>"Trained Iguandon MK",  "Amount"=>1, "Point"=>20000],
    ["ItemPrototypeID"=>157, "ItemName"=>"Trained Tiger KR", "Amount"=>1, "Point"=>20000]
];

$response = [
    'success' => true,
    'items'   => []
];

$iconBaseUrl = "http://31.58.143.7/testapi/images/";

foreach ($items as $it) {
    $response['items'][] = [
        'ItemPrototypeID' => $it['ItemPrototypeID'],
        'ItemName'        => $it['ItemName'],
        'Point'           => $it['Point'],
        'Amount'          => $it['Amount'],
        'Icon'            => $iconBaseUrl . $it['ItemPrototypeID'] . ".png"
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>