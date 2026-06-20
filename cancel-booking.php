<?php
// cancel-booking.php - JamboSafaris Cancel Booking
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

// Fetch booking details
$stmt = $conn->prepare("
    SELECT b.*, p.title as package_title, p.duration, p.featured_image,
           DATEDIFF(b.booking_date, CURDATE()) as days_until_trip,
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

// Check if booking can be cancelled
$cancellable = true;
$cancellation_message = '';
$refund_eligible = false;

if($booking['status'] == 'cancelled') {
    $cancellable = false;
    $cancellation_message = "This booking is already cancelled.";
} elseif($booking['status'] == 'completed') {
    $cancellable = false;
    $cancellation_message = "Completed bookings cannot be cancelled.";
} elseif($booking['deposit_paid'] && $booking['days_until_trip'] < 14) {
    $cancellable = true; // Still cancellable but no refund
    $cancellation_message = "Warning: Cancellation within 14 days of travel - no refund will be issued.";
    $refund_eligible = false;
} elseif($booking['deposit_paid'] && $booking['days_until_trip'] >= 14) {
    $refund_eligible = true;
}

// Handle cancellation submission
if(isset($_POST['confirm_cancel']) && $cancellable) {
    $reason = trim($_POST['cancellation_reason'] ?? '');
    $refund_requested = isset($_POST['request_refund']) ? 1 : 0;
    
    // Determine refund status based on policy
    $refund_status = 'none';
    if($booking['deposit_paid']) {
        if($booking['days_until_trip'] >= 14) {
            $refund_status = $refund_requested ? 'pending' : 'none';
        } else {
            $refund_status = 'none'; // No refund within 14 days
        }
    }
    
    // Update booking status
    $update = $conn->prepare("UPDATE bookings SET status = 'cancelled', admin_notes = CONCAT(IFNULL(admin_notes,''), ?) WHERE id = ?");
    $note_entry = "\n[" . date('Y-m-d H:i') . "] Cancelled by user. Reason: " . $reason . 
                  ($refund_status == 'pending' ? " - Refund requested" : " - No refund applicable");
    $update->bind_param("si", $note_entry, $booking_id);
    
    if($update->execute()) {
        // ========== SEND CANCELLATION EMAIL ==========
        try {
            $mailer = new JamboMailer($conn);
            
            // Use the existing sendCancellationConfirmation method
            $mailer->sendCancellationConfirmation($booking_id, $reason);
            
        } catch (Exception $e) {
            error_log("Email Error in cancel-booking.php: " . $e->getMessage());
        }
        // ========== END EMAILS ==========
        
        $_SESSION['success'] = "Booking cancelled successfully." . 
                              ($refund_status == 'pending' ? " Refund request has been submitted." : "");
        header("Location: booking-details.php?id={$booking_id}");
        exit();
    } else {
        $error = "Failed to cancel booking. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Cancel Booking - JamboSafaris</title>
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
            margin: 0 auto;
            padding: 20px;
        }

        /* Navigation */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
            padding: 8px 0;
        }

        .navbar .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1400px;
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

        .nav-links {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .nav-links a {
            color: #2d5a5f;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #d98c2e;
        }

        .btn {
            padding: 8px 20px;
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
            border: 2px solid #e2e8f0;
            color: #2d5a5f;
            background: transparent;
        }

        .btn-outline:hover {
            border-color: #d98c2e;
            color: #d98c2e;
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
        }

        .btn-primary:hover {
            background: #b37326;
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
        }

        .btn-danger:disabled {
            background: #fc8181;
            cursor: not-allowed;
        }

        /* Mobile menu */
        .mobile-menu-btn {
            display: none;
            flex-direction: column;
            gap: 6px;
            cursor: pointer;
        }

        .mobile-menu-btn span {
            width: 30px;
            height: 3px;
            background: #1e3c3f;
            border-radius: 3px;
            transition: all 0.3s;
        }

        .mobile-menu {
            display: none;
        }

        /* Page Header */
        .page-header {
            margin: 30px 0 20px;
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

        /* Alerts */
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

        .alert-warning {
            background: #ffedd5;
            color: #9a3412;
            border: 1px solid #fed7aa;
        }

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        /* Cancellation Card */
        .cancellation-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .cancellation-card h2 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }

        .cancellation-card h2 i {
            color: #d98c2e;
        }

        .booking-summary {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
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
            font-weight: 700;
            color: #1e3c3f;
        }

        .package-preview {
            display: flex;
            gap: 20px;
            padding: 20px;
            background: #f8fafc;
            border-radius: 10px;
            align-items: center;
            margin-bottom: 25px;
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

        /* Warning Box */
        .warning-box {
            background: #fee2e2;
            border-left: 4px solid #e53e3e;
            padding: 20px;
            border-radius: 8px;
            margin: 25px 0;
        }

        .warning-box h4 {
            color: #991b1b;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .warning-box ul {
            margin-left: 30px;
            color: #991b1b;
        }

        .warning-box li {
            margin-bottom: 5px;
        }

        /* Form */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e3c3f;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            resize: vertical;
            min-height: 100px;
        }

        .form-group textarea:focus {
            outline: none;
            border-color: #d98c2e;
            box-shadow: 0 0 0 3px rgba(217, 140, 46, 0.1);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
            padding: 15px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .checkbox-group input {
            width: auto;
        }

        .checkbox-group label {
            margin-bottom: 0;
            font-weight: 500;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .refund-info {
            background: #f0f9ff;
            border-left: 4px solid #0ea5e9;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 13px;
        }

        .refund-info i {
            color: #0ea5e9;
            margin-right: 8px;
        }

        .email-notice {
            background: #dbeafe;
            color: #1e40af;
            padding: 12px;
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
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .mobile-menu-btn {
                display: flex;
            }

            .mobile-menu {
                display: none;
                position: absolute;
                top: 70px;
                left: 0;
                right: 0;
                background: white;
                flex-direction: column;
                padding: 20px;
                box-shadow: 0 10px 20px rgba(0,0,0,0.1);
                z-index: 1000;
            }

            .mobile-menu.active {
                display: flex;
            }

            .mobile-menu a {
                padding: 15px;
                text-decoration: none;
                color: #2d5a5f;
                border-bottom: 1px solid #e2e8f0;
            }

            .mobile-menu a:last-child {
                border-bottom: none;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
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

            .container {
                padding: 15px;
            }

            .page-header h1 {
                font-size: 28px;
            }
        }

        @media (max-width: 480px) {
            .cancellation-card {
                padding: 20px;
            }

            .summary-row {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">
                <div class="logo-image">
                    <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris">
                </div>
                <span class="logo-text">Jambo<span>Safaris</span></span>
            </a>

            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="packages.php">Packages</a>
                <a href="destinations.php">Destinations</a>
                <a href="about.php">About</a>
                <a href="contact.php">Contact</a>
                <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
            </div>

            <div class="mobile-menu-btn" id="mobileMenuBtn">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="mobile-menu" id="mobileMenu">
            <a href="index.php">Home</a>
            <a href="packages.php">Packages</a>
            <a href="destinations.php">Destinations</a>
            <a href="about.php">About</a>
            <a href="contact.php">Contact</a>
            <a href="dashboard.php">Dashboard</a>
        </div>
    </nav>

    <div class="container">
        <!-- Back Link -->
        <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Booking Details
        </a>

        <!-- Page Header -->
        <div class="page-header">
            <h1>Cancel Booking</h1>
            <p>Please review the cancellation policy before proceeding</p>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if(!$cancellable): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $cancellation_message; ?>
            </div>
            <div style="text-align: center; margin-top: 20px;">
                <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Return to Booking
                </a>
            </div>
        <?php else: ?>

        <!-- Cancellation Card -->
        <div class="cancellation-card">
            <h2><i class="fas fa-exclamation-triangle" style="color: #e53e3e;"></i> Cancellation Request</h2>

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
                    <span class="summary-label">Days Until Trip</span>
                    <span class="summary-value"><?php echo $booking['days_until_trip']; ?> days</span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Total Amount</span>
                    <span class="summary-value">KES <?php echo number_format($booking['total_amount']); ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Deposit Paid</span>
                    <span class="summary-value"><?php echo $booking['deposit_paid'] ? 'KES ' . number_format($booking['deposit_amount']) : 'Not paid'; ?></span>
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
                </div>
            </div>

            <!-- Warning Box -->
            <div class="warning-box">
                <h4><i class="fas fa-exclamation-circle"></i> Important Information</h4>
                <ul>
                    <li>Cancellation is irreversible</li>
                    <?php if($booking['deposit_paid']): ?>
                        <?php if($booking['days_until_trip'] >= 14): ?>
                            <li>You are eligible for a full refund of your deposit</li>
                            <li>Refunds may take 5-7 business days to process</li>
                        <?php else: ?>
                            <li>Deposit payments are non-refundable within 14 days of travel</li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li>No payment has been made for this booking</li>
                    <?php endif; ?>
                    <li>A cancellation confirmation will be sent to your email</li>
                </ul>
            </div>

            <?php if($cancellation_message): ?>
                <div class="alert alert-warning" style="margin-bottom: 20px;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $cancellation_message; ?>
                </div>
            <?php endif; ?>

            <!-- Email Notice -->
            <div class="email-notice">
                <i class="fas fa-envelope"></i>
                <span>A cancellation confirmation will be sent to <strong><?php echo $booking['email']; ?></strong></span>
            </div>

            <!-- Cancellation Form -->
            <form method="POST">
                <div class="form-group">
                    <label>Reason for Cancellation (Optional)</label>
                    <textarea name="cancellation_reason" placeholder="Please let us know why you're cancelling..."></textarea>
                </div>

                <?php if($booking['deposit_paid'] && $booking['days_until_trip'] >= 14): ?>
                <div class="checkbox-group">
                    <input type="checkbox" name="request_refund" id="request_refund">
                    <label for="request_refund">
                        <i class="fas fa-undo-alt" style="color: #d98c2e;"></i>
                        Request refund of deposit (KES <?php echo number_format($booking['deposit_amount']); ?>)
                    </label>
                </div>

                <div class="refund-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Refund Policy:</strong> You are eligible for a full refund. Refunds are processed within 5-7 business days.
                </div>
                <?php endif; ?>

                <div class="form-actions">
                    <button type="submit" name="confirm_cancel" class="btn btn-danger" onclick="return confirm('Are you absolutely sure you want to cancel this booking? This action cannot be undone.')">
                        <i class="fas fa-times-circle"></i> Yes, Cancel Booking
                    </button>
                    <a href="booking-details.php?id=<?php echo $booking_id; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> No, Go Back
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');

        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('active');
            
            const spans = mobileMenuBtn.querySelectorAll('span');
            if (mobileMenu.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        });

        // Close mobile menu when clicking a link
        document.querySelectorAll('.mobile-menu a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.remove('active');
                const spans = mobileMenuBtn.querySelectorAll('span');
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            });
        });
    </script>
</body>
</html>