<?php
// my-bookings.php - JamboSafaris My Bookings Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query with filters
$query = "SELECT 
            b.*,
            p.title as package_title,
            p.duration,
            p.featured_image,
            p.price as package_price,
            (SELECT COUNT(*) FROM payment_requests WHERE booking_id = b.id AND status = 'pending') as pending_payment_count
          FROM bookings b
          JOIN packages p ON b.package_id = p.id
          WHERE b.user_id = ?";

$params = [$user_id];
$types = "i";

if(!empty($status_filter)) {
    $query .= " AND b.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if(!empty($date_from)) {
    $query .= " AND DATE(b.booking_date) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if(!empty($date_to)) {
    $query .= " AND DATE(b.booking_date) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$query .= " ORDER BY b.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$bookings = $stmt->get_result();

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
    SUM(CASE WHEN deposit_paid = 1 AND balance_paid = 0 THEN 1 ELSE 0 END) as deposit_paid_count,
    SUM(CASE WHEN balance_paid = 1 THEN 1 ELSE 0 END) as fully_paid_count
FROM bookings 
WHERE user_id = ?";

$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get upcoming trip
$upcoming_query = "SELECT b.*, p.title as package_title, p.duration, p.featured_image 
                   FROM bookings b
                   JOIN packages p ON b.package_id = p.id
                   WHERE b.user_id = ? AND b.status IN ('confirmed', 'pending') 
                   AND b.booking_date >= CURDATE()
                   ORDER BY b.booking_date ASC
                   LIMIT 1";
$upcoming_stmt = $conn->prepare($upcoming_query);
$upcoming_stmt->bind_param("i", $user_id);
$upcoming_stmt->execute();
$upcoming_booking = $upcoming_stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>My Bookings - JamboSafaris</title>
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
            max-width: 1200px;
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
        }

        .btn-success {
            background: #38a169;
            color: white;
        }

        .btn-success:hover {
            background: #2f855a;
        }

        .btn-warning {
            background: #f97316;
            color: white;
        }

        .btn-warning:hover {
            background: #ea580c;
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
            font-size: 32px;
            color: #1e3c3f;
        }

        .page-header p {
            color: #718096;
            margin-top: 5px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            text-align: center;
        }

        .stat-card .number {
            font-size: 28px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .stat-card .label {
            font-size: 12px;
            color: #718096;
            margin-top: 5px;
        }

        .stat-card.pending { border-top: 3px solid #f97316; }
        .stat-card.confirmed { border-top: 3px solid #38a169; }
        .stat-card.completed { border-top: 3px solid #4299e1; }
        .stat-card.cancelled { border-top: 3px solid #e53e3e; }
        .stat-card.upcoming { border-top: 3px solid #d98c2e; }

        /* Upcoming Trip Banner */
        .upcoming-banner {
            background: linear-gradient(135deg, #1e3c3f 0%, #2d5a5f 100%);
            color: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .upcoming-banner h3 {
            font-size: 20px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .upcoming-banner h3 i {
            color: #d98c2e;
        }

        .upcoming-details {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .upcoming-detail {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .upcoming-detail i {
            color: #d98c2e;
        }

        .countdown {
            background: #d98c2e;
            color: white;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .filter-bar h3 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-bar h3 i {
            color: #d98c2e;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(4, 1fr) auto;
            gap: 15px;
            align-items: end;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            color: #4a5568;
            font-weight: 500;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #d98c2e;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
        }

        .filter-btn {
            padding: 10px 20px;
            background: #d98c2e;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .filter-btn:hover {
            background: #b37326;
        }

        .reset-btn {
            padding: 10px 20px;
            background: #718096;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .reset-btn:hover {
            background: #4a5568;
        }

        /* Bookings Grid */
        .bookings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .booking-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .booking-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .card-image {
            height: 160px;
            overflow: hidden;
            position: relative;
        }

        .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .card-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .status-pending { background: #fed7aa; color: #9a3412; }
        .status-confirmed { background: #dcfce7; color: #166534; }
        .status-completed { background: #dbeafe; color: #1e40af; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .card-content {
            padding: 20px;
        }

        .booking-ref {
            font-size: 14px;
            color: #718096;
            margin-bottom: 5px;
            font-family: monospace;
        }

        .package-title {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .booking-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 15px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #4a5568;
        }

        .meta-item i {
            width: 16px;
            color: #d98c2e;
        }

        .payment-status {
            display: flex;
            gap: 10px;
            margin: 15px 0;
            flex-wrap: wrap;
        }

        .payment-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .payment-paid {
            background: #dcfce7;
            color: #166534;
        }

        .payment-pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .payment-partial {
            background: #fef3c7;
            color: #92400e;
        }

        .amount {
            font-size: 20px;
            font-weight: 700;
            color: #d98c2e;
            margin: 10px 0;
        }

        .card-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .card-btn {
            flex: 1;
            padding: 10px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .view-btn {
            background: #4299e1;
            color: white;
        }

        .view-btn:hover {
            background: #3182ce;
        }

        .pay-btn {
            background: #d98c2e;
            color: white;
        }

        .pay-btn:hover {
            background: #b37326;
        }

        .payment-pending-badge {
            background: #f97316;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            margin-left: 5px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
        }

        .empty-state i {
            font-size: 60px;
            color: #cbd5e0;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #718096;
            margin-bottom: 20px;
        }

        /* Scroll hint for mobile */
        .scroll-hint {
            display: none;
            text-align: center;
            font-size: 12px;
            color: #718096;
            padding: 10px;
            background: #f8fafc;
            border-radius: 5px;
            margin: 10px 0;
        }

        .scroll-hint i {
            margin: 0 5px;
            color: #d98c2e;
        }

        /* Mobile Responsive */
        @media (min-width: 768px) {
            .mobile-menu-btn {
                display: none;
            }
        }

        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .filter-form {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .mobile-menu-btn {
                display: block;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .stat-card .number {
                font-size: 22px;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-actions {
                flex-direction: column;
            }

            .filter-btn, .reset-btn {
                width: 100%;
                text-align: center;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .upcoming-banner {
                flex-direction: column;
                align-items: flex-start;
            }

            .upcoming-details {
                flex-direction: column;
                gap: 10px;
            }

            .countdown {
                align-self: flex-start;
            }

            .bookings-grid {
                grid-template-columns: 1fr;
            }

            .scroll-hint {
                display: block;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .card-actions {
                flex-direction: column;
            }

            .stat-card .number {
                font-size: 20px;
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
                <a href="my-bookings.php" style="color: #d98c2e; font-weight: 700;">My Bookings</a>
                <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1>My Bookings</h1>
                <p>View and manage all your safari bookings</p>
            </div>
            <a href="packages.php" class="btn btn-primary">
                <i class="fas fa-search"></i> Browse Packages
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card pending">
                <div class="number"><?php echo $stats['pending_count'] ?? 0; ?></div>
                <div class="label">Pending</div>
            </div>
            <div class="stat-card confirmed">
                <div class="number"><?php echo $stats['confirmed_count'] ?? 0; ?></div>
                <div class="label">Confirmed</div>
            </div>
            <div class="stat-card completed">
                <div class="number"><?php echo $stats['completed_count'] ?? 0; ?></div>
                <div class="label">Completed</div>
            </div>
            <div class="stat-card cancelled">
                <div class="number"><?php echo $stats['cancelled_count'] ?? 0; ?></div>
                <div class="label">Cancelled</div>
            </div>
            <div class="stat-card upcoming">
                <div class="number"><?php echo $stats['confirmed_count'] + $stats['pending_count']; ?></div>
                <div class="label">Active</div>
            </div>
        </div>

        <!-- Upcoming Trip Banner -->
        <?php if($upcoming_booking): 
            $days_until = (strtotime($upcoming_booking['booking_date']) - time()) / 86400;
        ?>
        <div class="upcoming-banner">
            <div>
                <h3><i class="fas fa-calendar-check"></i> Your Next Safari</h3>
                <div class="upcoming-details">
                    <div class="upcoming-detail">
                        <i class="fas fa-box"></i>
                        <span><?php echo htmlspecialchars($upcoming_booking['package_title']); ?></span>
                    </div>
                    <div class="upcoming-detail">
                        <i class="fas fa-calendar"></i>
                        <span><?php echo date('F j, Y', strtotime($upcoming_booking['booking_date'])); ?></span>
                    </div>
                    <div class="upcoming-detail">
                        <i class="fas fa-clock"></i>
                        <span><?php echo $upcoming_booking['duration']; ?></span>
                    </div>
                </div>
            </div>
            <div class="countdown">
                <i class="fas fa-hourglass-half"></i>
                <?php echo round($days_until); ?> days to go!
            </div>
        </div>
        <?php endif; ?>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <h3><i class="fas fa-filter"></i> Filter Bookings</h3>
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                <div class="filter-actions">
                    <button type="submit" class="filter-btn">Apply Filter</button>
                    <a href="my-bookings.php" class="reset-btn">Reset</a>
                </div>
            </form>
        </div>

        <!-- Scroll Hint for Mobile -->
        <div class="scroll-hint">
            <i class="fas fa-arrow-left"></i> Swipe to see more <i class="fas fa-arrow-right"></i>
        </div>

        <!-- Bookings Grid -->
        <?php if($bookings && $bookings->num_rows > 0): ?>
            <div class="bookings-grid">
                <?php while($booking = $bookings->fetch_assoc()): 
                    $balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
                    $days_until = (strtotime($booking['booking_date']) - time()) / 86400;
                ?>
                    <div class="booking-card">
                        <div class="card-image">
                            <img src="<?php echo $booking['featured_image']; ?>" alt="<?php echo $booking['package_title']; ?>">
                            <span class="card-badge status-<?php echo $booking['status']; ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </div>
                        
                        <div class="card-content">
                            <div class="booking-ref">#<?php echo $booking['booking_reference']; ?></div>
                            <div class="package-title"><?php echo htmlspecialchars($booking['package_title']); ?></div>
                            
                            <div class="booking-meta">
                                <div class="meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-users"></i>
                                    <span><?php echo $booking['num_people']; ?> person(s)</span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo $booking['duration']; ?></span>
                                </div>
                                <?php if($days_until > 0 && $booking['status'] != 'cancelled'): ?>
                                <div class="meta-item">
                                    <i class="fas fa-hourglass-half"></i>
                                    <span><?php echo round($days_until); ?> days until trip</span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Payment Status -->
                            <div class="payment-status">
                                <?php if($booking['deposit_paid']): ?>
                                    <span class="payment-badge payment-paid">
                                        <i class="fas fa-check-circle"></i> Deposit Paid
                                    </span>
                                <?php else: ?>
                                    <span class="payment-badge payment-pending">
                                        <i class="fas fa-clock"></i> Deposit Pending
                                    </span>
                                <?php endif; ?>

                                <?php if($booking['balance_paid']): ?>
                                    <span class="payment-badge payment-paid">
                                        <i class="fas fa-check-circle"></i> Fully Paid
                                    </span>
                                <?php elseif($booking['deposit_paid']): ?>
                                    <span class="payment-badge payment-partial">
                                        <i class="fas fa-clock"></i> Balance Pending
                                    </span>
                                <?php endif; ?>

                                <?php if($booking['pending_payment_count'] > 0): ?>
                                    <span class="payment-pending-badge">
                                        <i class="fas fa-hourglass-half"></i> Verification
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Amount -->
                            <div class="amount">
                                KES <?php echo number_format($booking['total_amount']); ?>
                                <span style="font-size: 12px; color: #718096; font-weight: 400;">
                                    (Deposit: KES <?php echo number_format($booking['deposit_amount']); ?>)
                                </span>
                            </div>

                            <!-- Action Buttons -->
                            <div class="card-actions">
                                <a href="booking-details.php?id=<?php echo $booking['id']; ?>" class="card-btn view-btn">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                
                                <?php if($booking['status'] == 'pending' && !$booking['deposit_paid']): ?>
                                    <a href="booking-confirmation.php?id=<?php echo $booking['id']; ?>" class="card-btn pay-btn">
                                        <i class="fas fa-lock"></i> Pay Deposit
                                    </a>
                                <?php elseif($booking['status'] == 'confirmed' && !$booking['balance_paid']): ?>
                                    <a href="pay-balance.php?id=<?php echo $booking['id']; ?>" class="card-btn pay-btn">
                                        <i class="fas fa-credit-card"></i> Pay Balance
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>No Bookings Found</h3>
                <p>You haven't made any bookings yet. Start planning your safari adventure today!</p>
                <a href="packages.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> Browse Packages
                </a>
                <a href="contact.php" class="btn btn-outline" style="margin-left: 10px;">
                    <i class="fas fa-headset"></i> Contact Support
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>