<?php
// admin_dashboard.php - JamboSafaris Admin Dashboard
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get statistics for dashboard with error handling
$total_packages = 0;
$total_destinations = 0;
$total_users = 0;
$total_bookings = 0;
$pending_bookings = 0;
$unread_notifications = 0;

// Check if tables exist and get counts
$tables = $conn->query("SHOW TABLES");
$existing_tables = [];
while($row = $tables->fetch_array()) {
    $existing_tables[] = $row[0];
}

if(in_array('packages', $existing_tables)) {
    $result = $conn->query("SELECT COUNT(*) as count FROM packages");
    $total_packages = $result->fetch_assoc()['count'];
}

if(in_array('destinations', $existing_tables)) {
    $result = $conn->query("SELECT COUNT(*) as count FROM destinations");
    $total_destinations = $result->fetch_assoc()['count'];
}

if(in_array('users', $existing_tables)) {
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $total_users = $result->fetch_assoc()['count'];
}

if(in_array('bookings', $existing_tables)) {
    $result = $conn->query("SELECT COUNT(*) as count FROM bookings");
    $total_bookings = $result->fetch_assoc()['count'];
    
    $result = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'");
    $pending_bookings = $result->fetch_assoc()['count'];
}

if(in_array('notifications', $existing_tables)) {
    $result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
    $unread_notifications = $result->fetch_assoc()['count'];
}

// Get recent bookings if table exists
$recent_bookings = null;
if(in_array('bookings', $existing_tables) && in_array('users', $existing_tables) && in_array('packages', $existing_tables)) {
    $recent_bookings = $conn->query("SELECT b.*, u.full_name, p.title FROM bookings b JOIN users u ON b.user_id = u.id JOIN packages p ON b.package_id = p.id ORDER BY b.created_at DESC LIMIT 5");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Dashboard - JamboSafaris</title>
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

        .page-title {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 20px;
            font-family: 'Playfair Display', serif;
        }

        /* Stats Cards - 2 per row with equal width */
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

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        .quick-actions h2 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 15px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            width: 100%;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 15px 10px;
            background: #f8fafc;
            border-radius: 10px;
            text-decoration: none;
            color: #1e3c3f;
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
            position: relative;
            font-size: 12px;
            text-align: center;
            width: 100%;
            min-height: 80px;
        }

        .action-btn:hover {
            background: #d98c2e;
            color: white;
        }

        .action-btn i {
            font-size: 22px;
        }

        .action-btn span {
            display: block;
            width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .action-btn .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #d98c2e;
            color: white;
            border-radius: 50%;
            padding: 2px 5px;
            font-size: 10px;
            min-width: 16px;
            text-align: center;
        }

        /* Recent Bookings - Scrollable on mobile */
        .recent-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .section-header h2 {
            font-size: 18px;
            color: #1e3c3f;
        }

        .view-all {
            color: #d98c2e;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            white-space: nowrap;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th {
            text-align: left;
            padding: 12px;
            background: #f8fafc;
            color: #1e3c3f;
            font-weight: 600;
            font-size: 13px;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-confirmed {
            background: #dcfce7;
            color: #166534;
        }

        .status-pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .action-link {
            color: #4299e1;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .empty-message {
            text-align: center;
            color: #718096;
            padding: 30px;
            font-style: italic;
        }

        /* Larger screens */
        @media (min-width: 768px) {
            .mobile-menu-btn {
                display: none;
            }
            
            .admin-name {
                display: inline;
            }
            
            .stats-grid {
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
            
            .actions-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 15px;
            }
            
            .action-btn {
                padding: 20px;
                font-size: 14px;
                min-height: 100px;
            }
            
            .action-btn i {
                font-size: 28px;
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
        }

        /* Mobile */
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
            
            .actions-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
            
            .action-btn {
                padding: 12px 8px;
                min-height: 70px;
            }
            
            .action-btn i {
                font-size: 20px;
            }
            
            .action-btn span {
                font-size: 11px;
            }
            
            .table-wrapper {
                margin: 0 -5px;
                width: calc(100% + 10px);
                padding: 0 5px;
            }
            
            th, td {
                padding: 10px 8px;
                font-size: 12px;
            }
            
            .recent-section {
                padding: 15px;
            }
        }

        /* Small phones */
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
            
            .actions-grid {
                gap: 6px;
            }
            
            .action-btn {
                padding: 10px 5px;
                min-height: 65px;
            }
            
            .action-btn i {
                font-size: 18px;
            }
            
            .action-btn span {
                font-size: 10px;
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
                    <a href="admin_dashboard.php" class="active">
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
                    <a href="admin_bookings.php">
                        <i class="fas fa-calendar-check"></i> Bookings
                        <?php if($pending_bookings > 0): ?>
                            <span class="badge"><?php echo $pending_bookings; ?></span>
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
            <h1 class="page-title">Dashboard Overview</h1>
            
            <!-- Statistics Cards - Always 2 per row with equal width -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Packages</h3>
                    <div class="number"><?php echo $total_packages; ?></div>
                    <div class="sub-text">Active tours</div>
                </div>
                <div class="stat-card">
                    <h3>Total Destinations</h3>
                    <div class="number"><?php echo $total_destinations; ?></div>
                    <div class="sub-text">Locations</div>
                </div>
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <div class="number"><?php echo $total_users; ?></div>
                    <div class="sub-text">Registered</div>
                </div>
                <div class="stat-card">
                    <h3>Total Bookings</h3>
                    <div class="number"><?php echo $total_bookings; ?></div>
                    <div class="sub-text"><?php echo $pending_bookings; ?> pending</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="actions-grid">
                    <a href="admin_add_package.php" class="action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Package</span>
                    </a>
                    <a href="admin_add_destination.php" class="action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Destination</span>
                    </a>
                    <a href="admin_bookings.php?status=pending" class="action-btn">
                        <i class="fas fa-clock"></i>
                        <span>Pending</span>
                        <?php if($pending_bookings > 0): ?>
                            <span class="badge"><?php echo $pending_bookings; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="admin_notifications.php" class="action-btn">
                        <i class="fas fa-bell"></i>
                        <span>Alerts</span>
                        <?php if($unread_notifications > 0): ?>
                            <span class="badge"><?php echo $unread_notifications; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>

            <!-- Recent Bookings - Scrollable on mobile -->
            <div class="recent-section">
                <div class="section-header">
                    <h2>Recent Bookings</h2>
                    <a href="admin_bookings.php" class="view-all">View All →</a>
                </div>
                
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Package</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($recent_bookings && $recent_bookings->num_rows > 0): ?>
                                <?php while($booking = $recent_bookings->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $booking['id']; ?></td>
                                    <td><?php echo htmlspecialchars($booking['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['title']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $booking['status']; ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="admin_view_booking.php?id=<?php echo $booking['id']; ?>" class="action-link">View</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-message">No bookings yet</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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