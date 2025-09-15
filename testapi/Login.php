<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'config.php';

$account = $_POST['account'] ?? '';
$password = $_POST['password'] ?? '';
$token   = $_POST['token'] ?? '';

$loginSuccess = false;
$data = null;

// --- Auto-login via token ---
if(!empty($token)) {
    $sql = "SELECT uid, account, Point FROM dbo.usertbl WHERE Token=?";
    $stmt = odbc_prepare($Get_User, $sql);
    $exec = odbc_execute($stmt, [$token]);

    if($exec && ($data = odbc_fetch_array($stmt))){
        $loginSuccess = true;
    }
} else {
    // --- Normal login using account/password ---
    $sql = "SELECT uid, account, passwd, Point FROM dbo.usertbl 
            WHERE LTRIM(RTRIM(account))=? AND LTRIM(RTRIM(passwd))=?";
    $stmt = odbc_prepare($Get_User, $sql);
    $exec = odbc_execute($stmt, [$account, $password]);

    if($exec && ($data = odbc_fetch_array($stmt))){
        // Generate token baru
        $token = bin2hex(random_bytes(32));
        $stmtUpdate = odbc_prepare($Get_User, "UPDATE dbo.usertbl SET Token=? WHERE uid=?");
        odbc_execute($stmtUpdate, [$token, $data['uid']]);
        $loginSuccess = true;
    }
}

// --- Jika login berjaya ---
if($loginSuccess){
    // Ambil char user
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

    // Simpan session
    $_SESSION['UID'] = $data['uid'];
    $_SESSION['Point'] = $data['Point'];
    $_SESSION['Token'] = $token;

    // --- Log login/token ---
    $stmtLog = odbc_prepare($Get_User, "
        INSERT INTO log_logintoken (UID, Token, IP, LoginTime)
        VALUES (?, ?, ?, GETDATE())
    ");
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    odbc_execute($stmtLog, [$data['uid'], $token, $ip]);

    $response = [
        'success'=>true,
        'UID'=>$data['uid'],
        'points'=>$data['Point'],
        'token'=>$token,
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
