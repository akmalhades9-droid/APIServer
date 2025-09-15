<?php
header('Content-Type: application/json; charset=utf-8');
include 'config.php';

$UID = $_GET['uid'] ?? 0;

if (!$UID) {
    echo json_encode(["success"=>false,"message"=>"Invalid UID"]);
    exit;
}

$sql = "SELECT Cash FROM usertbl WHERE uid = ?";
$stmt = odbc_prepare($Get_User, $sql);
odbc_execute($stmt, [$UID]);

if ($row = odbc_fetch_array($stmt)) {
    echo json_encode([
        "success" => true,
        "Cash"   => (int)$row['Cash']
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "User not found"
    ]);
}
