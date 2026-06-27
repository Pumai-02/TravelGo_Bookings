<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "You must be logged in to cancel a booking.";
    header("Location: login.php");
    exit();
}

// Check if booking ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No booking specified.";
    header("Location: my_bookings.php");
    exit();
}

$booking_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Debug: Log the attempt
error_log("Cancellation attempt - Booking ID: $booking_id, User ID: $user_id");

// First, check if the booking belongs to the user
$check_sql = "SELECT b.*, d.title 
              FROM bookings b 
              JOIN destinations d ON b.destination_id = d.id
              WHERE b.id = ? AND b.user_id = ?";
$check_stmt = $conn->prepare($check_sql);

if (!$check_stmt) {
    $_SESSION['error'] = "Database error: " . $conn->error;
    header("Location: my_bookings.php");
    exit();
}

$check_stmt->bind_param("ii", $booking_id, $user_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if (!$result) {
    $_SESSION['error'] = "Database query failed: " . $conn->error;
    header("Location: my_bookings.php");
    exit();
}

$booking = $result->fetch_assoc();

if (!$booking) {
    $_SESSION['error'] = "Booking not found or you don't have permission to cancel it.";
    header("Location: my_bookings.php");
    exit();
}

// Debug: Log booking found
error_log("Booking found: " . print_r($booking, true));

// Check if booking is already cancelled
if (strtolower($booking['status']) === 'cancelled') {
    $_SESSION['error'] = "This booking is already cancelled.";
    header("Location: my_bookings.php");
    exit();
}

// Check if booking is in the past
$date_end = new DateTime($booking['date_end']);
$today = new DateTime();
if ($date_end < $today) {
    $_SESSION['error'] = "Cannot cancel a completed trip.";
    header("Location: my_bookings.php");
    exit();
}

// Update the booking status to cancelled
$update_sql = "UPDATE bookings SET status = 'cancelled' WHERE id = ?";
$update_stmt = $conn->prepare($update_sql);

if (!$update_stmt) {
    $_SESSION['error'] = "Database error: " . $conn->error;
    header("Location: my_bookings.php");
    exit();
}

$update_stmt->bind_param("i", $booking_id);

if ($update_stmt->execute()) {
    // Debug: Log successful cancellation
    error_log("Booking cancelled successfully: ID $booking_id");
    
    // Calculate refund amount based on cancellation policy
    $date_start = new DateTime($booking['date_start']);
    $days_until = $today->diff($date_start)->days;
    
    if ($days_until > 7) {
        $refund_amount = $booking['total'];
        $refund_message = "Full refund of $" . number_format($refund_amount, 2) . " will be processed within 5-7 business days.";
    } else {
        $refund_amount = $booking['total'] * 0.8;
        $refund_message = "Partial refund of $" . number_format($refund_amount, 2) . " (80%) will be processed within 5-7 business days.";
    }
    
    $_SESSION['success'] = "Booking #{$booking_id} for {$booking['title']} has been cancelled successfully. " . $refund_message;
    
} else {
    $_SESSION['error'] = "Failed to cancel booking. Database error: " . $update_stmt->error;
    error_log("Cancellation failed: " . $update_stmt->error);
}

// Close statements
if (isset($check_stmt)) $check_stmt->close();
if (isset($update_stmt)) $update_stmt->close();

// Redirect back to bookings page
header("Location: my_bookings.php");
exit();
?>