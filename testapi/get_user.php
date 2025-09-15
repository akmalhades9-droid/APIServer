<?php
header('Content-Type: application/json; charset=utf-8');
include 'config.php'; // Get Db

$uid = isset($_GET['UID']) ? intval($_GET['UID']) : 0;
if($uid <= 0){
    echo json_encode(['success'=>false, 'message'=>'Invalid UID']);
    exit;
}

$sql = "SELECT Point FROM usertbl WHERE uid = ?";
$stmt = odbc_prepare($Get_User, $sql);
$exec = odbc_execute($stmt, [$uid]);

if($exec && ($data = odbc_fetch_array($stmt))){
    $response = [
        'success' => true,
        'UID' => $uid,
        'points' => $data['Point']
    ];
} else {
    $response = [
        'success' => false,
        'message' => 'User not found'
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
