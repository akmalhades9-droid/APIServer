<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$UID = $_GET['UID'] ?? '';

if(empty($UID)){
    echo json_encode(["status" => "error", "message" => "Missing UID parameter"]);
    exit;
}

try {
    $mailboxFile = 'mailbox.json';
    $mailbox = file_exists($mailboxFile) ? json_decode(file_get_contents($mailboxFile), true) : [];
    
    if (!is_array($mailbox)) $mailbox = [];

    // ItemID → ItemName mapping
    $itemNames = [
        1 => "Jade Stone",
        1001 => "Magic Sword",
        1002 => "Healing Potion",
        2001 => "Awaken Stone",
        3001 => "Emerald Medal"
    ];

    $playerMails = [];
    foreach($mailbox as $mail){
        if((string)$mail['PlayerID'] === (string)$UID && !$mail['Claimed']){
            // cast ke integer
            $id = (int)$mail['ItemID'];
            $itemName = isset($itemNames[$id]) ? $itemNames[$id] : "Unknown Item";

            $playerMails[] = [
                "ID" => $mail['ID'],
                "ItemName" => $itemName,
                "Message" => $mail['Message'],
                "Date" => $mail['Date'],
                "Claimed" => $mail['Claimed']
            ];
        }
    }

    echo json_encode([
        "status" => "success", 
        "mails" => $playerMails,
        "count" => count($playerMails)
    ]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Error: " . $e->getMessage()]);
}
