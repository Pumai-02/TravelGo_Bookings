<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header("Location: destinations_list.php");
    exit;
}

// fetch to know image path
$stmt = $conn->prepare("SELECT image FROM destinations WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();

if ($row) {
    $img = $row['image'];
    // delete db row
    $del = $conn->prepare("DELETE FROM destinations WHERE id = ?");
    $del->bind_param("i", $id);
    $del->execute();

    // delete image file if exists
    if ($img && file_exists('../' . $img)) {
        @unlink('../' . $img);
    }
}

header("Location: destinations_list.php");
exit;
