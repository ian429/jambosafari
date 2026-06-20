<?php
// process-balance-payment.php - JamboSafaris Process Balance Payment
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
require_once 'email-config.php';
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if booking ID is provided
if(!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$booking_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Create payment_requests table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS payment_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('mpesa', 'bank') DEFAULT 'mpesa',
    payment_type ENUM('deposit', 'balance', 'full') DEFAULT 'balance',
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

// Fetch booking details
$stmt = $conn->prepare("
    SELECT b.*, p.title as package_title, p.duration, p.price,
           u.full_name, u.email, u.phone
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if(!$booking) {
    $_SESSION['error'] = "Booking not found.";
    header("Location: dashboard.php");
    exit();
}

// Check if deposit is paid and balance is not paid
if(!$booking['deposit_paid']) {
    $_SESSION['error'] = "Deposit must be paid first before paying balance.";
    header("Location: booking-details.php?id=" . $booking_id);
    exit();
}

if($booking['balance_paid']) {
    $_SESSION['error'] = "Balance has already been paid for this booking.";
    header("Location: booking-details.php?id=" . $booking_id);
    exit();
}

// Check if there's already a pending payment request
$check_request = $conn->prepare("SELECT * FROM payment_requests WHERE booking_id = ? AND status = 'pending' AND payment_type = 'balance'");
$check_request->bind_param("i", $booking_id);
$check_request->execute();
$existing_request = $check_request->get_result()->fetch_assoc();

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
        $balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
        
        // Insert payment request
        $insert = $conn->prepare("INSERT INTO payment_requests 
            (booking_id, user_id, amount, payment_method, payment_type, mpesa_code, bank_reference, status) 
            VALUES (?, ?, ?, ?, 'balance', ?, ?, 'pending')");
        $insert->bind_param("iidsss", 
            $booking_id, 
            $user_id, 
            $balance_amount, 
            $payment_method, 
            $mpesa_code, 
            $bank_reference
        );
        
        if($insert->execute()) {
            // Send admin notification email
            try {
                $mailer = new JamboMailer($conn);
                $mailer->sendPaymentVerificationAlert($insert->insert_id);
            } catch (Exception $e) {
                error_log("Email Error: " . $e->getMessage());
            }
            
            $payment_request_success = true;
        } else {
            $payment_request_error = "Failed to submit payment request. Please try again.";
        }
    }
}

$balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Balance - JamboSafaris</title>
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
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
            margin-bottom: 30px;
        }

        .header .container {
            max-width: 1400px;
            margin: 0 auto;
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

        .back-link {
            color: #1e3c3f;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }

        .back-link:hover {
            color: #d98c2e;
        }

        .payment-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .payment-card h1 {
            color: #1e3c3f;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .payment-card .subtitle {
            color: #718096;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .booking-summary {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .booking-summary h3 {
            color: #1e3c3f;
            margin-bottom: 15px;
            font-size: 18px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-label {
            color: #718096;
            font-weight: 500;
        }

        .summary-value {
            font-weight: 600;
            color: #1e3c3f;
        }

        .amount-due {
            background: #fef9f0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            margin-bottom: 30px;
            border: 2px dashed #d98c2e;
        }

        .amount-due .label {
            font-size: 14px;
            color: #718096;
            margin-bottom: 5px;
        }

        .amount-due .amount {
            font-size: 42px;
            font-weight: 800;
            color: #d98c2e;
        }

        .amount-due .amount small {
            font-size: 16px;
            font-weight: 400;
        }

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

        .payment-methods {
            display: flex;
            gap: 15px;
            margin: 25px 0;
        }

        .payment-method {
            flex: 1;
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
            color: #1e3c3f;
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

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #718096;
            font-size: 12px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            padding: 15px 30px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
            flex: 1;
        }

        .btn-primary:hover {
            background: #b37326;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #d98c2e;
            color: #d98c2e;
            flex: 0.5;
        }

        .btn-outline:hover {
            background: #d98c2e;
            color: white;
        }

        .btn-success {
            background: #38a169;
            color: white;
        }

        .btn-success:hover {
            background: #2f855a;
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
            margin-left: 20px;
            color: #4a5568;
        }

        .info-box li {
            margin-bottom: 5px;
        }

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

        .booking-reference {
            background: white;
            padding: 15px 25px;
            border-radius: 50px;
            display: inline-block;
            margin-top: 20px;
            font-weight: 700;
            color: #1e3c3f;
            border: 2px dashed #f97316;
            font-size: 18px;
        }

        @media (max-width: 768px) {
            .payment-methods {
                flex-direction: column;
            }

            .action-buttons {
                flex-direction: column;
            }

            .amount-due .amount {
                font-size: 32px;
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
    <header class="header">
        <div class="container">
            <a href="index.php" class="logo">
                <div class="logo-image">
                    <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris">
                </div>
                <span class="logo-text">Jambo<span>Safaris</span></span>
            </a>
            <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Booking
            </a>
        </div>
    </header>

    <div class="container">
        <?php if($payment_request_success): ?>
            <!-- Payment Request Submitted Success -->
            <div class="pending-banner">
                <i class="fas fa-clock"></i>
                <h1>Balance Payment Request Submitted!</h1>
                <p>Your balance payment request has been sent to our team for verification.</p>
                <div class="booking-reference">
                    <strong>Reference:</strong> <?php echo $booking['booking_reference']; ?>
                </div>
            </div>

            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                <strong>What happens next?</strong> Our team will verify your payment within 24 hours. You'll receive a notification once confirmed, and your booking will be marked as fully paid.
            </div>

            <div style="text-align: center; margin-top: 30px;">
                <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Back to Booking Details
                </a>
                <a href="dashboard.php" class="btn btn-outline" style="margin-left: 10px;">
                    <i class="fas fa-user"></i> Go to Dashboard
                </a>
            </div>

        <?php elseif($existing_request): ?>
            <!-- Existing Pending Request -->
            <div class="pending-banner">
                <i class="fas fa-clock"></i>
                <h1>Payment Already Submitted</h1>
                <p>You have already submitted a balance payment request for this booking.</p>
            </div>

            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Please wait:</strong> Your balance payment request is being reviewed by our team. This usually takes 24 hours.
            </div>

            <div style="text-align: center;">
                <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Back to Booking Details
                </a>
            </div>

        <?php else: ?>
            <!-- Payment Form -->
            <div class="payment-card">
                <h1>Pay Balance</h1>
                <p class="subtitle">Complete your balance payment to secure your safari.</p>

                <div class="booking-summary">
                    <h3>Booking Summary</h3>
                    <div class="summary-row">
                        <span class="summary-label">Booking Reference:</span>
                        <span class="summary-value"><?php echo $booking['booking_reference']; ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Package:</span>
                        <span class="summary-value"><?php echo htmlspecialchars($booking['package_title']); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Travel Date:</span>
                        <span class="summary-value"><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Number of People:</span>
                        <span class="summary-value"><?php echo $booking['num_people']; ?> person(s)</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Total Amount:</span>
                        <span class="summary-value">KES <?php echo number_format($booking['total_amount']); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Deposit Paid:</span>
                        <span class="summary-value" style="color: #38a169;">KES <?php echo number_format($booking['deposit_amount']); ?></span>
                    </div>
                </div>

                <div class="amount-due">
                    <div class="label">Balance Amount Due</div>
                    <div class="amount">KES <?php echo number_format($balance_amount); ?> <small>only</small></div>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Note:</strong> After submitting your balance payment details, our team will verify your payment within 24 hours. Your booking will be marked as fully paid once verified.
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
                        <p style="margin-top: 15px;">Amount: <strong>KES <?php echo number_format($balance_amount); ?></strong></p>
                        
                        <div class="form-group">
                            <label>M-PESA Confirmation Code *</label>
                            <input type="text" name="mpesa_code" id="mpesa_code" placeholder="e.g., OK123456789">
                            <small>Enter the confirmation code you received from M-PESA</small>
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
                            <small>This helps us match your payment faster</small>
                        </div>
                    </div>

                    <input type="hidden" name="payment_method" id="selected-payment" value="mpesa">

                    <?php if($payment_request_error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $payment_request_error; ?>
                        </div>
                    <?php endif; ?>

                    <div class="action-buttons">
                        <button type="submit" name="submit_payment" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Submit Balance Payment for Verification
                        </button>
                        <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="btn btn-outline">
                            Cancel
                        </a>
                    </div>
                </form>

                <div class="info-box" style="margin-top: 30px;">
                    <h4><i class="fas fa-question-circle" style="color: #d98c2e;"></i> Need Help?</h4>
                    <ul>
                        <li>Ensure you send the exact amount of KES <?php echo number_format($balance_amount); ?></li>
                        <li>Use the correct booking reference as the account number</li>
                        <li>Payments are verified within 24 hours</li>
                        <li>Contact support if you have any issues</li>
                    </ul>
                </div>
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