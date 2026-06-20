<?php
// booking-confirmation.php - JamboSafaris Booking Confirmation
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get booking ID from URL
$booking_id = intval($_GET['id'] ?? 0);

if(!$booking_id) {
    header("Location: packages.php");
    exit();
}

// Create payment_requests table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS payment_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('mpesa', 'card', 'bank') DEFAULT 'mpesa',
    mpesa_code VARCHAR(100),
    card_last4 VARCHAR(4),
    bank_reference VARCHAR(100),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    reviewed_by INT,
    INDEX idx_booking (booking_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Handle payment request submission
$payment_request_success = false;
$payment_request_error = '';

if(isset($_POST['submit_payment'])) {
    $payment_method = $_POST['payment_method'] ?? 'mpesa';
    $mpesa_code = trim($_POST['mpesa_code'] ?? '');
    $bank_reference = trim($_POST['bank_reference'] ?? '');
    
    // Validate based on payment method
    if($payment_method == 'mpesa' && empty($mpesa_code)) {
        $payment_request_error = "Please enter your M-PESA confirmation code.";
    } else {
        // Get booking details
        $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();
        
        if($booking && !$booking['deposit_paid']) {
            // Insert payment request
            $insert = $conn->prepare("INSERT INTO payment_requests 
                (booking_id, user_id, amount, payment_method, mpesa_code, bank_reference, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            $insert->bind_param("iidsss", 
                $booking_id, 
                $_SESSION['user_id'], 
                $booking['deposit_amount'], 
                $payment_method, 
                $mpesa_code, 
                $bank_reference
            );
            
            if($insert->execute()) {
                // Add notification for admin
                $notif = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
                $type = 'payment_verification';
                $message = "Deposit payment verification needed for Booking #{$booking_id} - KES " . number_format($booking['deposit_amount']);
                $link = "admin_view_booking.php?id={$booking_id}";
                $notif->bind_param("sss", $type, $message, $link);
                $notif->execute();
                
                $payment_request_success = true;
            } else {
                $payment_request_error = "Failed to submit payment request. Please try again.";
            }
        } else {
            $payment_request_error = "Invalid booking or payment already processed.";
        }
    }
}

// Fetch booking details
$stmt = $conn->prepare("
    SELECT b.*, p.title as package_title, p.duration, p.featured_image, p.price,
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
    // If booking doesn't exist or doesn't belong to user, redirect to packages
    $_SESSION['error'] = "Booking not found.";
    header("Location: packages.php");
    exit();
}

// Check if there's already a pending payment request
$check_request = $conn->prepare("SELECT * FROM payment_requests WHERE booking_id = ? AND status = 'pending'");
$check_request->bind_param("i", $booking_id);
$check_request->execute();
$existing_request = $check_request->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Booking Confirmation - JamboSafaris</title>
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
            color: #2d2d2d;
            line-height: 1.6;
        }

        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        h1, h2, h3 {
            font-family: 'Playfair Display', serif;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
            margin-bottom: 30px;
        }

        .header .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 12px;
        }

        .logo-image {
            height: 50px;
            width: auto;
        }

        .logo-image img {
            height: 100%;
            width: auto;
            object-fit: contain;
        }

        .logo-text {
            font-size: 24px;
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

        .btn {
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
        }

        .btn-primary:hover {
            background: #b37326;
            transform: translateY(-2px);
        }

        .btn-outline {
            border: 2px solid #d98c2e;
            color: #d98c2e;
            background: transparent;
        }

        .btn-outline:hover {
            background: #d98c2e;
            color: white;
        }

        .btn-large {
            padding: 15px 30px;
            font-size: 16px;
        }

        .btn-success {
            background: #38a169;
            color: white;
        }

        .btn-success:hover {
            background: #2f855a;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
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

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .alert-warning {
            background: #fed7aa;
            color: #9a3412;
            border: 1px solid #fed7aa;
        }

        /* Success Banner */
        .success-banner {
            background: #dcfce7;
            border: 2px solid #86efac;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
        }

        .success-banner i {
            font-size: 60px;
            color: #16a34a;
            margin-bottom: 20px;
        }

        .success-banner h1 {
            color: #166534;
            margin-bottom: 10px;
            font-size: 32px;
        }

        .success-banner p {
            color: #166534;
            font-size: 16px;
        }

        .booking-reference {
            background: white;
            padding: 15px 25px;
            border-radius: 50px;
            display: inline-block;
            margin-top: 20px;
            font-weight: 700;
            color: #1e3c3f;
            border: 2px dashed #86efac;
            font-size: 18px;
        }

        /* Pending Banner */
        .pending-banner {
            background: #fed7aa;
            border: 2px solid #f97316;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
        }

        .pending-banner i {
            font-size: 60px;
            color: #f97316;
            margin-bottom: 20px;
        }

        .pending-banner h1 {
            color: #9a3412;
            margin-bottom: 10px;
            font-size: 32px;
        }

        .pending-banner p {
            color: #9a3412;
            font-size: 16px;
        }

        /* Booking Details Card */
        .details-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .details-card h2 {
            color: #1e3c3f;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .detail-item .label {
            font-size: 13px;
            color: #718096;
            font-weight: 500;
        }

        .detail-item .value {
            font-size: 16px;
            font-weight: 600;
            color: #1e3c3f;
        }

        .package-summary {
            display: flex;
            gap: 20px;
            padding: 20px;
            background: #f8fafc;
            border-radius: 10px;
            align-items: center;
        }

        .package-image {
            width: 100px;
            height: 100px;
            border-radius: 10px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .package-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .package-info h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 8px;
        }

        .package-meta {
            display: flex;
            gap: 15px;
            color: #718096;
            font-size: 13px;
        }

        /* Payment Section */
        .payment-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .amount-breakdown {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .amount-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .amount-row:last-child {
            border-bottom: none;
        }

        .amount-row.total {
            font-weight: 700;
            color: #1e3c3f;
            font-size: 18px;
        }

        .amount-row.deposit {
            color: #d98c2e;
            font-weight: 700;
        }

        .payment-methods {
            display: flex;
            gap: 15px;
            margin: 25px 0;
            flex-wrap: wrap;
        }

        .payment-method {
            flex: 1;
            min-width: 150px;
            padding: 20px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .payment-method:hover {
            border-color: #d98c2e;
        }

        .payment-method.selected {
            border-color: #d98c2e;
            background: #fef9f0;
        }

        .payment-method i {
            font-size: 32px;
            color: #d98c2e;
            margin-bottom: 10px;
        }

        .payment-method h4 {
            margin-bottom: 5px;
        }

        .payment-method p {
            font-size: 12px;
            color: #718096;
        }

        .payment-instructions {
            background: #f0f9ff;
            border-left: 4px solid #0ea5e9;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .payment-instructions .phone {
            font-family: monospace;
            font-size: 20px;
            font-weight: 700;
            color: #1e3c3f;
            margin: 10px 0;
        }

        .form-group {
            margin: 20px 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1e3c3f;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #d98c2e;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .warning {
            background: #ffedd5;
            border-left: 4px solid #f97316;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 14px;
        }

        .info-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .info-box h4 {
            color: #1e3c3f;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box ul {
            margin-left: 30px;
            color: #4a5568;
        }

        .info-box li {
            margin-bottom: 5px;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .details-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .package-summary {
                flex-direction: column;
                text-align: center;
            }

            .package-image {
                width: 150px;
                height: 150px;
                margin: 0 auto;
            }

            .payment-methods {
                flex-direction: column;
            }

            .action-buttons {
                flex-direction: column;
            }

            .success-banner h1 {
                font-size: 24px;
            }

            .pending-banner h1 {
                font-size: 24px;
            }

            .booking-reference {
                font-size: 14px;
                padding: 10px 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <a href="index.php" class="logo">
                <div class="logo-image">
                    <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris">
                </div>
                <span class="logo-text">Jambo<span>Safaris</span></span>
            </a>
            <a href="dashboard.php" class="btn btn-outline">
                <i class="fas fa-user"></i> My Dashboard
            </a>
        </div>
    </header>

    <div class="container">
        <?php if($payment_request_success): ?>
            <!-- Payment Request Submitted Success -->
            <div class="pending-banner">
                <i class="fas fa-clock"></i>
                <h1>Payment Request Submitted!</h1>
                <p>Your deposit payment request has been sent to our team for verification.</p>
                <div class="booking-reference">
                    <strong>Reference:</strong> <?php echo $booking['booking_reference']; ?>
                </div>
            </div>

            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                <strong>What happens next?</strong> Our team will verify your payment within 24 hours. You'll receive a notification once confirmed, and your booking will be confirmed.
            </div>

            <div class="details-card">
                <h2><i class="fas fa-hourglass-half" style="color: #d98c2e;"></i> Payment Pending Verification</h2>
                <div class="info-box">
                    <h4><i class="fas fa-check-circle" style="color: #d98c2e;"></i> Next Steps:</h4>
                    <ul>
                        <li>Our admin will verify your payment details</li>
                        <li>You'll receive a notification when verified</li>
                        <li>Booking will be confirmed automatically</li>
                        <li>Check your dashboard for status updates</li>
                    </ul>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="dashboard.php" class="btn btn-primary btn-large">
                        <i class="fas fa-user"></i> Go to Dashboard
                    </a>
                </div>
            </div>

        <?php elseif($existing_request): ?>
            <!-- Existing Pending Request -->
            <div class="pending-banner">
                <i class="fas fa-clock"></i>
                <h1>Payment Already Submitted</h1>
                <p>You have already submitted a payment request for this booking.</p>
            </div>

            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Please wait:</strong> Your payment request is being reviewed by our team. This usually takes 24 hours.
            </div>

            <div class="details-card">
                <div style="text-align: center;">
                    <a href="dashboard.php" class="btn btn-primary btn-large">
                        <i class="fas fa-user"></i> Check Status in Dashboard
                    </a>
                </div>
            </div>

        <?php else: ?>
            <!-- Success Banner -->
            <div class="success-banner">
                <i class="fas fa-check-circle"></i>
                <h1>Booking Request Received!</h1>
                <p>Your safari booking has been created. Please complete the deposit payment to confirm your spot.</p>
                <div class="booking-reference">
                    <strong>Booking Reference:</strong> <?php echo $booking['booking_reference']; ?>
                </div>
            </div>

            <!-- Booking Details -->
            <div class="details-card">
                <h2><i class="fas fa-info-circle" style="color: #d98c2e; margin-right: 10px;"></i> Booking Details</h2>
                
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="label">Booking ID</span>
                        <span class="value">#<?php echo $booking['id']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Travel Date</span>
                        <span class="value"><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Number of People</span>
                        <span class="value"><?php echo $booking['num_people']; ?> person(s)</span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Status</span>
                        <span class="value" style="color: #d98c2e; font-weight: 700;"><?php echo ucfirst($booking['status']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Booking Date</span>
                        <span class="value"><?php echo date('F j, Y', strtotime($booking['created_at'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Duration</span>
                        <span class="value"><?php echo $booking['duration']; ?></span>
                    </div>
                </div>

                <div class="package-summary">
                    <div class="package-image">
                        <img src="<?php echo $booking['featured_image']; ?>" alt="<?php echo $booking['package_title']; ?>">
                    </div>
                    <div class="package-info">
                        <h3><?php echo htmlspecialchars($booking['package_title']); ?></h3>
                        <div class="package-meta">
                            <span><i class="fas fa-clock" style="color: #d98c2e;"></i> <?php echo $booking['duration']; ?></span>
                            <span><i class="fas fa-tag" style="color: #d98c2e;"></i> KES <?php echo number_format($booking['price']); ?>/person</span>
                        </div>
                        <?php if(!empty($booking['special_requests'])): ?>
                        <div style="margin-top: 15px; padding: 10px; background: #f8fafc; border-radius: 5px;">
                            <strong>Special Requests:</strong>
                            <p style="font-size: 13px; margin-top: 5px;"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Payment Section -->
            <div class="payment-section">
                <h2 style="margin-bottom: 20px;"><i class="fas fa-credit-card" style="color: #d98c2e; margin-right: 10px;"></i> Complete Your Payment</h2>
                
                <div class="amount-breakdown">
                    <div class="amount-row">
                        <span>Package Price (<?php echo $booking['num_people']; ?> person(s))</span>
                        <span>KES <?php echo number_format($booking['total_amount']); ?></span>
                    </div>
                    <div class="amount-row deposit">
                        <span>Deposit Required (50%)</span>
                        <span>KES <?php echo number_format($booking['deposit_amount']); ?></span>
                    </div>
                    <div class="amount-row total">
                        <span>Balance Due Later</span>
                        <span>KES <?php echo number_format($booking['total_amount'] - $booking['deposit_amount']); ?></span>
                    </div>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Note:</strong> After submitting your payment details, our team will verify your payment within 24 hours. Your booking will be confirmed once verified.
                </div>

                <form method="POST" id="paymentForm">
                    <h3 style="margin-bottom: 15px;">Select Payment Method</h3>

                    <div class="payment-methods">
                        <div class="payment-method selected" onclick="selectPayment('mpesa')" id="method-mpesa">
                            <i class="fas fa-mobile-alt"></i>
                            <h4>M-PESA</h4>
                            <p>Pay via mobile money</p>
                        </div>
                        <div class="payment-method" onclick="selectPayment('bank')" id="method-bank">
                            <i class="fas fa-university"></i>
                            <h4>Bank Transfer</h4>
                            <p>Direct bank deposit</p>
                        </div>
                    </div>

                    <!-- M-PESA Instructions -->
                    <div id="mpesa-instructions" class="payment-instructions">
                        <i class="fas fa-info-circle"></i>
                        <strong>M-PESA Payment Instructions:</strong>
                        <div class="phone">PayBill: 123456</div>
                        <div class="phone">Account: <?php echo $booking['booking_reference']; ?></div>
                        <p style="margin-top: 15px;">Amount: <strong>KES <?php echo number_format($booking['deposit_amount']); ?></strong></p>
                        
                        <div class="form-group">
                            <label>M-PESA Confirmation Code *</label>
                            <input type="text" name="mpesa_code" id="mpesa_code" placeholder="e.g., OK123456789">
                        </div>
                    </div>

                    <!-- Bank Instructions (hidden by default) -->
                    <div id="bank-instructions" class="payment-instructions" style="display: none;">
                        <i class="fas fa-info-circle"></i>
                        <strong>Bank Transfer Details:</strong>
                        <p style="margin: 15px 0;">
                            Bank: Equity Bank<br>
                            Account Name: JamboSafaris Ltd<br>
                            Account Number: 1234567890<br>
                            Branch: Diani<br>
                            Reference: <?php echo $booking['booking_reference']; ?>
                        </p>
                        <p style="font-size: 13px;">Please include the booking reference in your transfer.</p>
                        
                        <div class="form-group">
                            <label>Bank Transaction Reference (Optional)</label>
                            <input type="text" name="bank_reference" id="bank_reference" placeholder="Enter bank reference if available">
                        </div>
                    </div>

                    <input type="hidden" name="payment_method" id="selected-payment" value="mpesa">

                    <div class="action-buttons">
                        <button type="submit" name="submit_payment" class="btn btn-primary btn-large" style="flex: 1;">
                            <i class="fas fa-paper-plane"></i> Submit Payment for Verification
                        </button>
                        <a href="dashboard.php" class="btn btn-outline btn-large" style="flex: 0.5;">
                            Pay Later
                        </a>
                    </div>
                </form>

                <?php if($payment_request_error): ?>
                    <div class="alert alert-error" style="margin-top: 20px;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $payment_request_error; ?>
                    </div>
                <?php endif; ?>

                <p style="text-align: center; margin-top: 20px; font-size: 12px; color: #718096;">
                    <i class="fas fa-shield-alt"></i> Your payment information will be verified by our team
                </p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function selectPayment(method) {
            // Update hidden input
            document.getElementById('selected-payment').value = method;
            
            // Update selected class
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            document.getElementById('method-' + method).classList.add('selected');
            
            // Show correct instructions
            document.getElementById('mpesa-instructions').style.display = 'none';
            document.getElementById('bank-instructions').style.display = 'none';
            
            if (method === 'mpesa') {
                document.getElementById('mpesa-instructions').style.display = 'block';
                document.getElementById('mpesa_code').required = true;
                document.getElementById('bank_reference').required = false;
            } else if (method === 'bank') {
                document.getElementById('bank-instructions').style.display = 'block';
                document.getElementById('mpesa_code').required = false;
                document.getElementById('bank_reference').required = false;
            }
        }

        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const method = document.getElementById('selected-payment').value;
            const mpesaCode = document.getElementById('mpesa_code').value;
            
            if (method === 'mpesa' && !mpesaCode.trim()) {
                e.preventDefault();
                alert('Please enter your M-PESA confirmation code.');
            }
        });
    </script>
</body>
</html>