<?php
header('Content-Type: application/json; charset=utf-8');
include 'config.php';

// ==== GET POST ====
$UID     = $_POST['UID']     ?? 0;
$CharCID = $_POST['CharCID'] ?? 0;
$ItemID  = $_POST['ItemID']  ?? 0;
$Amount  = $_POST['Amount']  ?? 1;
$Price   = $_POST['Price']   ?? 0;

// ==== VALIDATION ====
if (!$UID || !$CharCID || !$ItemID || !$Amount || !$Price) {
    echo json_encode(["success"=>false,"message"=>"Invalid parameters"]);
    exit;
}

// ==== CHECK Cash ====
$sql = "SELECT Cash FROM usertbl WHERE uid = ?";
$stmt = odbc_prepare($Get_User, $sql);
odbc_execute($stmt, [$UID]);

if (!($row = odbc_fetch_array($stmt))) {
    echo json_encode(["success"=>false,"message"=>"Account not found"]);
    exit;
}

$Cash      = (int)$row['Cash'];
$TotalPrice = (int)$Price * (int)$Amount;

if ($Cash < $TotalPrice) {
    echo json_encode([
        "success"=>false,
        "message"=>"Not enough Cashs",
        "current_Cash"=>$Cash,
        "need"=>$TotalPrice
    ]);
    exit;
}

// ==== DEDUCT Cash ====
$newCash = $Cash - $TotalPrice;
$update = odbc_exec($Get_User, "UPDATE usertbl SET Cash = $newCash WHERE uid = $UID");

// ==== INSERT ITEM TO WEB INVENTORY ====
$sqlInsert = "
    INSERT INTO TblWebItemInfo (UID, CID, ItemPrototypeID, Amount)
    VALUES (?, ?, ?, ?)
";
$stmtInsert = odbc_prepare($Get_Game, $sqlInsert);
$ok = odbc_execute($stmtInsert, [$UID, $CharCID, $ItemID, $Amount]);

if (!$ok) {
    echo json_encode([
        "success"=>false,
        "message"=>"Failed to insert item",
        "sql"=>$sqlInsert,
        "params"=>[$UID,$CharCID,$ItemID,$Amount],
        "newCashs"=>$newCash // tetap hantar Cash semasa
    ]);
    exit;
}

// ==== SUCCESS ====
echo json_encode([
    "success"=>true,
    "message"=>"Item purchased successfully",
    "itemid"=>$ItemID,
    "amount"=>$Amount,
    "newCashs"=>$newCash // <-- penting! sama dengan client side
]);
