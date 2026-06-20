<?php
// pay-balance.php - JamboSafaris Balance Payment Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

// Check if booking ID is provided
if(!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$booking_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Fetch booking details
$stmt = $conn->prepare("
    SELECT b.*, p.title as package_title, p.duration, p.featured_image,
           u.full_name, u.email, u.phone
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ? AND b.user_id = ? AND b.status = 'confirmed' AND b.deposit_paid = 1 AND b.balance_paid = 0
");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if(!$booking) {
    $_SESSION['error'] = "Booking not found or balance already paid.";
    header("Location: dashboard.php");
    exit();
}

$balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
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

        .logo:hover {
            opacity: 0.9;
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

        .btn-outline {
            border: 2px solid #d98c2e;
            color: #d98c2e;
            background: transparent;
        }

        .btn-outline:hover {
            background: #d98c2e;
            color: white;
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
        }

        .btn-primary:hover {
            background: #b37326;
            transform: translateY(-2px);
        }

        .btn-large {
            padding: 15px 30px;
            font-size: 16px;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 32px;
            color: #1e3c3f;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #718096;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #718096;
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .back-link:hover {
            color: #d98c2e;
        }

        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        /* Main Grid */
        .payment-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        /* Payment Card */
        .payment-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .payment-card h2 {
            color: #1e3c3f;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }

        .payment-card h2 i {
            color: #d98c2e;
        }

        /* Important Notice */
        .important-notice {
            background: #fef3c7;
            border-left: 4px solid #d98c2e;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .important-notice h4 {
            color: #92400e;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .important-notice p {
            color: #92400e;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .important-notice ul {
            margin-left: 20px;
            color: #92400e;
            font-size: 13px;
        }

        /* Booking Summary */
        .booking-summary {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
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
            font-weight: 700;
            color: #1e3c3f;
        }

        .balance-amount {
            font-size: 28px;
            color: #d98c2e;
            font-weight: 800;
        }

        /* Package Preview */
        .package-preview {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            padding: 20px;
            background: #f8fafc;
            border-radius: 10px;
        }

        .package-image {
            width: 80px;
            height: 80px;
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
            margin-bottom: 5px;
        }

        .package-info p {
            color: #718096;
            font-size: 13px;
        }

        /* Payment Methods */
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

        /* Payment Instructions */
        .payment-instructions {
            background: #f0f9ff;
            border-left: 4px solid #0ea5e9;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .payment-instructions h4 {
            color: #0369a1;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .payment-instructions .detail {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            font-family: monospace;
            font-size: 16px;
            border: 1px dashed #0ea5e9;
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

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        /* Info Card */
        .info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            position: sticky;
            top: 100px;
        }

        .info-card h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-card h3 i {
            color: #d98c2e;
        }

        .info-list {
            list-style: none;
        }

        .info-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
            color: #4a5568;
            font-size: 14px;
        }

        .info-list li:last-child {
            border-bottom: none;
        }

        .info-list i {
            color: #d98c2e;
            width: 20px;
        }

        .status-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            text-align: center;
        }

        .status-box .status {
            display: inline-block;
            padding: 5px 15px;
            background: #fed7aa;
            color: #9a3412;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            margin-top: 10px;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .payment-grid {
                grid-template-columns: 1fr;
            }

            .payment-methods {
                flex-direction: column;
            }

            .package-preview {
                flex-direction: column;
                text-align: center;
            }

            .package-image {
                width: 120px;
                height: 120px;
                margin: 0 auto;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn-large {
                width: 100%;
                justify-content: center;
            }

            .info-card {
                position: static;
            }

            .page-header h1 {
                font-size: 28px;
            }
        }

        @media (max-width: 480px) {
            .payment-instructions .detail {
                font-size: 14px;
                word-break: break-all;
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
        <!-- Back Link -->
        <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Booking Details
        </a>

        <!-- Page Header -->
        <div class="page-header">
            <h1>Pay Balance</h1>
            <p>Submit your balance payment for verification. An admin will confirm your payment within 24 hours.</p>
        </div>

        <!-- Important Notice -->
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Note:</strong> Balance payment requires admin verification. Your booking status will update to "Fully Paid" after confirmation.
        </div>

        <!-- Main Grid -->
        <div class="payment-grid">
            <!-- Payment Form -->
            <div class="payment-card">
                <h2><i class="fas fa-credit-card"></i> Payment Details</h2>
                
                <!-- Booking Summary -->
                <div class="booking-summary">
                    <div class="summary-row">
                        <span class="summary-label">Booking Reference</span>
                        <span class="summary-value"><?php echo $booking['booking_reference']; ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Package</span>
                        <span class="summary-value"><?php echo htmlspecialchars($booking['package_title']); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Travel Date</span>
                        <span class="summary-value"><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Total Amount</span>
                        <span class="summary-value">KES <?php echo number_format($booking['total_amount']); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Deposit Paid</span>
                        <span class="summary-value">KES <?php echo number_format($booking['deposit_amount']); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label balance-amount">Balance Due</span>
                        <span class="summary-value balance-amount">KES <?php echo number_format($balance_amount); ?></span>
                    </div>
                </div>

                <!-- Package Preview -->
                <div class="package-preview">
                    <div class="package-image">
                        <img src="<?php echo $booking['featured_image']; ?>" alt="<?php echo $booking['package_title']; ?>">
                    </div>
                    <div class="package-info">
                        <h3><?php echo htmlspecialchars($booking['package_title']); ?></h3>
                        <p><i class="fas fa-clock" style="color: #d98c2e;"></i> <?php echo $booking['duration']; ?></p>
                        <p><i class="fas fa-users" style="color: #d98c2e;"></i> <?php echo $booking['num_people']; ?> person(s)</p>
                    </div>
                </div>

                <!-- Important Notice -->
                <div class="important-notice">
                    <h4><i class="fas fa-clock"></i> Payment Process</h4>
                    <p>After making your payment:</p>
                    <ul>
                        <li>Submit this form with your payment details</li>
                        <li>Admin will verify your payment within 24 hours</li>
                        <li>You'll receive a notification once confirmed</li>
                        <li>Booking status will update to "Fully Paid"</li>
                    </ul>
                </div>

                <form action="process-balance-payment.php?id=<?php echo $booking_id; ?>" method="POST" id="paymentForm">
                    <h3 style="margin: 20px 0 15px;">Select Payment Method</h3>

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
                        <h4><i class="fas fa-mobile-alt"></i> M-PESA Payment Instructions</h4>
                        <div class="detail">
                            <strong>PayBill:</strong> 123456<br>
                            <strong>Account:</strong> <?php echo $booking['booking_reference']; ?><br>
                            <strong>Amount:</strong> KES <?php echo number_format($balance_amount); ?>
                        </div>
                        
                        <div class="form-group">
                            <label>M-PESA Confirmation Code *</label>
                            <input type="text" name="mpesa_code" id="mpesa_code" placeholder="e.g., OK123456789">
                            <small>Enter the confirmation code you received from M-PESA</small>
                        </div>
                    </div>

                    <!-- Bank Instructions (hidden by default) -->
                    <div id="bank-instructions" class="payment-instructions" style="display: none;">
                        <h4><i class="fas fa-university"></i> Bank Transfer Details</h4>
                        <div class="detail">
                            <strong>Bank:</strong> Equity Bank<br>
                            <strong>Account Name:</strong> JamboSafaris Ltd<br>
                            <strong>Account Number:</strong> 1234567890<br>
                            <strong>Branch:</strong> Diani<br>
                            <strong>Reference:</strong> <?php echo $booking['booking_reference']; ?>
                        </div>
                        <p style="font-size: 13px;">Please include the booking reference in your transfer.</p>
                        
                        <div class="form-group">
                            <label>Bank Transaction Reference (Optional)</label>
                            <input type="text" name="bank_reference" id="bank_reference" placeholder="Enter bank reference if available">
                            <small>This helps us match your payment faster</small>
                        </div>
                    </div>

                    <input type="hidden" name="payment_method" id="selected-payment" value="mpesa">

                    <div class="form-actions">
                        <button type="submit" name="submit_payment" class="btn btn-primary btn-large" style="flex: 1;">
                            <i class="fas fa-paper-plane"></i> Submit Payment for Verification
                        </button>
                        <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="btn btn-outline btn-large">
                            Cancel
                        </a>
                    </div>
                </form>

                <p style="text-align: center; margin-top: 20px; font-size: 12px; color: #718096;">
                    <i class="fas fa-shield-alt"></i> Your payment information will be verified by our team
                </p>
            </div>

            <!-- Information Sidebar -->
            <div>
                <div class="info-card">
                    <h3><i class="fas fa-info-circle"></i> Payment Information</h3>
                    
                    <ul class="info-list">
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>Admin verification required</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>Verification within 24 hours</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>Notification upon confirmation</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>Booking fully paid after admin approval</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>Contact support for urgent verification</span>
                        </li>
                    </ul>

                    <div class="status-box">
                        <strong>Current Status:</strong>
                        <div class="status">
                            <i class="fas fa-clock"></i> Awaiting Balance Payment
                        </div>
                        <p style="font-size: 12px; margin-top: 10px; color: #718096;">
                            Deposit already paid ✓
                        </p>
                    </div>

                    <div style="margin-top: 20px; text-align: center;">
                        <p style="font-size: 12px; color: #718096;">
                            Need help? <a href="contact.php" style="color: #d98c2e; text-decoration: none;">Contact Support</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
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