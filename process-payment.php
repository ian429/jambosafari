<?php
// process-payment.php - JamboSafaris Payment Processing
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if form was submitted
if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: packages.php");
    exit();
}

$booking_id = intval($_POST['booking_id'] ?? 0);
$payment_method = $_POST['payment_method'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);

if(!$booking_id || !$payment_method) {
    $_SESSION['payment_error'] = "Invalid payment request.";
    header("Location: dashboard.php");
    exit();
}

// Validate booking exists and belongs to user
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if(!$booking) {
    $_SESSION['payment_error'] = "Booking not found.";
    header("Location: dashboard.php");
    exit();
}

// Check if already paid
if($booking['deposit_paid']) {
    $_SESSION['payment_error'] = "Deposit already paid for this booking.";
    header("Location: booking-confirmation.php?id=$booking_id");
    exit();
}

// For demo purposes, we'll simulate successful payment
// In a real implementation, you would integrate with M-PESA API, Stripe, etc.

// Update booking status
$update = $conn->prepare("UPDATE bookings SET deposit_paid = 1, deposit_paid_date = NOW(), status = 'confirmed' WHERE id = ?");
$update->bind_param("i", $booking_id);
$update->execute();

// Add notification
$notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link, created_at) VALUES (?, ?, ?, NOW())");
$notif_type = 'payment';
$notif_message = "Payment received for booking #{$booking_id} - KES " . number_format($amount);
$notif_link = "admin_view_booking.php?id=$booking_id";
$notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
$notif_stmt->execute();

// Redirect to success page
header("Location: booking-success.php?id=$booking_id");
exit();
?>