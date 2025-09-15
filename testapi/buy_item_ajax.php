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

// ==== CHECK POINT ====
$sql = "SELECT Point FROM usertbl WHERE uid = ?";
$stmt = odbc_prepare($Get_User, $sql);
odbc_execute($stmt, [$UID]);

if (!($row = odbc_fetch_array($stmt))) {
    echo json_encode(["success"=>false,"message"=>"Account not found"]);
    exit;
}

$Point      = (int)$row['Point'];
$TotalPrice = (int)$Price * (int)$Amount;

if ($Point < $TotalPrice) {
    echo json_encode([
        "success"=>false,
        "message"=>"Not enough points",
        "current_point"=>$Point,
        "need"=>$TotalPrice
    ]);
    exit;
}

// ==== DEDUCT POINT ====
$newPoint = $Point - $TotalPrice;
$update = odbc_exec($Get_User, "UPDATE usertbl SET Point = $newPoint WHERE uid = $UID");

// ==== INSERT ITEM TO WEB INVENTORY ====
$sqlInsert = "INSERT INTO TblWebItemInfo (UID, CID, ItemPrototypeID, Amount) VALUES (?, ?, ?, ?)";
$stmtInsert = odbc_prepare($Get_Game, $sqlInsert);
$ok = odbc_execute($stmtInsert, [$UID, $CharCID, $ItemID, $Amount]);

if (!$ok) {
    echo json_encode([
        "success"=>false,
        "message"=>"Failed to insert item",
        "sql"=>$sqlInsert,
        "params"=>[$UID,$CharCID,$ItemID,$Amount],
        "newPoints"=>$newPoint
    ]);
    exit;
}

// ==== GET ITEM NAME (guna get_items.php) ====
$ItemName = "Unknown Item";

$itemJson = @file_get_contents("http://31.58.143.7/testapi/get_items.php");
if ($itemJson !== false) {
    $itemData = json_decode($itemJson, true);

    if ($itemData && isset($itemData['items'])) {
        foreach ($itemData['items'] as $itm) {
            if ((int)$itm['ItemPrototypeID'] === (int)$ItemID) {
                $ItemName = $itm['ItemName'];
                break;
            }
        }
    }
}


// ==== SUCCESS RESPONSE ====
echo json_encode([
    "success"=>true,
    "message"=>"Item purchased successfully",
    "itemid"=>$ItemID,
    "itemname"=>$ItemName,
    "amount"=>$Amount,
    "newPoints"=>$newPoint
]);

// ==== LOG TO FILE & DISCORD ====
try {
    $CreateID = uniqid("BUY_");
    $IP = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    LogRedeemPurchase($UID, $CharCID, $CreateID, $ItemID, $ItemName, $Amount, $TotalPrice, $IP);
    LogPurchase($UID, $CharCID, $CreateID, $ItemID, $ItemName, $Amount, $TotalPrice, $IP);

} catch (Exception $e) {
    error_log("Webhook error: " . $e->getMessage());
}


// =================== FUNCTIONS =================== //

function LogRedeemPurchase($UID, $CID, $CreateID, $ItemPrototypeID, $ItemName, $Amount, $Point, $IP)
{
    $dateTime = new DateTime();
    $formattedItemIn = $dateTime->format('Y-m-d H:i:s');

    $purchaseData = array(
        'CreateID' => $CreateID,
        'UID' => $UID,
        'CID' => $CID,
        'ItemPrototypeID' => $ItemPrototypeID,
        'ItemName' => $ItemName,
        'Amount' => $Amount,
        'Point' => $Point,
        'ItemIn' => $formattedItemIn,
        'IP' => $IP
    );

    $logFilePath = 'data/purchase_log.json';
    if (!file_exists($logFilePath)) {
        file_put_contents($logFilePath, '');
    }
    file_put_contents($logFilePath, json_encode($purchaseData) . PHP_EOL, FILE_APPEND);
}

function LogPurchase($UID, $CID, $CreateID, $ItemPrototypeID, $ItemName, $Amount, $Point, $IP)
{
    $webhookURL = "https://discord.com/api/webhooks/1377049793330937856/okBi-d9468zIWWaoSlgyiS6mWzIYYnsqwNZF8jByl9r_F5fqNbZ-yghWGTLPp3efTPIt";

    $message = [
    'embeds' => [
        [
            'title' => '🛒 Redeem Item Purchase Notification',
            'color' => 3066993, 
            'fields' => [
                ['name' => '👤 UID', 'value' => $UID, 'inline' => true],
                ['name' => '🎮 CID', 'value' => $CID, 'inline' => true],
                ['name' => '📦 Item ID', 'value' => $ItemPrototypeID, 'inline' => true],
                ['name' => '✨ Item Name', 'value' => $ItemName, 'inline' => true],
                ['name' => '🔢 Amount', 'value' => $Amount, 'inline' => true],
                ['name' => '💎 Point', 'value' => $Point, 'inline' => true],
                ['name' => '🌍 IP', 'value' => $IP, 'inline' => true],
            ],
            'timestamp' => date('c') 
        ]
    ]
];


    $ch = curl_init($webhookURL);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); 
    $error = curl_error($ch);
    curl_close($ch);

    if ($httpCode != 204) {
        throw new Exception("Failed to send webhook notification: $error");
    }
}
