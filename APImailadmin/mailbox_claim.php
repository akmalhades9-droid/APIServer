<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set("Asia/Kuala_Lumpur");
include 'configz.php'; // $Get_Game ODBC siap

// ===== DEBUG POST =====
file_put_contents(__DIR__."/claim_debug.log", date("Y-m-d H:i:s")." POST Data:\n".print_r($_POST,true)."\n\n", FILE_APPEND);

// ===== GET DATA =====
$UID = isset($_POST['UID']) ? (int)$_POST['UID'] : 0;
$CharName = isset($_POST['CharCID']) ? $_POST['CharCID'] : '';
$ItemID = isset($_POST['ItemID']) ? (int)$_POST['ItemID'] : 0;
$MailID = isset($_POST['MailID']) ? $_POST['MailID'] : '';

// ===== VALIDASI =====
if ($UID<=0 || empty($CharName) || $ItemID<=0 || empty($MailID)) {
    echo json_encode(["status"=>"error","message"=>"Invalid request parameters"]);
    exit;
}

// ===== AMBIL NUMERIC CID DARI DB =====
$sqlCID = "SELECT CID FROM CharInfo WHERE Name=?";
$stmtCID = odbc_prepare($Get_Game, $sqlCID);
odbc_execute($stmtCID, [$CharName]);
$rowCID = odbc_fetch_array($stmtCID);
if (!$rowCID) {
    echo json_encode(["status"=>"error","message"=>"Character not found"]);
    exit;
}
$CharCID = (int)$rowCID['CID'];

// ===== LOAD MAILBOX JSON =====
$mailboxFile = __DIR__."/mailbox.json";
if (!file_exists($mailboxFile)) file_put_contents($mailboxFile,"[]");
$mailboxData = json_decode(file_get_contents($mailboxFile), true);
if (!is_array($mailboxData)) $mailboxData = [];

// ===== CARI MAIL =====
$mailFound = false;
foreach ($mailboxData as &$mail) {
    if (isset($mail['ID'],$mail['ItemID'],$mail['Claimed'],$mail['PlayerID']) &&
        $mail['ID']==$MailID && $mail['PlayerID']==$UID && $mail['Claimed']===false)
    {
        $mailFound = true;

        // ===== INSERT ITEM =====
        $Amount = 1; // lock 1
        $sqlInsert = "INSERT INTO TblWebItemInfo (UID,CID,ItemPrototypeID,Amount) VALUES (?,?,?,?)";
        $stmtInsert = odbc_prepare($Get_Game, $sqlInsert);
        $ok = odbc_execute($stmtInsert, [$UID,$CharCID,(int)$mail['ItemID'],$Amount]);

        if ($ok) {
            $mail['Claimed'] = true;
            $mail['ClaimedDate'] = date("Y-m-d H:i:s");
            file_put_contents($mailboxFile,json_encode($mailboxData,JSON_PRETTY_PRINT));

            file_put_contents(__DIR__."/claim_debug.log", date("Y-m-d H:i:s")." Inserted item: UID=$UID, CharCID=$CharCID, ItemID={$mail['ItemID']}\n", FILE_APPEND);

            echo json_encode([
                "status"=>"success",
                "message"=>"Item {$mail['ItemID']} successfully claimed for UID $UID, Character $CharName.",
                "item_id" => (int)$mail['ItemID'],
                "amount" => $Amount,
                "MailID" => $MailID
            ]);
        } else {
            echo json_encode(["status"=>"error","message"=>"Failed to insert item","sql_error"=>odbc_errormsg($Get_Game)]);
        }
        exit;
    }
}

if (!$mailFound) {
    echo json_encode(["status"=>"error","message"=>"Mail item not found or already claimed"]);
}
