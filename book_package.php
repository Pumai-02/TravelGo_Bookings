<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$package_id = (int) $_POST['package_id'];
$travelers  = (int) $_POST['travelers'];
$date_start = $_POST['date_start'];
$date_end   = $_POST['date_end'];

$stmt = $conn->prepare("SELECT price FROM packages WHERE id=?");
$stmt->bind_param("i", $package_id);
$stmt->execute();
$price = $stmt->get_result()->fetch_assoc()['price'];

$total = $price * $travelers;

$stmt = $conn->prepare("
    INSERT INTO bookings (user_id, destination_id, travelers, total, date_start, date_end)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param("iiidss",
    $_SESSION['user_id'],
    $package_id,
    $travelers,
    $total,
    $date_start,
    $date_end
);
$stmt->execute();

header("Location: success.php");
exit();
