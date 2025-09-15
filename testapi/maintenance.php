<?php
header('Content-Type: application/json; charset=utf-8');
include 'config.php'; // optional, jika mahu ambil dari DB

// Contoh hardcode status maintenance
$maintenance = [
    'battlepass' => false,   // true = maintenance, button disable
    'shop_point' => false,
    'shop_cash'  => false,
    'Fame_Activement'  => false
];


echo json_encode($maintenance, JSON_UNESCAPED_UNICODE);