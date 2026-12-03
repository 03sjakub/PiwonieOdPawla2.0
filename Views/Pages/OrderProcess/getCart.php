<?php
session_start();
header('Content-Type: application/json');

$cart = isset($_SESSION['app']['koszyk']) ? $_SESSION['app']['koszyk'] : ["items" => [], "totalPricePLN" => 0, "totalPriceEUR" => 0];

echo json_encode(["koszyk" => $cart]);
?>
