<?php
// admin_payment_codes.php - JamboSafaris Admin View Payment Codes
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$method_filter = isset($_GET['method']) ? $_GET['method'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query with filters
$query = "SELECT 
            pr.*,
            b.booking_reference,
            b.id as booking_id,
            b.total_amount,
            b.deposit_amount,
            b.status as booking_status,
            u.full_name,
            u.email,
            u.phone,
            p.title as package_title
          FROM payment_requests pr
          JOIN bookings b ON pr.booking_id = b.id
          JOIN users u ON pr.user_id = u.id
          JOIN packages p ON b.package_id = p.id
          WHERE 1=1";

$params = [];
$types = "";

if(!empty($status_filter)) {
    $query .= " AND pr.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if(!empty($method_filter)) {
    $query .= " AND pr.payment_method = ?";
    $params[] = $method_filter;
    $types .= "s";
}

if(!empty($date_from)) {
    $query .= " AND DATE(pr.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if(!empty($date_to)) {
    $query .= " AND DATE(pr.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$query .= " ORDER BY pr.created_at DESC";

$stmt = $conn->prepare($query);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$payment_requests = $stmt->get_result();

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
    SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END) as total_approved_amount
FROM payment_requests";

$stats = $conn->query($stats_query)->fetch_assoc();

// Get unread notifications count
$unread_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")->fetch_assoc()['count'];

// Get pending payments count for badge
$pending_payments = $stats['pending_count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Payment Codes - JamboSafaris Admin</title>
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            font-size: 13px;
            color: #718096;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .stat-card .number {
            font-size: 28px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .stat-card .sub-text {
            font-size: 12px;
            color: #d98c2e;
            margin-top: 5px;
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
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(5, 1fr) auto;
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

        /* Table Container */
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 0;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1200px;
        }

        th {
            text-align: left;
            padding: 12px 10px;
            background: #f8fafc;
            color: #1e3c3f;
            font-weight: 600;
            font-size: 12px;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
            vertical-align: middle;
        }

        .payment-id {
            font-weight: 700;
            color: #d98c2e;
        }

        .customer-info {
            display: flex;
            flex-direction: column;
        }

        .customer-name {
            font-weight: 600;
            color: #1e3c3f;
        }

        .customer-email {
            font-size: 11px;
            color: #718096;
        }

        .booking-ref {
            font-weight: 600;
            color: #1e3c3f;
        }

        .code-display {
            font-family: monospace;
            font-weight: 600;
            color: #1e3c3f;
            background: #f8fafc;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 70px;
        }

        .status-pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .status-approved {
            background: #dcfce7;
            color: #166534;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .method-badge {
            padding: 3px 6px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            display: inline-block;
        }

        .method-mpesa {
            background: #dbeafe;
            color: #1e40af;
        }

        .method-bank {
            background: #fef9f0;
            color: #9a3412;
        }

        .type-badge {
            padding: 3px 6px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            display: inline-block;
        }

        .type-deposit {
            background: #d98c2e;
            color: white;
        }

        .type-balance {
            background: #0ea5e9;
            color: white;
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
        }

        .view-btn {
            background: #4299e1;
            color: white;
        }

        .view-btn:hover {
            background: #3182ce;
        }

        .copy-btn {
            background: white;
            border: 1px solid #e2e8f0;
            padding: 3px 6px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 11px;
            transition: all 0.3s;
            color: #718096;
        }

        .copy-btn:hover {
            background: #d98c2e;
            color: white;
            border-color: #d98c2e;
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
            margin: 10px 0;
        }

        .scroll-hint i {
            margin: 0 5px;
            color: #d98c2e;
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
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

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
                grid-template-columns: 1fr;
                gap: 10px;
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

            .scroll-hint {
                display: block;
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
                <li><a href="admin_bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a></li>
                <li><a href="admin_payment_codes.php" class="active"><i class="fas fa-receipt"></i> Payment Codes</a></li>
                <li><a href="admin_users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="admin_notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
                <li><a href="admin_contacts.php"><i class="fas fa-envelope"></i> Contact Messages</a></li>
                <li><a href="admin_settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="page-header">
                <h1 class="page-title">Payment Codes</h1>
                <a href="admin_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Payments</h3>
                    <div class="number"><?php echo $stats['total'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Pending Verification</h3>
                    <div class="number"><?php echo $stats['pending_count'] ?? 0; ?></div>
                    <div class="sub-text">Awaiting review</div>
                </div>
                <div class="stat-card">
                    <h3>Approved</h3>
                    <div class="number"><?php echo $stats['approved_count'] ?? 0; ?></div>
                    <div class="sub-text"><?php echo $stats['rejected_count'] ?? 0; ?> rejected</div>
                </div>
                <div class="stat-card">
                    <h3>Total Amount</h3>
                    <div class="number">KES <?php echo number_format($stats['total_approved_amount'] ?? 0); ?></div>
                    <div class="sub-text">Approved payments</div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <h3><i class="fas fa-filter"></i> Filter Payment Codes</h3>
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Payment Method</label>
                        <select name="method">
                            <option value="">All Methods</option>
                            <option value="mpesa" <?php echo $method_filter == 'mpesa' ? 'selected' : ''; ?>>M-PESA</option>
                            <option value="bank" <?php echo $method_filter == 'bank' ? 'selected' : ''; ?>>Bank Transfer</option>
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
                        <a href="admin_payment_codes.php" class="reset-btn">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Scroll Hint for Mobile -->
            <div class="scroll-hint">
                <i class="fas fa-arrow-left"></i> Swipe to see more <i class="fas fa-arrow-right"></i>
            </div>

            <!-- Payment Codes Table -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Booking Ref</th>
                            <th>Package</th>
                            <th>Amount</th>
                            <th>Type</th>
                            <th>Method</th>
                            <th>Payment Code</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($payment_requests && $payment_requests->num_rows > 0): ?>
                            <?php while($payment = $payment_requests->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="payment-id">#<?php echo $payment['id']; ?></span>
                                </td>
                                <td><?php echo date('M j, Y H:i', strtotime($payment['created_at'])); ?></td>
                                <td>
                                    <div class="customer-info">
                                        <span class="customer-name"><?php echo htmlspecialchars($payment['full_name']); ?></span>
                                        <span class="customer-email"><?php echo $payment['email']; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="booking-ref"><?php echo $payment['booking_reference']; ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($payment['package_title']); ?></td>
                                <td><strong>KES <?php echo number_format($payment['amount']); ?></strong></td>
                                <td>
                                    <span class="type-badge type-<?php echo $payment['payment_type']; ?>">
                                        <?php echo ucfirst($payment['payment_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="method-badge method-<?php echo $payment['payment_method']; ?>">
                                        <i class="fas <?php echo $payment['payment_method'] == 'mpesa' ? 'fa-mobile-alt' : 'fa-university'; ?>"></i>
                                        <?php echo strtoupper($payment['payment_method']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($payment['payment_method'] == 'mpesa' && !empty($payment['mpesa_code'])): ?>
                                        <div style="display: flex; align-items: center; gap: 5px;">
                                            <span class="code-display"><?php echo htmlspecialchars($payment['mpesa_code']); ?></span>
                                            <button class="copy-btn" onclick="copyCode('<?php echo $payment['mpesa_code']; ?>')">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    <?php elseif($payment['payment_method'] == 'bank' && !empty($payment['bank_reference'])): ?>
                                        <div style="display: flex; align-items: center; gap: 5px;">
                                            <span class="code-display"><?php echo htmlspecialchars($payment['bank_reference']); ?></span>
                                            <button class="copy-btn" onclick="copyCode('<?php echo $payment['bank_reference']; ?>')">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #718096;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                    <?php if($payment['status'] == 'rejected' && !empty($payment['admin_notes'])): ?>
                                        <div style="font-size: 10px; color: #e53e3e; margin-top: 3px;" title="<?php echo htmlspecialchars($payment['admin_notes']); ?>">
                                            <i class="fas fa-exclamation-circle"></i> View reason
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="admin_view_booking.php?id=<?php echo $payment['booking_id']; ?>" class="action-btn view-btn" title="View Booking">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if($payment['status'] == 'pending'): ?>
                                            <a href="admin_view_booking.php?id=<?php echo $payment['booking_id']; ?>" class="action-btn view-btn" style="background: #d98c2e;" title="Review Payment">
                                                <i class="fas fa-check-circle"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="empty-state">
                                    <i class="fas fa-receipt"></i>
                                    <h3>No Payment Codes Found</h3>
                                    <p>There are no payment codes matching your criteria.</p>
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

        // Copy code to clipboard
        function copyCode(code) {
            navigator.clipboard.writeText(code).then(function() {
                // Show temporary success message
                const toast = document.createElement('div');
                toast.style.position = 'fixed';
                toast.style.bottom = '20px';
                toast.style.left = '50%';
                toast.style.transform = 'translateX(-50%)';
                toast.style.backgroundColor = '#38a169';
                toast.style.color = 'white';
                toast.style.padding = '12px 24px';
                toast.style.borderRadius = '50px';
                toast.style.fontSize = '14px';
                toast.style.fontWeight = '600';
                toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                toast.style.zIndex = '9999';
                toast.style.transition = 'opacity 0.3s';
                toast.textContent = '✓ Code copied to clipboard!';
                
                document.body.appendChild(toast);
                
                setTimeout(function() {
                    toast.style.opacity = '0';
                    setTimeout(function() {
                        document.body.removeChild(toast);
                    }, 300);
                }, 2000);
            }).catch(function(err) {
                alert('Failed to copy code. Please select and copy manually.');
            });
        }
    </script>
</body>
</html>