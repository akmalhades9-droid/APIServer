<?php
session_start();
include 'config.php';

$uid = $_SESSION['UID'] ?? null;
$token = $_SESSION['Token'] ?? null;

if($uid && $token){
    // Clear token dalam database supaya auto-login tak lagi sah
    $stmt = odbc_prepare($Get_User, "UPDATE dbo.usertbl SET Token=NULL WHERE uid=? AND Token=?");
    odbc_execute($stmt, [$uid, $token]);
}

// Hapus session
session_unset();
session_destroy();

// Redirect ke halaman login atau index
header("Location: index.php");
exit;
?>
