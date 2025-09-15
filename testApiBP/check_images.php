<?php
header('Content-Type: application/json; charset=utf-8');

// Script untuk check image mana yang ada dan mana yang missing
$imagesDir = __DIR__ . "/images/";
$baseUrl = "http://31.58.143.7/testApiBP/images/";

$results = [
    "existing_images" => [],
    "missing_images" => [],
    "total_checked" => 0
];

// Check images for item IDs 1001-1030
for ($i = 1001; $i <= 1030; $i++) {
    $filename = $i . ".png";
    $filepath = $imagesDir . $filename;
    
    if (file_exists($filepath)) {
        $results["existing_images"][] = [
            "item_id" => $i,
            "filename" => $filename,
            "url" => $baseUrl . $filename,
            "size" => filesize($filepath),
            "last_modified" => date("Y-m-d H:i:s", filemtime($filepath))
        ];
    } else {
        $results["missing_images"][] = [
            "item_id" => $i,
            "filename" => $filename,
            "expected_path" => $filepath
        ];
    }
    $results["total_checked"]++;
}

// Check for default fallback image
$defaultImage = $imagesDir . "default_item.png";
$results["default_image_exists"] = file_exists($defaultImage);

// Check directory permissions
$results["directory_writable"] = is_writable($imagesDir);
$results["directory_exists"] = is_dir($imagesDir);

echo json_encode($results, JSON_PRETTY_PRINT);
?>