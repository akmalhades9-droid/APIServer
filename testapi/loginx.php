<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'config.php';

$account = $_POST['account'] ?? '';
$password = $_POST['password'] ?? '';

$sql = "SELECT uid, account, passwd, Point FROM usertbl WHERE LTRIM(RTRIM(account)) = ? AND LTRIM(RTRIM(passwd)) = ?";
$stmt = odbc_prepare($Get_User, $sql);
$exec = odbc_execute($stmt, [$account, $password]);

if($exec && ($data = odbc_fetch_array($stmt))){
    // Connect game DB untuk ambil char
    $stmtChar = odbc_prepare($Get_Game, '
        SELECT CharInfo.Name as Name, CharInfo.CID as CID
        FROM CharInfo
        JOIN UserInfo ON UserInfo.Char1 = CharInfo.CID
                      OR UserInfo.Char2 = CharInfo.CID
                      OR UserInfo.Char3 = CharInfo.CID
                      OR UserInfo.Char4 = CharInfo.CID
                      OR UserInfo.Char5 = CharInfo.CID
        WHERE UserInfo.UID = ?
    ');
    odbc_execute($stmtChar, [$data['uid']]);

    $chars = [];
    while($c = odbc_fetch_array($stmtChar)){
        $chars[] = ['Name'=>$c['Name'], 'CID'=>$c['CID']];
    }

    $_SESSION['UID'] = $data['uid'];
    $_SESSION['Point'] = $data['Point'];

    $response = [
        'success'=>true,
        'UID'=>$data['uid'],
        'points'=>$data['Point'],
        'chars'=>$chars,
        'message'=>'Login successful'
    ];
} else {
    $response = [
        'success'=>false,
        'message'=>'Login failed'
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
