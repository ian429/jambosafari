<?php
// booking-details.php - JamboSafaris Booking Details Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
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

// Fetch booking details with all related information
$stmt = $conn->prepare("
    SELECT 
        b.*,
        p.title as package_title,
        p.duration as package_duration,
        p.price as package_price,
        p.featured_image as package_image,
        p.full_description as package_description,
        p.itinerary as package_itinerary,
        p.accommodation as package_accommodation,
        p.inclusions as package_inclusions,
        p.exclusions as package_exclusions
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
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

// Parse inclusions and exclusions
$inclusions = explode("\n", trim($booking['package_inclusions'] ?? ''));
$exclusions = explode("\n", trim($booking['package_exclusions'] ?? ''));
$itinerary = explode("\n", trim($booking['package_itinerary'] ?? ''));

// Calculate days until trip
$days_until = (strtotime($booking['booking_date']) - time()) / 86400;
$is_upcoming = $days_until > 0;

// Get payment status
$deposit_paid = $booking['deposit_paid'] ? true : false;
$balance_paid = $booking['balance_paid'] ? true : false;
$status = $booking['status'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Booking #<?php echo $booking_id; ?> - JamboSafaris</title>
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

        h1, h2, h3, h4 {
            font-family: 'Playfair Display', serif;
        }

        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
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

        .btn-success {
            background: #38a169;
            color: white;
        }

        .btn-success:hover {
            background: #2f855a;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px 0 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            font-size: 28px;
            color: #1e3c3f;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .back-btn {
            color: #718096;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            transition: color 0.3s;
        }

        .back-btn:hover {
            color: #d98c2e;
        }

        /* Status Banner */
        .status-banner {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            border-left: 5px solid;
        }

        .status-banner.pending {
            border-left-color: #f97316;
        }

        .status-banner.confirmed {
            border-left-color: #38a169;
        }

        .status-banner.completed {
            border-left-color: #4299e1;
        }

        .status-banner.cancelled {
            border-left-color: #e53e3e;
        }

        .booking-reference {
            font-size: 20px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .booking-reference small {
            font-size: 14px;
            font-weight: 400;
            color: #718096;
            margin-left: 10px;
        }

        .status-badge {
            padding: 8px 20px;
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

        /* Countdown Timer */
        .countdown-timer {
            background: #fef3c7;
            border-radius: 10px;
            padding: 15px 25px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: #92400e;
        }

        .countdown-timer i {
            color: #d98c2e;
        }

        /* Main Grid */
        .details-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        /* Left Column */
        .left-column {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .card h2 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }

        .card h2 i {
            color: #d98c2e;
        }

        /* Package Summary */
        .package-summary {
            display: flex;
            gap: 20px;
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
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 8px;
        }

        .package-meta {
            display: flex;
            gap: 15px;
            color: #718096;
            font-size: 14px;
            flex-wrap: wrap;
        }

        .package-meta i {
            color: #d98c2e;
            margin-right: 5px;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-top: 20px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .info-item .label {
            font-size: 13px;
            color: #718096;
            font-weight: 500;
        }

        .info-item .value {
            font-size: 16px;
            font-weight: 600;
            color: #1e3c3f;
        }

        /* Special Requests */
        .special-requests {
            background: #f8fafc;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
            font-style: italic;
            color: #4a5568;
        }

        /* Itinerary */
        .itinerary-day {
            background: #f8fafc;
            border-left: 3px solid #d98c2e;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 0 8px 8px 0;
        }

        .itinerary-day h4 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 5px;
        }

        /* Lists */
        .lists-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .list-box {
            background: #f8fafc;
            border-radius: 10px;
            padding: 15px;
        }

        .list-box h4 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .list-box ul {
            list-style: none;
        }

        .list-box li {
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #4a5568;
        }

        .list-box i.fa-check {
            color: #38a169;
        }

        .list-box i.fa-times {
            color: #e53e3e;
        }

        /* Right Column */
        .right-column {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        /* Payment Card */
        .payment-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .payment-card h2 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .payment-card h2 i {
            color: #d98c2e;
        }

        .amount-breakdown {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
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

        .payment-status {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .payment-status.paid {
            background: #dcfce7;
            color: #166534;
        }

        .payment-status.pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .payment-status i {
            font-size: 18px;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 20px;
        }

        .action-btn {
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .pay-btn {
            background: #d98c2e;
            color: white;
        }

        .pay-btn:hover {
            background: #b37326;
        }

        .contact-btn {
            background: #f8fafc;
            color: #1e3c3f;
            border: 2px solid #e2e8f0;
        }

        .contact-btn:hover {
            border-color: #d98c2e;
            color: #d98c2e;
        }

        .cancel-btn {
            background: #fee2e2;
            color: #991b1b;
        }

        .cancel-btn:hover {
            background: #fecaca;
        }

        /* Timeline */
        .timeline {
            margin-top: 20px;
        }

        .timeline-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .timeline-item:last-child {
            border-bottom: none;
        }

        .timeline-icon {
            width: 40px;
            height: 40px;
            background: #fef3c7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #d98c2e;
            flex-shrink: 0;
        }

        .timeline-content {
            flex: 1;
        }

        .timeline-title {
            font-weight: 600;
            color: #1e3c3f;
            margin-bottom: 3px;
        }

        .timeline-date {
            font-size: 12px;
            color: #718096;
        }

        /* Mobile Responsive */
        @media (max-width: 1024px) {
            .details-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .status-banner {
                flex-direction: column;
                align-items: flex-start;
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

            .info-grid {
                grid-template-columns: 1fr;
            }

            .lists-grid {
                grid-template-columns: 1fr;
            }

            .countdown-timer {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .package-meta {
                flex-direction: column;
                gap: 5px;
            }

            .action-buttons .action-btn {
                width: 100%;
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
        </div>
    </nav>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-receipt" style="color: #d98c2e;"></i>
                Booking Details
            </h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Status Banner -->
        <div class="status-banner <?php echo $status; ?>">
            <div>
                <div class="booking-reference">
                    <?php echo $booking['booking_reference']; ?>
                    <small>Booking #<?php echo $booking['id']; ?></small>
                </div>
                <div style="margin-top: 10px;">
                    <span class="status-badge status-<?php echo $status; ?>">
                        <?php echo ucfirst($status); ?>
                    </span>
                    <span style="margin-left: 15px; color: #718096;">
                        <i class="far fa-calendar"></i> 
                        Booked on <?php echo date('F j, Y', strtotime($booking['created_at'])); ?>
                    </span>
                </div>
            </div>
            
            <?php if($is_upcoming && $status != 'cancelled'): ?>
            <div class="countdown-timer">
                <i class="fas fa-hourglass-half"></i>
                <?php echo round($days_until); ?> days until your safari!
            </div>
            <?php endif; ?>
        </div>

        <!-- Main Grid -->
        <div class="details-grid">
            <!-- Left Column -->
            <div class="left-column">
                <!-- Package Details Card -->
                <div class="card">
                    <h2><i class="fas fa-box"></i> Package Details</h2>
                    
                    <div class="package-summary">
                        <div class="package-image">
                            <img src="<?php echo $booking['package_image']; ?>" alt="<?php echo $booking['package_title']; ?>">
                        </div>
                        <div class="package-info">
                            <h3><?php echo htmlspecialchars($booking['package_title']); ?></h3>
                            <div class="package-meta">
                                <span><i class="fas fa-clock"></i> <?php echo $booking['package_duration']; ?></span>
                                <span><i class="fas fa-tag"></i> KES <?php echo number_format($booking['package_price']); ?> per person</span>
                            </div>
                        </div>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <span class="label">Travel Date</span>
                            <span class="value"><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">Number of People</span>
                            <span class="value"><?php echo $booking['num_people']; ?> person(s)</span>
                        </div>
                    </div>

                    <?php if(!empty($booking['special_requests'])): ?>
                    <div class="special-requests">
                        <strong>Special Requests:</strong>
                        <p style="margin-top: 5px;"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Itinerary Card -->
                <?php if(!empty($itinerary) && $itinerary[0] != ''): ?>
                <div class="card">
                    <h2><i class="fas fa-map-signs"></i> Your Safari Journey</h2>
                    <?php foreach($itinerary as $day): ?>
                        <?php if(trim($day)): ?>
                        <div class="itinerary-day">
                            <h4><?php echo htmlspecialchars($day); ?></h4>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Accommodation Card -->
                <?php if(!empty($booking['package_accommodation'])): ?>
                <div class="card">
                    <h2><i class="fas fa-bed"></i> Accommodation</h2>
                    <p><?php echo nl2br(htmlspecialchars($booking['package_accommodation'])); ?></p>
                </div>
                <?php endif; ?>

                <!-- Inclusions & Exclusions Card -->
                <div class="card">
                    <h2><i class="fas fa-list-ul"></i> What's Included</h2>
                    <div class="lists-grid">
                        <div class="list-box">
                            <h4><i class="fas fa-check-circle" style="color: #38a169;"></i> Included</h4>
                            <ul>
                                <?php if(!empty($inclusions) && $inclusions[0] != ''): ?>
                                    <?php foreach($inclusions as $item): ?>
                                        <?php if(trim($item)): ?>
                                        <li>
                                            <i class="fas fa-check"></i>
                                            <?php echo htmlspecialchars($item); ?>
                                        </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li>All park entrance fees</li>
                                    <li>Professional guide</li>
                                    <li>Meals as specified</li>
                                    <li>Accommodation</li>
                                    <li>Game drives</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        
                        <div class="list-box">
                            <h4><i class="fas fa-times-circle" style="color: #e53e3e;"></i> Not Included</h4>
                            <ul>
                                <?php if(!empty($exclusions) && $exclusions[0] != ''): ?>
                                    <?php foreach($exclusions as $item): ?>
                                        <?php if(trim($item)): ?>
                                        <li>
                                            <i class="fas fa-times"></i>
                                            <?php echo htmlspecialchars($item); ?>
                                        </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li>International flights</li>
                                    <li>Travel insurance</li>
                                    <li>Tips and gratuities</li>
                                    <li>Personal expenses</li>
                                    <li>Alcoholic beverages</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="right-column">
                <!-- Payment Card -->
                <div class="payment-card">
                    <h2><i class="fas fa-credit-card"></i> Payment Summary</h2>
                    
                    <div class="amount-breakdown">
                        <div class="amount-row">
                            <span>Package Price (<?php echo $booking['num_people']; ?> person(s))</span>
                            <span>KES <?php echo number_format($booking['total_amount']); ?></span>
                        </div>
                        <div class="amount-row deposit">
                            <span>Deposit (50%)</span>
                            <span>KES <?php echo number_format($booking['deposit_amount']); ?></span>
                        </div>
                        <div class="amount-row total">
                            <span>Balance Due</span>
                            <span>KES <?php echo number_format($booking['total_amount'] - $booking['deposit_amount']); ?></span>
                        </div>
                    </div>

                    <div class="payment-status <?php echo $deposit_paid ? 'paid' : 'pending'; ?>">
                        <i class="fas <?php echo $deposit_paid ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                        <div>
                            <strong>Deposit: <?php echo $deposit_paid ? 'Paid' : 'Pending'; ?></strong>
                            <?php if($deposit_paid && $booking['deposit_paid_date']): ?>
                                <div style="font-size: 12px;"><?php echo date('M j, Y', strtotime($booking['deposit_paid_date'])); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="payment-status <?php echo $balance_paid ? 'paid' : 'pending'; ?>">
                        <i class="fas <?php echo $balance_paid ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                        <div>
                            <strong>Balance: <?php echo $balance_paid ? 'Paid' : 'Pending'; ?></strong>
                            <?php if($balance_paid && $booking['balance_paid_date']): ?>
                                <div style="font-size: 12px;"><?php echo date('M j, Y', strtotime($booking['balance_paid_date'])); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <?php if($status == 'pending' && !$deposit_paid): ?>
                            <a href="booking-confirmation.php?id=<?php echo $booking['id']; ?>" class="action-btn pay-btn">
                                <i class="fas fa-lock"></i> Pay Deposit Now
                            </a>
                        <?php endif; ?>

                        <?php if($status == 'confirmed' && !$balance_paid && $is_upcoming): ?>
                            <a href="pay-balance.php?id=<?php echo $booking['id']; ?>" class="action-btn pay-btn">
                                <i class="fas fa-lock"></i> Pay Balance
                            </a>
                        <?php endif; ?>

                        <a href="contact.php?subject=Booking%20#<?php echo $booking['id']; ?>" class="action-btn contact-btn">
                            <i class="fas fa-headset"></i> Contact Support
                        </a>

                        <?php if($status == 'pending' && !$deposit_paid): ?>
                            <a href="cancel-booking.php?id=<?php echo $booking['id']; ?>" class="action-btn cancel-btn" onclick="return confirm('Are you sure you want to cancel this booking?')">
                                <i class="fas fa-times"></i> Cancel Booking
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Timeline Card -->
                <div class="payment-card">
                    <h2><i class="fas fa-history"></i> Booking Timeline</h2>
                    
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-calendar-plus"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Booking Created</div>
                                <div class="timeline-date"><?php echo date('F j, Y H:i', strtotime($booking['created_at'])); ?></div>
                            </div>
                        </div>

                        <?php if($deposit_paid): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-money-bill"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Deposit Paid</div>
                                <div class="timeline-date"><?php echo date('F j, Y H:i', strtotime($booking['deposit_paid_date'])); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if($status == 'confirmed'): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Booking Confirmed</div>
                                <div class="timeline-date"><?php echo date('F j, Y H:i', strtotime($booking['updated_at'])); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if($balance_paid): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-coins"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Balance Paid</div>
                                <div class="timeline-date"><?php echo date('F j, Y H:i', strtotime($booking['balance_paid_date'])); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if($status == 'completed'): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-flag-checkered"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Safari Completed</div>
                                <div class="timeline-date"><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if($status == 'cancelled'): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-ban"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Booking Cancelled</div>
                                <div class="timeline-date"><?php echo date('F j, Y H:i', strtotime($booking['updated_at'])); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Need Help Card -->
                <div class="payment-card">
                    <h2><i class="fas fa-question-circle"></i> Need Help?</h2>
                    <p style="color: #4a5568; margin-bottom: 15px;">Our team is here to assist you with any questions about your booking.</p>
                    <a href="contact.php" class="action-btn contact-btn" style="justify-content: center;">
                        <i class="fas fa-envelope"></i> Contact Us
                    </a>
                </div>
            </div>
        </div>
    </div>
    <!-- NO FOOTER -->
</body>
</html>