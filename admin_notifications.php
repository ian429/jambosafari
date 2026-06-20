<?php
// admin_notifications.php - JamboSafaris Notifications Center
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Mark notification as read
if(isset($_GET['read'])) {
    $id = intval($_GET['read']);
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $id");
    header("Location: admin_notifications.php");
    exit();
}

// Mark all as read
if(isset($_GET['read_all'])) {
    $conn->query("UPDATE notifications SET is_read = 1");
    header("Location: admin_notifications.php");
    exit();
}

// Delete notification
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM notifications WHERE id = $id");
    header("Location: admin_notifications.php?msg=deleted");
    exit();
}

// Clear all notifications
if(isset($_GET['clear_all'])) {
    $conn->query("DELETE FROM notifications");
    header("Location: admin_notifications.php?msg=cleared");
    exit();
}

// Get all notifications
$notifications = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC");

// Get unread count
$unread_count = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Notifications - JamboSafaris</title>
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

        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
        }

        .btn-primary:hover {
            background: #b37326;
        }

        .btn-secondary {
            background: #718096;
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5568;
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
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

        /* Notifications List - Mobile Optimized */
        .notifications-list {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.3s;
            position: relative;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item.unread {
            background: #fef9f0;
        }

        .notification-item:hover {
            background: #f8fafc;
        }

        .notification-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .icon-package {
            background: #dbeafe;
            color: #1e40af;
        }

        .icon-destination {
            background: #dcfce7;
            color: #166534;
        }

        .icon-booking {
            background: #fed7aa;
            color: #9a3412;
        }

        .icon-user {
            background: #e9d5ff;
            color: #6b21a8;
        }

        .icon-system {
            background: #e2e8f0;
            color: #1e293b;
        }

        .notification-content {
            flex: 1;
            min-width: 0; /* Allows text truncation */
        }

        .notification-message {
            font-size: 13px;
            color: #1e3c3f;
            margin-bottom: 4px;
            font-weight: 500;
            line-height: 1.4;
            word-break: break-word;
        }

        .notification-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: #718096;
            flex-wrap: wrap;
        }

        .notification-time {
            display: flex;
            align-items: center;
            gap: 3px;
            white-space: nowrap;
        }

        .notification-type {
            text-transform: capitalize;
            padding: 2px 6px;
            border-radius: 10px;
            background: #e2e8f0;
            color: #1e293b;
            font-size: 10px;
            white-space: nowrap;
        }

        .notification-link {
            color: #4299e1;
            text-decoration: none;
            font-size: 11px;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .notification-actions {
            display: flex;
            gap: 5px;
            flex-shrink: 0;
            align-items: center;
        }

        .notification-btn {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: white;
            font-size: 12px;
            transition: all 0.3s;
        }

        .read-btn {
            background: #4299e1;
        }

        .read-btn:hover {
            background: #3182ce;
        }

        .delete-btn {
            background: #e53e3e;
        }

        .delete-btn:hover {
            background: #c53030;
        }

        .unread-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #d98c2e;
            display: inline-block;
            margin-right: 6px;
            flex-shrink: 0;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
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

        .empty-state p {
            margin-bottom: 25px;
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
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .header-actions {
                width: 100%;
                flex-direction: column;
                gap: 8px;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
                padding: 10px;
            }

            .notification-item {
                padding: 12px;
                gap: 10px;
            }

            .notification-icon {
                width: 32px;
                height: 32px;
                font-size: 14px;
            }

            .notification-message {
                font-size: 12px;
            }

            .notification-meta {
                gap: 6px;
            }

            .notification-time {
                font-size: 10px;
            }

            .notification-type {
                font-size: 9px;
                padding: 2px 5px;
            }

            .notification-link {
                font-size: 10px;
            }

            .notification-actions {
                flex-direction: column;
                gap: 4px;
            }

            .notification-btn {
                width: 28px;
                height: 28px;
                font-size: 11px;
            }

            .unread-indicator {
                width: 6px;
                height: 6px;
                margin-right: 4px;
            }
        }

        @media (max-width: 480px) {
            .notification-item {
                flex-wrap: wrap;
            }

            .notification-content {
                width: calc(100% - 42px); /* Account for icon */
            }

            .notification-actions {
                flex-direction: row;
                width: 100%;
                margin-top: 8px;
                justify-content: flex-end;
            }

            .notification-btn {
                width: 36px;
                height: 36px;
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
                    <?php if($unread_count > 0): ?>
                        <span class="notification-badge"><?php echo $unread_count; ?></span>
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
                    <a href="admin_bookings.php">
                        <i class="fas fa-calendar-check"></i> Bookings
                    </a>
                </li>
                <li>
                    <a href="admin_users.php">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <li>
                    <a href="admin_notifications.php" class="active">
                        <i class="fas fa-bell"></i> Notifications
                        <?php if($unread_count > 0): ?>
                            <span class="badge"><?php echo $unread_count; ?></span>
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
                <h1 class="page-title">Notifications</h1>
                <div class="header-actions">
                    <?php if($unread_count > 0): ?>
                        <a href="?read_all=1" class="action-btn btn-primary" onclick="return confirm('Mark all notifications as read?')">
                            <i class="fas fa-check-double"></i> Mark All Read
                        </a>
                    <?php endif; ?>
                    <?php if($notifications && $notifications->num_rows > 0): ?>
                        <a href="?clear_all=1" class="action-btn btn-danger" onclick="return confirm('Delete all notifications? This cannot be undone.')">
                            <i class="fas fa-trash"></i> Clear All
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if(isset($_GET['msg'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php 
                    if($_GET['msg'] == 'deleted') echo "Notification deleted successfully!";
                    if($_GET['msg'] == 'cleared') echo "All notifications cleared!";
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="notifications-list">
                <?php if($notifications && $notifications->num_rows > 0): ?>
                    <?php while($notif = $notifications->fetch_assoc()): 
                        $icon_class = 'icon-system';
                        $icon = 'fa-bell';
                        
                        if($notif['type'] == 'package') {
                            $icon_class = 'icon-package';
                            $icon = 'fa-box';
                        } elseif($notif['type'] == 'destination') {
                            $icon_class = 'icon-destination';
                            $icon = 'fa-map-marker-alt';
                        } elseif($notif['type'] == 'booking') {
                            $icon_class = 'icon-booking';
                            $icon = 'fa-calendar-check';
                        } elseif($notif['type'] == 'user') {
                            $icon_class = 'icon-user';
                            $icon = 'fa-user';
                        } elseif($notif['type'] == 'payment') {
                            $icon_class = 'icon-booking';
                            $icon = 'fa-credit-card';
                        } elseif($notif['type'] == 'payment_verification') {
                            $icon_class = 'icon-booking';
                            $icon = 'fa-clock';
                        }
                    ?>
                    <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                        <div class="notification-icon <?php echo $icon_class; ?>">
                            <i class="fas <?php echo $icon; ?>"></i>
                        </div>
                        
                        <div class="notification-content">
                            <div class="notification-message">
                                <?php if(!$notif['is_read']): ?>
                                    <span class="unread-indicator"></span>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($notif['message']); ?>
                            </div>
                            <div class="notification-meta">
                                <span class="notification-time">
                                    <i class="far fa-clock"></i>
                                    <?php 
                                    $time = strtotime($notif['created_at']);
                                    $now = time();
                                    $diff = $now - $time;
                                    
                                    if($diff < 60) {
                                        echo 'Just now';
                                    } elseif($diff < 3600) {
                                        echo floor($diff/60) . ' min ago';
                                    } elseif($diff < 86400) {
                                        echo floor($diff/3600) . ' hr ago';
                                    } else {
                                        echo date('M d', $time);
                                    }
                                    ?>
                                </span>
                                <span class="notification-type"><?php echo ucfirst($notif['type']); ?></span>
                                <?php if($notif['link']): ?>
                                    <a href="<?php echo $notif['link']; ?>" class="notification-link">
                                        <i class="fas fa-external-link-alt"></i> View
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="notification-actions">
                            <?php if(!$notif['is_read']): ?>
                                <a href="?read=<?php echo $notif['id']; ?>" class="notification-btn read-btn" title="Mark as read">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                            <a href="?delete=<?php echo $notif['id']; ?>" class="notification-btn delete-btn" title="Delete" onclick="return confirm('Delete this notification?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h3>No Notifications</h3>
                        <p>You're all caught up! Check back later for updates.</p>
                    </div>
                <?php endif; ?>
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