<?php
// Configuration file for mail admin system
define('DB_FILE', 'mailbox.json');
define('ADMIN_FILE', 'admins.json');
define('TOKENS_FILE', 'admin_tokens.json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Function to log errors
function logError($message) {
    $log = date('Y-m-d H:i:s') . " - ERROR: " . $message . PHP_EOL;
    file_put_contents('error.log', $log, FILE_APPEND);
}

// Function to validate JSON data
function validateJson($json) {
    json_decode($json);
    return (json_last_error() == JSON_ERROR_NONE);
}

// Function to safely read JSON file
function readJsonFile($filename) {
    if (!file_exists($filename)) {
        return [];
    }
    
    $content = file_get_contents($filename);
    if ($content === false) {
        logError("Failed to read file: $filename");
        return [];
    }
    
    $data = json_decode($content, true);
    if ($data === null) {
        logError("Invalid JSON in file: $filename");
        return [];
    }
    
    return $data;
}

// Function to safely write JSON file
function writeJsonFile($filename, $data) {
    $json = json_encode($data, JSON_PRETTY_PRINT);
    if ($json === false) {
        logError("Failed to encode JSON for file: $filename");
        return false;
    }
    
    $result = file_put_contents($filename, $json);
    if ($result === false) {
        logError("Failed to write file: $filename");
        return false;
    }
    
    return true;
}
?>