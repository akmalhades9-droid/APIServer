<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// This endpoint doesn't require authentication for admin to view all mails
// If you want to add authentication, uncomment below code

/*
if (!file_exists('admins.json')) {
    echo json_encode(["success" => false, "message" => "Admin configuration not found"]);
    exit;
}

$admins = json_decode(file_get_contents('admins.json'), true);
$account = $_POST['account'] ?? $_GET['account'] ?? '';
$password = $_POST['password'] ?? $_GET['password'] ?? '';

if(!isset($admins[$account]) || $admins[$account] !== $password){
    echo json_encode(["success" => false, "message" => "Unauthorized access"]);
    exit;
}
*/

try {
    $mailboxFile = 'mailbox.json';
    $mailbox = file_exists($mailboxFile) ? json_decode(file_get_contents($mailboxFile), true) : [];
    
    // Ensure mailbox is an array
    if (!is_array($mailbox)) {
        $mailbox = [];
    }

    echo json_encode(["success" => true, "mails" => $mailbox]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
}
?>