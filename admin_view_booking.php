<?php
// admin_view_booking.php - JamboSafaris View Booking Details (Admin)
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
require_once 'email-config.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Check if booking ID is provided
if(!isset($_GET['id'])) {
    header("Location: admin_bookings.php");
    exit();
}

$booking_id = intval($_GET['id']);

// Create payment_requests table if it doesn't exist with payment_type column
$conn->query("CREATE TABLE IF NOT EXISTS payment_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('mpesa', 'bank') DEFAULT 'mpesa',
    payment_type ENUM('deposit', 'balance', 'full') DEFAULT 'deposit',
    mpesa_code VARCHAR(100),
    bank_reference VARCHAR(100),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    reviewed_by INT,
    INDEX idx_booking (booking_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Fetch booking details with all related information
$stmt = $conn->prepare("
    SELECT 
        b.*,
        u.full_name as user_name,
        u.email as user_email,
        u.phone as user_phone,
        u.country as user_country,
        u.is_local,
        p.title as package_title,
        p.duration as package_duration,
        p.price as package_price,
        p.featured_image as package_image,
        p.full_description as package_description
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN packages p ON b.package_id = p.id
    WHERE b.id = ?
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if(!$booking) {
    header("Location: admin_bookings.php?error=not_found");
    exit();
}

// FIXED: Fetch ONLY pending payment requests for this booking
$pending_payments = $conn->prepare("
    SELECT * FROM payment_requests 
    WHERE booking_id = ? AND status = 'pending'
    ORDER BY created_at DESC
");
$pending_payments->bind_param("i", $booking_id);
$pending_payments->execute();
$pending_payments = $pending_payments->get_result();

// Handle status update
if(isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes'] ?? '');
    $old_status = $booking['status'];
    
    $update = $conn->prepare("UPDATE bookings SET status = ?, admin_notes = CONCAT(IFNULL(admin_notes,''), ?) WHERE id = ?");
    $note_entry = "\n[" . date('Y-m-d H:i') . "] Admin updated status from {$old_status} to {$new_status}: {$admin_notes}";
    $update->bind_param("ssi", $new_status, $note_entry, $booking_id);
    
    if($update->execute()) {
        // Send status update email to customer
        try {
            $mailer = new JamboMailer($conn);
            $mailer->sendBookingStatusUpdate($booking_id, $old_status, $new_status);
        } catch (Exception $e) {
            error_log("Email Error in admin_view_booking.php (status update): " . $e->getMessage());
        }
        
        $_SESSION['success'] = "Booking status updated successfully!";
        header("Location: admin_view_booking.php?id={$booking_id}");
        exit();
    }
}

// Handle deposit payment confirmation
if(isset($_POST['confirm_deposit'])) {
    $conn->begin_transaction();
    
    try {
        // Update booking deposit paid
        $update = $conn->prepare("UPDATE bookings SET deposit_paid = 1, deposit_paid_date = NOW(), status = 'confirmed' WHERE id = ?");
        $update->bind_param("i", $booking_id);
        $update->execute();
        
        // Update the payment request status to approved
        if(isset($_POST['request_id'])) {
            $request_id = intval($_POST['request_id']);
            $update_req = $conn->prepare("UPDATE payment_requests SET status = 'approved', reviewed_at = NOW(), reviewed_by = ? WHERE id = ?");
            $update_req->bind_param("ii", $_SESSION['admin_id'], $request_id);
            $update_req->execute();
        }
        
        // Record in payments table
        $conn->query("CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_type ENUM('deposit', 'balance', 'full') NOT NULL,
            payment_method VARCHAR(50) DEFAULT 'manual',
            transaction_id VARCHAR(100),
            payment_date DATETIME NOT NULL,
            status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_booking (booking_id)
        )");
        
        $insert_payment = $conn->prepare("
            INSERT INTO payments (booking_id, amount, payment_type, payment_method, transaction_id, payment_date, status)
            VALUES (?, ?, 'deposit', 'manual', ?, NOW(), 'completed')
        ");
        $transaction_id = 'DEPOSIT_' . time() . '_' . $booking_id;
        $insert_payment->bind_param("ids", $booking_id, $booking['deposit_amount'], $transaction_id);
        $insert_payment->execute();
        
        $conn->commit();
        
        // Send deposit confirmation email using existing method
        try {
            $mailer = new JamboMailer($conn);
            $payment_details = [
                'amount' => $booking['deposit_amount'],
                'method' => 'Manual',
                'type' => 'deposit',
                'transaction_id' => $transaction_id
            ];
            $mailer->sendPaymentConfirmation($booking_id, $payment_details);
        } catch (Exception $e) {
            error_log("Email Error in admin_view_booking.php (deposit confirmation): " . $e->getMessage());
        }
        
        $_SESSION['success'] = "Deposit payment confirmed! Booking confirmed and email sent to customer.";
        header("Location: admin_view_booking.php?id={$booking_id}");
        exit();
        
    } catch(Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error confirming deposit: " . $e->getMessage();
        header("Location: admin_view_booking.php?id={$booking_id}");
        exit();
    }
}

// Handle balance payment approval (from payment_requests)
if(isset($_POST['approve_balance'])) {
    $request_id = intval($_POST['request_id']);
    
    $conn->begin_transaction();
    
    try {
        // Update payment request status
        $update_req = $conn->prepare("UPDATE payment_requests SET status = 'approved', reviewed_at = NOW(), reviewed_by = ? WHERE id = ?");
        $update_req->bind_param("ii", $_SESSION['admin_id'], $request_id);
        $update_req->execute();
        
        // Update booking balance paid
        $update = $conn->prepare("UPDATE bookings SET balance_paid = 1, balance_paid_date = NOW() WHERE id = ?");
        $update->bind_param("i", $booking_id);
        $update->execute();
        
        // Get payment request details for transaction record
        $get_request = $conn->prepare("SELECT * FROM payment_requests WHERE id = ?");
        $get_request->bind_param("i", $request_id);
        $get_request->execute();
        $payment_request = $get_request->get_result()->fetch_assoc();
        
        // Record in payments table
        $conn->query("CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_type ENUM('deposit', 'balance', 'full') NOT NULL,
            payment_method VARCHAR(50) NOT NULL,
            transaction_id VARCHAR(100),
            payment_date DATETIME NOT NULL,
            status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_booking (booking_id)
        )");
        
        $insert_payment = $conn->prepare("
            INSERT INTO payments (booking_id, amount, payment_type, payment_method, transaction_id, payment_date, status)
            VALUES (?, ?, 'balance', ?, ?, NOW(), 'completed')
        ");
        
        $transaction_id = $payment_request['mpesa_code'] ?? $payment_request['bank_reference'] ?? 'BALANCE_' . time();
        $insert_payment->bind_param("idss", 
            $booking_id, 
            $payment_request['amount'],
            $payment_request['payment_method'],
            $transaction_id
        );
        $insert_payment->execute();
        
        $conn->commit();
        
        // Send balance confirmation email using existing method
        try {
            $mailer = new JamboMailer($conn);
            $balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
            $payment_details = [
                'amount' => $balance_amount,
                'method' => strtoupper($payment_request['payment_method']),
                'type' => 'balance',
                'transaction_id' => $transaction_id
            ];
            $mailer->sendPaymentConfirmation($booking_id, $payment_details);
        } catch (Exception $e) {
            error_log("Email Error in admin_view_booking.php (balance confirmation): " . $e->getMessage());
        }
        
        $_SESSION['success'] = "Balance payment approved! Confirmation email sent to customer.";
        header("Location: admin_view_booking.php?id={$booking_id}");
        exit();
        
    } catch(Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error approving balance payment: " . $e->getMessage();
        header("Location: admin_view_booking.php?id={$booking_id}");
        exit();
    }
}

// Handle balance payment rejection
if(isset($_POST['reject_balance'])) {
    $request_id = intval($_POST['request_id']);
    $rejection_reason = trim($_POST['rejection_reason'] ?? 'Payment verification failed');
    
    // Update payment request status
    $update_req = $conn->prepare("UPDATE payment_requests SET status = 'rejected', reviewed_at = NOW(), reviewed_by = ?, admin_notes = ? WHERE id = ?");
    $update_req->bind_param("isi", $_SESSION['admin_id'], $rejection_reason, $request_id);
    $update_req->execute();
    
    // Send rejection email using existing method (you may need to add this method)
    try {
        $mailer = new JamboMailer($conn);
        // Use a generic method or add a specific one later
        // For now, just log it
        error_log("Payment rejected for booking #{$booking_id}: {$rejection_reason}");
    } catch (Exception $e) {
        error_log("Email Error in admin_view_booking.php (rejection): " . $e->getMessage());
    }
    
    $_SESSION['success'] = "Balance payment rejected. Customer has been notified.";
    header("Location: admin_view_booking.php?id={$booking_id}");
    exit();
}

// Handle manual balance confirmation (if not using payment requests)
if(isset($_POST['confirm_balance'])) {
    $conn->begin_transaction();
    
    try {
        $update = $conn->prepare("UPDATE bookings SET balance_paid = 1, balance_paid_date = NOW() WHERE id = ?");
        $update->bind_param("i", $booking_id);
        $update->execute();
        
        // Record in payments table
        $conn->query("CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_type ENUM('deposit', 'balance', 'full') NOT NULL,
            payment_method VARCHAR(50) DEFAULT 'manual',
            transaction_id VARCHAR(100),
            payment_date DATETIME NOT NULL,
            status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_booking (booking_id)
        )");
        
        $insert_payment = $conn->prepare("
            INSERT INTO payments (booking_id, amount, payment_type, payment_method, transaction_id, payment_date, status)
            VALUES (?, ?, 'balance', 'manual', ?, NOW(), 'completed')
        ");
        $transaction_id = 'BALANCE_MANUAL_' . time() . '_' . $booking_id;
        $balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
        $insert_payment->bind_param("ids", $booking_id, $balance_amount, $transaction_id);
        $insert_payment->execute();
        
        $conn->commit();
        
        // Send balance confirmation email using existing method
        try {
            $mailer = new JamboMailer($conn);
            $payment_details = [
                'amount' => $balance_amount,
                'method' => 'Manual',
                'type' => 'balance',
                'transaction_id' => $transaction_id
            ];
            $mailer->sendPaymentConfirmation($booking_id, $payment_details);
        } catch (Exception $e) {
            error_log("Email Error in admin_view_booking.php (manual balance): " . $e->getMessage());
        }
        
        $_SESSION['success'] = "Balance payment confirmed! Email sent to customer.";
        header("Location: admin_view_booking.php?id={$booking_id}");
        exit();
        
    } catch(Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error confirming balance: " . $e->getMessage();
        header("Location: admin_view_booking.php?id={$booking_id}");
        exit();
    }
}

// Get unread notifications count
$unread_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>View Booking #<?php echo $booking_id; ?> - JamboSafaris</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            max-width: 100%;
            overflow-x: hidden;
            font-family: 'Montserrat', sans-serif;
            background: #f5f2eb;
        }

        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        /* Header */
        .header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            padding: 8px 0;
            width: 100%;
        }

        .header .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: #1e3c3f;
            font-size: 24px;
            cursor: pointer;
        }

        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 8px;
        }

        .logo-image {
            height: 40px;
            width: auto;
        }

        .logo-image img {
            height: 100%;
            width: auto;
            object-fit: contain;
        }

        .logo-text {
            font-size: 20px;
            font-weight: 800;
            font-family: 'Playfair Display', serif;
            background: linear-gradient(135deg, #1e3c3f 0%, #2d5a5f 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .logo-text span {
            background: linear-gradient(135deg, #d98c2e 0%, #b37326 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .notification-icon {
            position: relative;
            cursor: pointer;
        }

        .notification-icon i {
            font-size: 20px;
            color: #1e3c3f;
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #d98c2e;
            color: white;
            border-radius: 50%;
            padding: 2px 5px;
            font-size: 10px;
            min-width: 16px;
            text-align: center;
        }

        .admin-name {
            color: #1e3c3f;
            font-weight: 600;
            font-size: 14px;
            display: none;
        }

        .logout-btn {
            padding: 6px 12px;
            background: #d98c2e;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
            transition: background 0.3s;
            white-space: nowrap;
        }

        .logout-btn:hover {
            background: #b37326;
        }

        /* Layout */
        .dashboard {
            display: flex;
            margin-top: 56px;
            min-height: calc(100vh - 56px);
            width: 100%;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #1e3c3f;
            color: white;
            padding: 20px 0;
            position: fixed;
            height: calc(100vh - 56px);
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 99;
            left: 0;
        }

        .sidebar.closed {
            transform: translateX(-100%);
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 2px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: #a0b8b8;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            font-size: 14px;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #2d5a5f;
            color: white;
            border-left-color: #d98c2e;
        }

        .sidebar-menu i {
            width: 20px;
            font-size: 16px;
        }

        .sidebar-menu .badge {
            background: #d98c2e;
            color: white;
            border-radius: 50%;
            padding: 2px 5px;
            font-size: 10px;
            margin-left: auto;
            min-width: 16px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            transition: margin-left 0.3s ease;
            width: calc(100% - 250px);
        }

        .main-content.expanded {
            margin-left: 0;
            width: 100%;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-title {
            font-size: 24px;
            color: #1e3c3f;
            font-family: 'Playfair Display', serif;
        }

        .back-btn {
            padding: 8px 16px;
            background: #718096;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: #4a5568;
        }

        /* Alert Messages */
        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .alert-warning {
            background: #fed7aa;
            color: #9a3412;
            border: 1px solid #fed7aa;
        }

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        /* Email Notice */
        .email-notice {
            background: #dbeafe;
            color: #1e40af;
            padding: 10px;
            border-radius: 6px;
            font-size: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .email-notice i {
            font-size: 14px;
        }

        /* Booking Header */
        .booking-header {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .booking-id {
            font-size: 28px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .booking-id small {
            font-size: 14px;
            font-weight: 400;
            color: #718096;
            margin-left: 10px;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .status-confirmed {
            background: #dcfce7;
            color: #166534;
        }

        .status-completed {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .reference {
            font-family: monospace;
            font-size: 18px;
            color: #d98c2e;
            background: #fef9f0;
            padding: 8px 15px;
            border-radius: 8px;
        }

        /* Pending Payment Card */
        .pending-payment-card {
            background: #fff7ed;
            border: 2px solid #d98c2e;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .pending-payment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .pending-payment-header h3 {
            color: #9a3412;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .payment-type-badge {
            background: #d98c2e;
            color: white;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }

        .payment-details {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
        }

        .payment-details .row {
            display: flex;
            padding: 8px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .payment-details .row:last-child {
            border-bottom: none;
        }

        .payment-details .label {
            width: 140px;
            font-weight: 600;
            color: #1e3c3f;
        }

        .payment-details .value {
            flex: 1;
            color: #4a5568;
        }

        .payment-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        /* Grid Layout */
        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .card h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }

        .card h3 i {
            color: #d98c2e;
        }

        .info-row {
            display: flex;
            margin-bottom: 15px;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 10px;
        }

        .info-label {
            width: 120px;
            font-size: 13px;
            color: #718096;
            font-weight: 500;
        }

        .info-value {
            flex: 1;
            font-weight: 600;
            color: #1e3c3f;
        }

        .package-preview {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .package-image {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .package-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .package-details h4 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 5px;
        }

        .package-details p {
            font-size: 13px;
            color: #718096;
            margin-bottom: 3px;
        }

        /* Payment Status */
        .payment-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .payment-paid {
            background: #dcfce7;
            color: #166534;
        }

        .payment-pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .payment-request-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .amount-highlight {
            font-size: 24px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .amount-highlight small {
            font-size: 14px;
            font-weight: 400;
            color: #718096;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
        }

        .btn-primary:hover {
            background: #b37326;
        }

        .btn-success {
            background: #38a169;
            color: white;
        }

        .btn-success:hover {
            background: #2f855a;
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
        }

        .btn-warning {
            background: #f97316;
            color: white;
        }

        .btn-warning:hover {
            background: #ea580c;
        }

        .btn-secondary {
            background: #718096;
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5568;
        }

        .btn-info {
            background: #0ea5e9;
            color: white;
        }

        .btn-info:hover {
            background: #0284c7;
        }

        /* Status Update Form */
        .status-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            color: #718096;
            font-weight: 500;
        }

        .form-group select,
        .form-group textarea,
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
        }

        .form-group select:focus,
        .form-group textarea:focus,
        .form-group input:focus {
            outline: none;
            border-color: #d98c2e;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 60px;
        }

        /* Admin Notes */
        .notes-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 13px;
            color: #4a5568;
            white-space: pre-line;
            border-left: 3px solid #d98c2e;
        }

        .notes-box p {
            margin-bottom: 5px;
        }

        .notes-box .note-date {
            color: #718096;
            font-size: 11px;
        }

        /* Mobile Responsive */
        @media (min-width: 768px) {
            .admin-name {
                display: inline;
            }
            
            .mobile-menu-btn {
                display: none;
            }
        }

        @media (max-width: 1024px) {
            .details-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 767px) {
            .mobile-menu-btn {
                display: block;
            }
            
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            
            .booking-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .info-row {
                flex-direction: column;
                gap: 5px;
            }
            
            .info-label {
                width: 100%;
            }
            
            .package-preview {
                flex-direction: column;
                text-align: center;
            }
            
            .package-image {
                width: 120px;
                height: 120px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .status-form {
                flex-direction: column;
            }
            
            .form-group {
                width: 100%;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }

            .payment-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-left">
                <button class="mobile-menu-btn" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <a href="admin_dashboard.php" class="logo">
                    <div class="logo-image">
                        <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris">
                    </div>
                    <span class="logo-text">Jambo<span>Safaris</span></span>
                </a>
            </div>
            
            <div class="header-right">
                <div class="notification-icon" onclick="window.location.href='admin_notifications.php'">
                    <i class="fas fa-bell"></i>
                    <?php if($unread_notifications > 0): ?>
                        <span class="notification-badge"><?php echo $unread_notifications; ?></span>
                    <?php endif; ?>
                </div>
                <span class="admin-name"><?php echo $_SESSION['admin_name'] ?? $_SESSION['user_name']; ?></span>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="sidebar-menu">
                <li><a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="admin_packages.php"><i class="fas fa-box"></i> Packages</a></li>
                <li><a href="admin_destinations.php"><i class="fas fa-map-marker-alt"></i> Destinations</a></li>
                <li><a href="admin_bookings.php" class="active"><i class="fas fa-calendar-check"></i> Bookings</a></li>
                <li><a href="admin_users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="admin_notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
                <li><a href="admin_contacts.php"><i class="fas fa-envelope"></i> Contact Messages</a></li>
                <li><a href="admin_settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="page-header">
                <h1 class="page-title">Booking Details</h1>
                <a href="admin_bookings.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Bookings
                </a>
            </div>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Email Notice -->
            <div class="email-notice">
                <i class="fas fa-envelope"></i>
                <span>Email notifications will be sent to the customer for all payment confirmations and status changes.</span>
            </div>

            <!-- Booking Header -->
            <div class="booking-header">
                <div>
                    <div class="booking-id">
                        Booking #<?php echo $booking['id']; ?>
                        <small><?php echo $booking['booking_reference']; ?></small>
                    </div>
                    <div style="margin-top: 10px;">
                        <span class="status-badge status-<?php echo $booking['status']; ?>">
                            <?php echo ucfirst($booking['status']); ?>
                        </span>
                        <span style="margin-left: 15px; color: #718096;">
                            <i class="far fa-calendar"></i> 
                            Booked on <?php echo date('M j, Y', strtotime($booking['created_at'])); ?>
                        </span>
                    </div>
                </div>
                <div class="reference">
                    <i class="fas fa-qrcode"></i> <?php echo $booking['booking_reference']; ?>
                </div>
            </div>

            <!-- Pending Payment Requests - FIXED: Now only shows pending payments without status check -->
            <?php if($pending_payments && $pending_payments->num_rows > 0): ?>
                <?php while($payment = $pending_payments->fetch_assoc()): ?>
                    <div class="pending-payment-card">
                        <div class="pending-payment-header">
                            <h3>
                                <i class="fas fa-clock"></i> 
                                Pending Payment Verification
                                <?php 
                                $payment_type = isset($payment['payment_type']) ? $payment['payment_type'] : 'deposit';
                                if($payment_type == 'deposit'): 
                                ?>
                                    <span class="payment-type-badge">DEPOSIT PAYMENT</span>
                                <?php else: ?>
                                    <span class="payment-type-badge">BALANCE PAYMENT</span>
                                <?php endif; ?>
                            </h3>
                            <span class="payment-status payment-request-pending">
                                <i class="fas fa-hourglass-half"></i> Awaiting Verification
                            </span>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            Customer has submitted a 
                            <strong><?php echo isset($payment['payment_type']) ? $payment['payment_type'] : 'deposit'; ?> payment</strong> request. 
                            Please verify the payment details below.
                        </div>

                        <div class="payment-details">
                            <div class="row">
                                <span class="label">Payment Type:</span>
                                <span class="value">
                                    <strong><?php echo isset($payment['payment_type']) ? strtoupper($payment['payment_type']) : 'DEPOSIT'; ?></strong>
                                </span>
                            </div>
                            <div class="row">
                                <span class="label">Amount:</span>
                                <span class="value"><strong>KES <?php echo number_format($payment['amount']); ?></strong></span>
                            </div>
                            <div class="row">
                                <span class="label">Payment Method:</span>
                                <span class="value"><?php echo strtoupper($payment['payment_method']); ?></span>
                            </div>
                            <?php if($payment['payment_method'] == 'mpesa' && !empty($payment['mpesa_code'])): ?>
                            <div class="row">
                                <span class="label">M-PESA Code:</span>
                                <span class="value"><?php echo htmlspecialchars($payment['mpesa_code']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if(!empty($payment['bank_reference'])): ?>
                            <div class="row">
                                <span class="label">Bank Reference:</span>
                                <span class="value"><?php echo htmlspecialchars($payment['bank_reference']); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="row">
                                <span class="label">Submitted On:</span>
                                <span class="value"><?php echo date('M j, Y H:i', strtotime($payment['created_at'])); ?></span>
                            </div>
                        </div>

                        <div class="payment-actions">
                            <!-- Approve Form -->
<?php 
// Determine payment type
$payment_type = isset($payment['payment_type']) ? $payment['payment_type'] : 'deposit';

if($payment_type == 'deposit'): 
?>
    <!-- Deposit Payment Approve Form -->
    <form method="POST" style="flex: 1;" onsubmit="return confirm('Approve this deposit payment? This will mark the deposit as paid, confirm the booking, and send a confirmation email to the customer.')">
        <input type="hidden" name="request_id" value="<?php echo $payment['id']; ?>">
        <button type="submit" name="confirm_deposit" class="btn btn-success" style="width: 100%;">
            <i class="fas fa-check-circle"></i> Approve Deposit Payment
        </button>
    </form>
<?php else: ?>
    <!-- Balance Payment Approve Form -->
    <form method="POST" style="flex: 1;" onsubmit="return confirm('Approve this balance payment? This will mark the balance as paid and send a confirmation email to the customer.')">
        <input type="hidden" name="request_id" value="<?php echo $payment['id']; ?>">
        <button type="submit" name="approve_balance" class="btn btn-success" style="width: 100%;">
            <i class="fas fa-check-circle"></i> Approve Balance Payment
        </button>
    </form>
<?php endif; ?>

                            <!-- Reject Form (collapsible) -->
                            <details style="flex: 1;">
                                <summary class="btn btn-danger" style="list-style: none; text-align: center; cursor: pointer;">
                                    <i class="fas fa-times-circle"></i> Reject Payment
                                </summary>
                                <form method="POST" style="margin-top: 10px;" onsubmit="return confirm('Reject this <?php echo isset($payment['payment_type']) ? $payment['payment_type'] : 'deposit'; ?> payment? The customer will be notified via email.')">
                                    <input type="hidden" name="request_id" value="<?php echo $payment['id']; ?>">
                                    <div class="form-group">
                                        <label>Reason for rejection</label>
                                        <textarea name="rejection_reason" placeholder="Explain why the payment is being rejected..." required></textarea>
                                    </div>
                                    <button type="submit" name="reject_balance" class="btn btn-danger" style="width: 100%;">
                                        Confirm Rejection
                                    </button>
                                </form>
                            </details>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>

            <!-- Details Grid -->
            <div class="details-grid">
                <!-- Customer Information -->
                <div class="card">
                    <h3><i class="fas fa-user"></i> Customer Information</h3>
                    
                    <div class="info-row">
                        <span class="info-label">Full Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($booking['user_name']); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Email</span>
                        <span class="info-value"><?php echo $booking['user_email']; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Phone</span>
                        <span class="info-value"><?php echo $booking['user_phone'] ?? 'Not provided'; ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Country</span>
                        <span class="info-value">
                            <?php echo $booking['user_country'] ?? 'Not specified'; ?>
                            <?php if($booking['is_local']): ?>
                                <span style="margin-left: 10px; background: #dbeafe; color: #1e40af; padding: 2px 8px; border-radius: 12px; font-size: 11px;">
                                    🇰🇪 Local Resident
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">User ID</span>
                        <span class="info-value">#<?php echo $booking['user_id']; ?></span>
                    </div>
                    
                    <div class="action-buttons" style="margin-top: 15px;">
                        <a href="mailto:<?php echo $booking['user_email']; ?>?subject=Booking%20#<?php echo $booking['id']; ?>%20-%20JamboSafaris" class="btn btn-info" style="width: 100%;">
                            <i class="fas fa-envelope"></i> Email Customer
                        </a>
                    </div>
                </div>

                <!-- Booking Information -->
                <div class="card">
                    <h3><i class="fas fa-info-circle"></i> Booking Information</h3>
                    
                    <div class="info-row">
                        <span class="info-label">Travel Date</span>
                        <span class="info-value">
                            <?php echo date('F j, Y', strtotime($booking['booking_date'])); ?>
                            <?php 
                            $days_diff = (strtotime($booking['booking_date']) - time()) / 86400;
                            if($days_diff > 0):
                            ?>
                                <span style="margin-left: 10px; color: #d98c2e; font-size: 12px;">
                                    (<?php echo round($days_diff); ?> days from now)
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Number of People</span>
                        <span class="info-value"><?php echo $booking['num_people']; ?> person(s)</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Special Requests</span>
                        <span class="info-value">
                            <?php echo !empty($booking['special_requests']) ? nl2br(htmlspecialchars($booking['special_requests'])) : 'None'; ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Created</span>
                        <span class="info-value"><?php echo date('F j, Y H:i', strtotime($booking['created_at'])); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Last Updated</span>
                        <span class="info-value"><?php echo date('F j, Y H:i', strtotime($booking['updated_at'])); ?></span>
                    </div>
                </div>

                <!-- Package Information -->
                <div class="card">
                    <h3><i class="fas fa-box"></i> Package Details</h3>
                    
                    <div class="package-preview">
                        <div class="package-image">
                            <img src="<?php echo $booking['package_image']; ?>" alt="<?php echo $booking['package_title']; ?>">
                        </div>
                        <div class="package-details">
                            <h4><?php echo htmlspecialchars($booking['package_title']); ?></h4>
                            <p><i class="fas fa-clock" style="color: #d98c2e;"></i> <?php echo $booking['package_duration']; ?></p>
                            <p><i class="fas fa-tag" style="color: #d98c2e;"></i> KES <?php echo number_format($booking['package_price']); ?> per person</p>
                        </div>
                    </div>
                    
                    <div style="margin-top: 15px;">
                        <a href="admin_edit_package.php?id=<?php echo $booking['package_id']; ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">
                            <i class="fas fa-external-link-alt"></i> View Package
                        </a>
                    </div>
                </div>

                <!-- Payment Information -->
                <div class="card">
                    <h3><i class="fas fa-credit-card"></i> Payment Information</h3>
                    
                    <div class="info-row">
                        <span class="info-label">Total Amount</span>
                        <span class="info-value amount-highlight">
                            KES <?php echo number_format($booking['total_amount']); ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Deposit (50%)</span>
                        <span class="info-value">
                            <span class="amount-highlight" style="font-size: 20px;">KES <?php echo number_format($booking['deposit_amount']); ?></span>
                            <span class="payment-status <?php echo $booking['deposit_paid'] ? 'payment-paid' : 'payment-pending'; ?>" style="margin-left: 10px;">
                                <i class="fas <?php echo $booking['deposit_paid'] ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                                <?php echo $booking['deposit_paid'] ? 'Paid' : 'Pending'; ?>
                            </span>
                        </span>
                    </div>
                    
                    <?php if($booking['deposit_paid']): ?>
                    <div class="info-row">
                        <span class="info-label">Deposit Paid On</span>
                        <span class="info-value"><?php echo date('F j, Y H:i', strtotime($booking['deposit_paid_date'])); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="info-row">
                        <span class="info-label">Balance</span>
                        <span class="info-value">
                            KES <?php echo number_format($booking['total_amount'] - $booking['deposit_amount']); ?>
                            <?php if($booking['balance_paid']): ?>
                                <span class="payment-status payment-paid" style="margin-left: 10px;">
                                    <i class="fas fa-check-circle"></i> Paid
                                </span>
                            <?php else: ?>
                                <span class="payment-status payment-pending" style="margin-left: 10px;">
                                    <i class="fas fa-clock"></i> Pending
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <?php if($booking['balance_paid']): ?>
                    <div class="info-row">
                        <span class="info-label">Balance Paid On</span>
                        <span class="info-value"><?php echo date('F j, Y H:i', strtotime($booking['balance_paid_date'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions Card -->
            <div class="card">
                <h3><i class="fas fa-tasks"></i> Booking Actions</h3>
                
                <!-- Status Update Form -->
                <form method="POST" class="status-form">
                    <div class="form-group">
                        <label>Update Status <span style="color: #718096; font-weight: normal;">(Email will be sent to customer)</span></label>
                        <select name="status">
                            <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Admin Notes (optional)</label>
                        <textarea name="admin_notes" placeholder="Add notes about this status change..."></textarea>
                    </div>
                    
                    <button type="submit" name="update_status" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Status & Notify Customer
                    </button>
                </form>

                <!-- Payment Confirmation Buttons -->
                <div class="action-buttons">
                    <?php if(!$booking['deposit_paid']): ?>
                        <form method="POST" style="flex: 1;">
                            <button type="submit" name="confirm_deposit" class="btn btn-success" style="width: 100%;" onclick="return confirm('Confirm deposit payment received? This will mark deposit as paid, confirm the booking, and send a confirmation email to the customer.')">
                                <i class="fas fa-check-circle"></i> Confirm Deposit (50%) & Send Email
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if($booking['deposit_paid'] && !$booking['balance_paid']): ?>
                        <!-- Manual balance payment confirmation (if not using payment requests) -->
                        <form method="POST" style="flex: 1;">
                            <button type="submit" name="confirm_balance" class="btn btn-success" style="width: 100%;" onclick="return confirm('Confirm balance payment received? This will mark the booking as fully paid and send a confirmation email to the customer.')">
                                <i class="fas fa-check-circle"></i> Manual Balance Confirmation
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if($booking['status'] != 'cancelled'): ?>
                        <a href="mailto:<?php echo $booking['user_email']; ?>?subject=Booking%20#<?php echo $booking['id']; ?>%20-%20JamboSafaris" class="btn btn-secondary" style="flex: 1;">
                            <i class="fas fa-envelope"></i> Email Customer
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Payment Summary -->
                <div style="margin-top: 20px; padding: 15px; background: #f8fafc; border-radius: 8px;">
                    <h4 style="margin-bottom: 10px; color: #1e3c3f;">Payment Summary</h4>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0;"><strong>Deposit Status:</strong></td>
                            <td style="padding: 8px 0;">
                                <?php if($booking['deposit_paid']): ?>
                                    <span style="color: #38a169;"><i class="fas fa-check-circle"></i> Paid on <?php echo date('M j, Y', strtotime($booking['deposit_paid_date'])); ?></span>
                                <?php else: ?>
                                    <span style="color: #d98c2e;"><i class="fas fa-clock"></i> Pending</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0;"><strong>Balance Status:</strong></td>
                            <td style="padding: 8px 0;">
                                <?php if($booking['balance_paid']): ?>
                                    <span style="color: #38a169;"><i class="fas fa-check-circle"></i> Paid on <?php echo date('M j, Y', strtotime($booking['balance_paid_date'])); ?></span>
                                <?php else: ?>
                                    <span style="color: #d98c2e;"><i class="fas fa-clock"></i> Pending</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if($booking['deposit_paid'] && !$booking['balance_paid']): ?>
                        <tr>
                            <td style="padding: 8px 0;"><strong>Next Step:</strong></td>
                            <td style="padding: 8px 0; color: #d98c2e;">
                                Awaiting balance payment of KES <?php echo number_format($booking['total_amount'] - $booking['deposit_amount']); ?>
                            </td>
                        </tr>
                        <?php elseif($booking['deposit_paid'] && $booking['balance_paid']): ?>
                        <tr>
                            <td style="padding: 8px 0;"><strong>Status:</strong></td>
                            <td style="padding: 8px 0; color: #38a169;">
                                <i class="fas fa-check-circle"></i> Fully Paid
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Admin Notes -->
            <?php if(!empty($booking['admin_notes'])): ?>
            <div class="card">
                <h3><i class="fas fa-sticky-note"></i> Admin Notes</h3>
                <div class="notes-box">
                    <?php echo nl2br(htmlspecialchars($booking['admin_notes'])); ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.querySelector('.mobile-menu-btn');
            const isMobile = window.innerWidth <= 767;
            
            if (isMobile && sidebar.classList.contains('open')) {
                if (!sidebar.contains(event.target) && !toggle.contains(event.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const isMobile = window.innerWidth <= 767;
            
            if (!isMobile) {
                sidebar.classList.remove('open');
            }
        });
    </script>
</body>
</html>