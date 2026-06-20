<?php
// booking-process.php - JamboSafaris Booking Processing
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
require_once 'email-config.php'; // ADD THIS LINE
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

// Check if form was submitted
if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: packages.php");
    exit();
}

// Get form data
$package_id = intval($_POST['package_id'] ?? 0);
$travel_date = $_POST['travel_date'] ?? '';
$num_people = intval($_POST['num_people'] ?? 1);
$special_requests = trim($_POST['special_requests'] ?? '');
$user_id = $_SESSION['user_id'];

// Validate package exists
$package = $conn->query("SELECT * FROM packages WHERE id = $package_id AND is_published = 1")->fetch_assoc();
if(!$package) {
    $_SESSION['booking_error'] = "Invalid package selected.";
    header("Location: packages.php");
    exit();
}

// Validate travel date (must be at least 7 days in advance)
$min_date = date('Y-m-d', strtotime('+7 days'));
if($travel_date < $min_date) {
    $_SESSION['booking_error'] = "Travel date must be at least 7 days in advance.";
    header("Location: package-details.php?id=$package_id");
    exit();
}

// Validate number of people
if($num_people < 1 || $num_people > 10) {
    $_SESSION['booking_error'] = "Number of people must be between 1 and 10.";
    header("Location: package-details.php?id=$package_id");
    exit();
}

// Calculate amounts
$total_amount = $package['price'] * $num_people;
$deposit_amount = $total_amount / 2; // 50% deposit

// Generate unique booking reference
$booking_ref = 'BK' . date('Ymd') . rand(1000, 9999);

// Begin transaction
$conn->begin_transaction();

try {
    // Insert booking
    $stmt = $conn->prepare("INSERT INTO bookings (
        booking_reference, user_id, package_id, booking_date, num_people, 
        total_amount, deposit_amount, special_requests, status, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
    
    $stmt->bind_param("siisidds", 
        $booking_ref, $user_id, $package_id, $travel_date, $num_people,
        $total_amount, $deposit_amount, $special_requests
    );
    
    if(!$stmt->execute()) {
        throw new Exception("Failed to create booking: " . $stmt->error);
    }
    
    $booking_id = $stmt->insert_id;
    $stmt->close();
    
    // Add notification for admin
    $notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link, created_at) VALUES (?, ?, ?, NOW())");
    $notif_type = 'booking';
    $notif_message = "New booking #{$booking_id} for {$package['title']} - KES " . number_format($deposit_amount) . " deposit required";
    $notif_link = "admin_view_booking.php?id=$booking_id";
    $notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
    $notif_stmt->execute();
    $notif_stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    // ========== SEND EMAILS ==========
    try {
        $mailer = new JamboMailer($conn);
        
        // Send booking confirmation email to customer
        $email_sent = $mailer->sendBookingConfirmation($booking_id);
        
        if(!$email_sent) {
            // Log error but don't stop the booking process
            error_log("Failed to send booking confirmation email for booking ID: $booking_id");
        }
        
        // Also send payment verification alert to admin (if needed)
        // $mailer->sendPaymentVerificationAlert($booking_id);
        
    } catch (Exception $e) {
        // Log email error but don't interrupt the user
        error_log("Email Error in booking-process.php: " . $e->getMessage());
    }
    // ========== END EMAILS ==========
    
    // Redirect to booking confirmation page
    header("Location: booking-confirmation.php?id=$booking_id");
    exit();
    
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['booking_error'] = "An error occurred: " . $e->getMessage();
    header("Location: package-details.php?id=$package_id");
    exit();
}
?>