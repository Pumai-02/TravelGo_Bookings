<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$id = $_GET['id'];

// Get image
$stmt = $conn->prepare("SELECT image FROM destinations WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

// Delete image file
if (!empty($data['image']) && file_exists("../" . $data['image'])) {
    unlink("../" . $data['image']);
}

// Delete record
$stmt = $conn->prepare("DELETE FROM destinations WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: manage_destinations.php?deleted=1");
exit;
