<?php
require '../auth.php';
require_role('admin');
require '../db.php';

// Get payment ID
$payment_id = (int) ($_GET['id'] ?? 0);

if ($payment_id <= 0) {
    $_SESSION['error'] = "Invalid payment ID";
    header("Location: manage_payments.php");
    exit();
}

// First, check if payment exists
$check_sql = "SELECT p.*, u.name AS user_name FROM payments p 
              LEFT JOIN users u ON p.user_id = u.id 
              WHERE p.id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $payment_id);
$check_stmt->execute();
$payment = $check_stmt->get_result()->fetch_assoc();

if (!$payment) {
    $_SESSION['error'] = "Payment not found";
    header("Location: manage_payments.php");
    exit();
}

// Store payment info for logging
$user_name = $payment['user_name'] ?? 'Unknown User';
$amount = $payment['amount'] ?? 0;

// Delete the payment
$delete_sql = "DELETE FROM payments WHERE id = ?";
$delete_stmt = $conn->prepare($delete_sql);
$delete_stmt->bind_param("i", $payment_id);

if ($delete_stmt->execute()) {
    $_SESSION['success'] = "Payment #{$payment_id} from {$user_name} for \${$amount} deleted successfully";
} else {
    $_SESSION['error'] = "Failed to delete payment: " . $conn->error;
}

header("Location: manage_payments.php");
exit();
?>