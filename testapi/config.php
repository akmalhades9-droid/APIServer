<?php
session_start();

// Database config
$userServer = "31.58.143.7";
$userSQL    = "sa";
$passSQL    = "Pizam6645@";
$userDB     = "youxiuser";

$gameServer = "31.58.143.7";
$gameSQL    = "sa";
$gamePass   = "Pizam6645@";
$gameDB     = "ROLgame";

// Connect User DB
$Get_User = odbc_connect("Driver={SQL Server};Server=$userServer;Database=$userDB;", $userSQL, $passSQL);
if (!$Get_User) die("Failed connect to youxiuser DB");

// Connect Game DB
$Get_Game = odbc_connect("Driver={SQL Server};Server=$gameServer;Database=$gameDB;", $gameSQL, $gamePass);
if (!$Get_Game) die("Failed connect to ROLgame DB");

// Deduct points
function SetCash($newPoints, $UID){
    global $Get_User;
    $stmt = odbc_prepare($Get_User, "UPDATE usertbl SET Point=? WHERE uid=?");
    return odbc_execute($stmt, [$newPoints, $UID]);
}
?>
