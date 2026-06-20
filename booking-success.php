<?php
// booking-success.php - JamboSafaris Payment Success
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
require_once 'email-config.php'; // ADD THIS LINE
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$booking_id = intval($_GET['id'] ?? 0);

if(!$booking_id) {
    header("Location: dashboard.php");
    exit();
}

// Fetch booking details
$stmt = $conn->prepare("
    SELECT b.*, p.title as package_title, p.duration,
           u.full_name, u.email, u.phone
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if(!$booking) {
    header("Location: dashboard.php");
    exit();
}

// ========== SEND PAYMENT CONFIRMATION EMAIL ==========
try {
    $mailer = new JamboMailer($conn);
    
    // Send payment confirmation email
    $payment_details = [
        'amount' => $booking['deposit_amount'],
        'method' => 'M-PESA', // You might want to get this from session or database
        'transaction_code' => $_SESSION['mpesa_code'] ?? 'N/A', // If you store it
        'paid_at' => date('Y-m-d H:i:s')
    ];
    
    $email_sent = $mailer->sendPaymentConfirmation($booking_id, $payment_details);
    
    if(!$email_sent) {
        error_log("Failed to send payment confirmation email for booking ID: $booking_id");
    }
    
} catch (Exception $e) {
    error_log("Email Error in booking-success.php: " . $e->getMessage());
}
// ========== END EMAILS ==========

// Clear any session payment data
unset($_SESSION['mpesa_code']);
unset($_SESSION['payment_method']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - JamboSafaris</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #f5f2eb;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .success-card {
            background: white;
            border-radius: 20px;
            padding: 50px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success-card i {
            font-size: 80px;
            color: #16a34a;
            margin-bottom: 20px;
        }

        .success-card h1 {
            color: #1e3c3f;
            margin-bottom: 15px;
            font-size: 32px;
        }

        .success-card p {
            color: #4a5568;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .booking-info {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin: 25px 0;
            text-align: left;
        }

        .booking-info .row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .booking-info .row:last-child {
            border-bottom: none;
        }

        .booking-info .label {
            color: #718096;
            font-weight: 500;
        }

        .booking-info .value {
            font-weight: 700;
            color: #1e3c3f;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #d98c2e;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s;
            margin: 5px;
        }

        .btn:hover {
            background: #b37326;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #d98c2e;
            color: #d98c2e;
        }

        .btn-outline:hover {
            background: #d98c2e;
            color: white;
        }

        .confirmation-badge {
            background: #16a34a;
            color: white;
            padding: 5px 15px;
            border-radius: 50px;
            display: inline-block;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .email-notice {
            background: #dbeafe;
            color: #1e40af;
            padding: 10px;
            border-radius: 8px;
            font-size: 13px;
            margin: 15px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .email-notice i {
            font-size: 16px;
            color: #1e40af;
            margin: 0;
        }

        @media (max-width: 480px) {
            .success-card {
                padding: 30px 20px;
            }

            .success-card h1 {
                font-size: 24px;
            }

            .btn {
                display: block;
                margin: 10px 0;
            }
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="confirmation-badge">
            <i class="fas fa-check-circle"></i> Payment Confirmed
        </div>
        
        <i class="fas fa-check-circle"></i>
        <h1>Payment Successful!</h1>
        <p>Thank you for your payment. Your booking is now confirmed and we're excited to host you!</p>
        
        <div class="booking-info">
            <div class="row">
                <span class="label">Booking Reference:</span>
                <span class="value"><?php echo $booking['booking_reference']; ?></span>
            </div>
            <div class="row">
                <span class="label">Package:</span>
                <span class="value"><?php echo htmlspecialchars($booking['package_title']); ?></span>
            </div>
            <div class="row">
                <span class="label">Travel Date:</span>
                <span class="value"><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></span>
            </div>
            <div class="row">
                <span class="label">Amount Paid:</span>
                <span class="value">KES <?php echo number_format($booking['deposit_amount']); ?></span>
            </div>
            <div class="row">
                <span class="label">Duration:</span>
                <span class="value"><?php echo $booking['duration']; ?></span>
            </div>
        </div>
        
        <div class="email-notice">
            <i class="fas fa-envelope-open-text"></i>
            <span>A detailed confirmation has been sent to <strong><?php echo $booking['email']; ?></strong></span>
        </div>
        
        <p style="font-size: 14px; color: #718096; margin-bottom: 25px;">
            Check your email for all the details about your upcoming safari adventure!
        </p>
        
        <a href="dashboard.php" class="btn">
            <i class="fas fa-user"></i> View My Bookings
        </a>
        <a href="packages.php" class="btn btn-outline">
            <i class="fas fa-search"></i> Explore More Safaris
        </a>
        
        <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
            <p style="font-size: 12px; color: #718096;">
                <i class="fab fa-whatsapp" style="color: #25d366;"></i> 
                Questions? <a href="https://wa.me/254727037374" style="color: #d98c2e; text-decoration: none;">Chat on WhatsApp</a>
            </p>
        </div>
    </div>
</body>
</html>