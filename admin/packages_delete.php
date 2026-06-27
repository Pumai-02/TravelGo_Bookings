<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$id = $_GET['id'] ?? 0;

// Get old image for deletion
$stmt = $conn->prepare("SELECT image FROM packages WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if ($row) {
    if ($row['image'] && file_exists("../" . $row['image'])) {
        unlink("../" . $row['image']);
    }

    $del = $conn->prepare("DELETE FROM packages WHERE id=?");
    $del->bind_param("i", $id);
    $del->execute();
}

header("Location: packages_list.php");
exit;
