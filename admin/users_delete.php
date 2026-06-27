<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$id = $_GET['id'];

$conn->query("DELETE FROM users WHERE id=$id");

header("Location: manage_users.php?deleted=1");
exit();
?>
