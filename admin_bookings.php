<?php
// admin_bookings.php - JamboSafaris Bookings Management
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle status update
if(isset($_POST['update_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $booking_id);
    
    if($stmt->execute()) {
        // Get booking details for notification
        $booking_info = $conn->query("SELECT b.*, u.full_name, p.title FROM bookings b JOIN users u ON b.user_id = u.id JOIN packages p ON b.package_id = p.id WHERE b.id = $booking_id")->fetch_assoc();
        
        // Add notification
        $notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
        $notif_type = 'booking';
        $notif_message = "Booking #{$booking_id} status updated to {$new_status} for {$booking_info['full_name']}";
        $notif_link = 'admin_bookings.php?id=' . $booking_id;
        $notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
        $notif_stmt->execute();
        $notif_stmt->close();
        
        header("Location: admin_bookings.php?msg=updated");
        exit();
    }
}

// Handle delete
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get booking details for notification
    $booking = $conn->query("SELECT * FROM bookings WHERE id = $id")->fetch_assoc();
    
    if($booking) {
        $conn->query("DELETE FROM bookings WHERE id = $id");
        
        // Add notification
        $notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
        $notif_type = 'booking';
        $notif_message = "Booking #{$id} was deleted";
        $notif_link = 'admin_bookings.php';
        $notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
        $notif_stmt->execute();
        $notif_stmt->close();
    }
    
    header("Location: admin_bookings.php?msg=deleted");
    exit();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query with filters
$query = "SELECT b.*, u.full_name, u.email, u.phone, p.title as package_title, p.price as package_price 
          FROM bookings b 
          JOIN users u ON b.user_id = u.id 
          JOIN packages p ON b.package_id = p.id 
          WHERE 1=1";

$params = [];
$types = "";

if(!empty($status_filter)) {
    $query .= " AND b.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if(!empty($date_from)) {
    $query .= " AND b.booking_date >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if(!empty($date_to)) {
    $query .= " AND b.booking_date <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$query .= " ORDER BY b.created_at DESC";

$stmt = $conn->prepare($query);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$bookings = $stmt->get_result();

// Get statistics
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
$pending_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'")->fetch_assoc()['count'];
$confirmed_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'confirmed'")->fetch_assoc()['count'];
$cancelled_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'cancelled'")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(total_amount) as total FROM bookings WHERE status = 'confirmed'")->fetch_assoc()['total'];

// Get unread notifications count for header
$unread_notifications = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
if($result) {
    $unread_notifications = $result->fetch_assoc()['count'];
}

// Get pending payment requests count for badge
$pending_payments = $conn->query("SELECT COUNT(*) as count FROM payment_requests WHERE status = 'pending'")->fetch_assoc()['count'];

// Get balance reminders count for badge
$balance_reminders = $conn->query("
    SELECT COUNT(*) as count 
    FROM bookings 
    WHERE status = 'confirmed' 
    AND deposit_paid = 1 
    AND balance_paid = 0
    AND booking_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Manage Bookings - JamboSafaris</title>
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

        /* Stats Cards - 2 per row on mobile, 4 on desktop */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
            width: 100%;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        .stat-card h3 {
            font-size: 13px;
            color: #718096;
            margin-bottom: 8px;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .stat-card .number {
            font-size: 24px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .stat-card .sub-text {
            font-size: 12px;
            color: #d98c2e;
            margin-top: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        .filter-bar h3 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 15px;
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

        .alert i {
            font-size: 18px;
        }

        /* Table Container - Scrollable on mobile */
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 0;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px; /* Reduced from 1000px to fit better */
        }

        th {
            text-align: left;
            padding: 12px 10px;
            background: #f8fafc;
            color: #1e3c3f;
            font-weight: 600;
            font-size: 12px;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }

        td {
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
            vertical-align: middle;
        }

        .booking-id {
            font-weight: 700;
            color: #d98c2e;
            white-space: nowrap;
        }

        .customer-info {
            display: flex;
            flex-direction: column;
            max-width: 150px;
        }

        .customer-name {
            font-weight: 600;
            color: #1e3c3f;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .customer-email {
            font-size: 11px;
            color: #718096;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .package-info {
            display: flex;
            flex-direction: column;
            max-width: 150px;
        }

        .package-title {
            font-weight: 600;
            color: #1e3c3f;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .package-price {
            font-size: 11px;
            color: #718096;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 70px;
            white-space: nowrap;
        }

        .status-pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .status-confirmed {
            background: #dcfce7;
            color: #166534;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-completed {
            background: #dbeafe;
            color: #1e40af;
        }

        .amount-info {
            display: flex;
            flex-direction: column;
        }

        .total-amount {
            font-weight: 700;
            color: #1e3c3f;
            white-space: nowrap;
        }

        .deposit-amount {
            font-size: 11px;
            color: #718096;
            white-space: nowrap;
        }

        .payment-status {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .payment-badge {
            padding: 3px 6px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            white-space: nowrap;
        }

        .payment-paid {
            background: #dcfce7;
            color: #166534;
        }

        .payment-pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 5px 8px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .view-btn {
            background: #4299e1;
            color: white;
        }

        .view-btn:hover {
            background: #3182ce;
        }

        .delete-btn {
            background: #e53e3e;
            color: white;
        }

        .delete-btn:hover {
            background: #c53030;
        }

        .status-form {
            display: flex;
            gap: 3px;
        }

        .status-select {
            padding: 4px;
            border: 2px solid #e2e8f0;
            border-radius: 4px;
            font-size: 11px;
            font-family: 'Montserrat', sans-serif;
            width: 85px;
        }

        .update-btn {
            padding: 4px 6px;
            background: #d98c2e;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 11px;
            cursor: pointer;
            font-weight: 600;
            white-space: nowrap;
        }

        .update-btn:hover {
            background: #b37326;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #718096;
        }

        .empty-state i {
            font-size: 60px;
            color: #cbd5e0;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 10px;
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
            margin-top: 10px;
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
            
            .admin-name {
                display: inline;
            }
            
            .logo-image {
                height: 45px;
            }
            
            .logo-text {
                font-size: 24px;
            }
            
            .logout-btn {
                padding: 8px 16px;
                font-size: 14px;
            }

            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 20px;
            }

            .stat-card {
                padding: 25px;
            }

            .stat-card h3 {
                font-size: 14px;
            }

            .stat-card .number {
                font-size: 28px;
            }
        }

        @media (max-width: 1024px) {
            .filter-form {
                grid-template-columns: repeat(2, 1fr);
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
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card .number {
                font-size: 20px;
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

            .table-container {
                border-radius: 8px;
            }

            table {
                min-width: 700px; /* Optimized for mobile scroll */
            }

            th, td {
                padding: 10px 8px;
                font-size: 11px;
            }

            .action-buttons {
                flex-direction: column;
                gap: 3px;
            }

            .status-form {
                flex-direction: column;
                width: 100%;
            }

            .status-select {
                width: 100%;
            }

            .action-btn {
                width: 100%;
                justify-content: center;
                padding: 6px 8px;
            }

            .scroll-hint {
                display: block;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                gap: 8px;
            }

            .stat-card {
                padding: 12px;
            }

            .stat-card h3 {
                font-size: 12px;
            }

            .stat-card .number {
                font-size: 18px;
            }

            .stat-card .sub-text {
                font-size: 11px;
            }

            table {
                min-width: 650px;
            }

            th, td {
                padding: 8px 5px;
                font-size: 10px;
            }

            .booking-id {
                font-size: 11px;
            }

            .status-badge {
                padding: 3px 5px;
                font-size: 10px;
                min-width: 60px;
            }

            .payment-badge {
                padding: 2px 4px;
                font-size: 9px;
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
                <li>
                    <a href="admin_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="admin_packages.php">
                        <i class="fas fa-box"></i> Packages
                    </a>
                </li>
                <li>
                    <a href="admin_destinations.php">
                        <i class="fas fa-map-marker-alt"></i> Destinations
                    </a>
                </li>
                <li>
                    <a href="admin_bookings.php" class="active">
                        <i class="fas fa-calendar-check"></i> Bookings
                        <?php if($pending_bookings > 0): ?>
                            <span class="badge"><?php echo $pending_bookings; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="admin_payment_codes.php">
                        <i class="fas fa-receipt"></i> Payment Codes
                        <?php if($pending_payments > 0): ?>
                            <span class="badge"><?php echo $pending_payments; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="admin_payment_reminders.php">
                        <i class="fas fa-bell"></i> Payment Reminders
                        <?php if($balance_reminders > 0): ?>
                            <span class="badge"><?php echo $balance_reminders; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="admin_users.php">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <li>
                    <a href="admin_notifications.php">
                        <i class="fas fa-bell"></i> Notifications
                        <?php if($unread_notifications > 0): ?>
                            <span class="badge"><?php echo $unread_notifications; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="admin_settings.php">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="page-header">
                <h1 class="page-title">Manage Bookings</h1>
            </div>
            
            <?php if(isset($_GET['msg'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php 
                    if($_GET['msg'] == 'updated') echo "Booking status updated successfully!";
                    if($_GET['msg'] == 'deleted') echo "Booking deleted successfully!";
                    ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards - 2 per row on mobile, 4 on desktop -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Bookings</h3>
                    <div class="number"><?php echo $total_bookings; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Pending</h3>
                    <div class="number"><?php echo $pending_bookings; ?></div>
                    <div class="sub-text">Awaiting confirmation</div>
                </div>
                <div class="stat-card">
                    <h3>Confirmed</h3>
                    <div class="number"><?php echo $confirmed_bookings; ?></div>
                    <div class="sub-text"><?php echo $cancelled_bookings; ?> cancelled</div>
                </div>
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <div class="number">KES <?php echo number_format($total_revenue ?? 0); ?></div>
                    <div class="sub-text">From confirmed bookings</div>
                </div>
            </div>
            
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
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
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
                        <a href="admin_bookings.php" class="reset-btn">Reset</a>
                    </div>
                </form>
            </div>
            
            <!-- Scroll Hint for Mobile -->
            <div class="scroll-hint">
                <i class="fas fa-arrow-left"></i> Swipe to see more <i class="fas fa-arrow-right"></i>
            </div>
            
            <!-- Bookings Table - Scrollable on mobile -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Package</th>
                            <th>Date</th>
                            <th>People</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($bookings && $bookings->num_rows > 0): ?>
                            <?php while($booking = $bookings->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="booking-id">#<?php echo $booking['id']; ?></span>
                                </td>
                                <td>
                                    <div class="customer-info">
                                        <span class="customer-name"><?php echo htmlspecialchars($booking['full_name']); ?></span>
                                        <span class="customer-email"><?php echo $booking['email']; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="package-info">
                                        <span class="package-title"><?php echo htmlspecialchars($booking['package_title']); ?></span>
                                        <span class="package-price">KES <?php echo number_format($booking['package_price']); ?>/p</span>
                                    </div>
                                </td>
                                <td><?php echo date('m/d', strtotime($booking['booking_date'])); ?></td>
                                <td><?php echo $booking['num_people']; ?></td>
                                <td>
                                    <div class="amount-info">
                                        <span class="total-amount">KES <?php echo number_format($booking['total_amount']); ?></span>
                                        <span class="deposit-amount">Dep: KES <?php echo number_format($booking['deposit_amount']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="payment-status">
                                        <span class="payment-badge <?php echo $booking['deposit_paid'] ? 'payment-paid' : 'payment-pending'; ?>">
                                            D: <?php echo $booking['deposit_paid'] ? 'Paid' : 'Pending'; ?>
                                        </span>
                                        <?php if($booking['deposit_paid']): ?>
                                            <span class="payment-badge <?php echo $booking['balance_paid'] ? 'payment-paid' : 'payment-pending'; ?>">
                                                B: <?php echo $booking['balance_paid'] ? 'Paid' : 'Pending'; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php echo substr(ucfirst($booking['status']), 0, 3); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" class="status-form">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                            <select name="status" class="status-select">
                                                <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pen</option>
                                                <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Conf</option>
                                                <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Can</option>
                                                <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Comp</option>
                                            </select>
                                            <button type="submit" name="update_status" class="update-btn">Go</button>
                                        </form>
                                        <a href="admin_view_booking.php?id=<?php echo $booking['id']; ?>" class="action-btn view-btn" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?delete=<?php echo $booking['id']; ?>" class="action-btn delete-btn" title="Delete" onclick="return confirm('Are you sure?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="empty-state">
                                    <i class="fas fa-calendar-times"></i>
                                    <h3>No Bookings Found</h3>
                                    <p>There are no bookings matching your criteria.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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