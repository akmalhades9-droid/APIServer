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

// ==== CHECK CASH ====
$sql = "SELECT Cash FROM usertbl WHERE uid = ?";
$stmt = odbc_prepare($Get_User, $sql);
odbc_execute($stmt, [$UID]);

if (!($row = odbc_fetch_array($stmt))) {
    echo json_encode(["success"=>false,"message"=>"Account not found"]);
    exit;
}

$Cash       = (int)$row['Cash'];
$TotalPrice = (int)$Price * (int)$Amount;

if ($Cash < $TotalPrice) {
    echo json_encode([
        "success"=>false,
        "message"=>"Not enough Cash",
        "current_Cash"=>$Cash,
        "need"=>$TotalPrice
    ]);
    exit;
}

// ==== DEDUCT CASH ====
$newCash = $Cash - $TotalPrice;
$update  = odbc_exec($Get_User, "UPDATE usertbl SET Cash = $newCash WHERE uid = $UID");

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
        "newCash"=>$newCash
    ]);
    exit;
}

// ==== GET ITEM NAME ====
$ItemName = "Unknown Item";
$itemJson = @file_get_contents("http://31.58.143.7/testapi1/get_items.php");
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

// ==== GET CHARACTER NAME ====
$CharName = "Unknown";
$sqlChar = "SELECT Name FROM CharInfo WHERE CID = ?";
$stmtChar = odbc_prepare($Get_Game, $sqlChar);
odbc_execute($stmtChar, [$CharCID]);
if ($rowChar = odbc_fetch_array($stmtChar)) {
    $CharName = $rowChar['Name'];
}

// ==== SUCCESS RESPONSE ====
echo json_encode([
    "success"=>true,
    "message"=>"Item purchased successfully",
    "itemid"=>$ItemID,
    "itemname"=>$ItemName,
    "amount"=>$Amount,
    "newCash"=>$newCash,
    "character_name"=>$CharName
]);

// ==== LOG TO FILE & DISCORD ====
try {
    $CreateID = uniqid("BUY_");
    $IP = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    LogPurchase($UID, $CharName, $CreateID, $ItemID, $ItemName, $Amount, $TotalPrice, $IP);

} catch (Exception $e) {
    error_log("Webhook error: " . $e->getMessage());
}

// =================== FUNCTIONS =================== //
function LogPurchase($UID, $CharName, $CreateID, $ItemPrototypeID, $ItemName, $Amount, $Cash, $IP)
{
    $webhookURL = "https://discordapp.com/api/webhooks/1413651899046957156/_eOrGvisbTM6VhqjA4e6w9nXFjjJXiWzACrP_zuakDSQ3HL5XPSojMWkhPwr2boFNWyg";

    $message = [
        'embeds' => [
            [
                'title' => '🛒 Redeem Item Purchase Notification',
                'color' => 3066993,
                'fields' => [
                    ['name' => '👤 UID', 'value' => $UID, 'inline' => true],
                    ['name' => '📝 Character', 'value' => $CharName, 'inline' => true],
                    ['name' => '📦 Item ID', 'value' => $ItemPrototypeID, 'inline' => true],
                    ['name' => '✨ Item Name', 'value' => $ItemName, 'inline' => true],
                    ['name' => '🔢 Amount', 'value' => $Amount, 'inline' => true],
                    ['name' => '💵 Cash Used', 'value' => $Cash, 'inline' => true],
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
?>
