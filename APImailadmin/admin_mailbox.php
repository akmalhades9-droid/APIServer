<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Check if admins.json exists
if (!file_exists('admins.json')) {
    echo json_encode(["success" => false, "message" => "Admin configuration not found"]);
    exit;
}

$admins = json_decode(file_get_contents('admins.json'), true);
$account = $_POST['account'] ?? '';
$password = $_POST['password'] ?? '';

// Authenticate admin
if(!isset($admins[$account]) || $admins[$account] !== $password){
    echo json_encode(["success" => false, "message" => "Unauthorized access"]);
    exit;
}

// Get mail data
$PlayerID = $_POST['PlayerID'] ?? '';
$ItemID = $_POST['ItemID'] ?? '';
$Message = $_POST['Message'] ?? '';

// Validate required fields
if(empty($PlayerID) || empty($Message)){
    echo json_encode(["success" => false, "message" => "PlayerID and Message are required"]);
    exit;
}

try {
    // Load mailbox.json
    $mailboxFile = 'mailbox.json';
    $mailbox = file_exists($mailboxFile) ? json_decode(file_get_contents($mailboxFile), true) : [];
    
    // Ensure mailbox is an array
    if (!is_array($mailbox)) {
        $mailbox = [];
    }

    // Create new mail entry
    $entry = [
        "ID" => uniqid(),
        "PlayerID" => $PlayerID,
        "ItemID" => $ItemID,
        "Message" => $Message,
        "Claimed" => false,
        "Date" => date("Y-m-d H:i:s")
    ];

    $mailbox[] = $entry;

    // Save to file
    $result = file_put_contents($mailboxFile, json_encode($mailbox, JSON_PRETTY_PRINT));
    
    if ($result === false) {
        echo json_encode(["success" => false, "message" => "Failed to save mail to file"]);
    } else {
        echo json_encode(["success" => true, "message" => "Mail sent successfully to PlayerID $PlayerID"]);
    }

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
}
?>