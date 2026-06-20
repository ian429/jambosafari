<?php
// admin_users.php - JamboSafaris User Management
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle user role update
if(isset($_POST['update_role'])) {
    $user_id = intval($_POST['user_id']);
    $new_role = $_POST['role'];
    
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->bind_param("si", $new_role, $user_id);
    
    if($stmt->execute()) {
        // Add notification
        $notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
        $notif_type = 'user';
        $notif_message = "User #{$user_id} role updated to {$new_role}";
        $notif_link = 'admin_users.php';
        $notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
        $notif_stmt->execute();
        $notif_stmt->close();
        
        header("Location: admin_users.php?msg=role_updated");
        exit();
    }
}

// Handle user delete
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if trying to delete own account
    if($id == $_SESSION['user_id']) {
        header("Location: admin_users.php?msg=cannot_delete_self");
        exit();
    }
    
    // Get user details for notification
    $user = $conn->query("SELECT * FROM users WHERE id = $id")->fetch_assoc();
    
    if($user) {
        // Check if user has bookings
        $bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE user_id = $id")->fetch_assoc()['count'];
        
        if($bookings > 0) {
            header("Location: admin_users.php?msg=has_bookings");
            exit();
        } else {
            $conn->query("DELETE FROM users WHERE id = $id");
            
            // Add notification
            $notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
            $notif_type = 'user';
            $notif_message = "User {$user['full_name']} was deleted";
            $notif_link = 'admin_users.php';
            $notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
            $notif_stmt->execute();
            $notif_stmt->close();
        }
    }
    
    header("Location: admin_users.php?msg=deleted");
    exit();
}

// Get filter parameters
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];
$types = "";

if(!empty($role_filter)) {
    $query .= " AND role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

if(!empty($search)) {
    $query .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result();

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_admins = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
$total_locals = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_local = 1")->fetch_assoc()['count'];
$new_today = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

// Get unread notifications count for header
$unread_notifications = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
if($result) {
    $unread_notifications = $result->fetch_assoc()['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Manage Users - JamboSafaris</title>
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

        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-group label {
            font-size: 13px;
            color: #4a5568;
            font-weight: 500;
        }

        .filter-group input,
        .filter-group select {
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
            white-space: nowrap;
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

        .alert i {
            font-size: 18px;
        }

        /* Users Table - Scrollable on mobile */
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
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
            min-width: 1000px;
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
            vertical-align: middle;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            color: #1e3c3f;
        }

        .user-email {
            font-size: 12px;
            color: #718096;
        }

        .role-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .role-admin {
            background: #fef3c7;
            color: #92400e;
        }

        .role-user {
            background: #e2e8f0;
            color: #1e293b;
        }

        .local-badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            background: #dbeafe;
            color: #1e40af;
            display: inline-block;
            white-space: nowrap;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 6px 10px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border: none;
            cursor: pointer;
        }

        .edit-btn {
            background: #4299e1;
            color: white;
        }

        .edit-btn:hover {
            background: #3182ce;
        }

        .delete-btn {
            background: #e53e3e;
            color: white;
        }

        .delete-btn:hover {
            background: #c53030;
        }

        .view-btn {
            background: #38a169;
            color: white;
        }

        .view-btn:hover {
            background: #2f855a;
        }

        .role-form {
            display: flex;
            gap: 5px;
        }

        .role-select {
            padding: 5px;
            border: 2px solid #e2e8f0;
            border-radius: 4px;
            font-size: 11px;
            font-family: 'Montserrat', sans-serif;
        }

        .update-btn {
            padding: 5px 8px;
            background: #d98c2e;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 11px;
            cursor: pointer;
            white-space: nowrap;
        }

        .update-btn:hover {
            background: #b37326;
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
            
            .table-wrapper {
                margin: 0 -5px;
                width: calc(100% + 10px);
                padding: 0 5px;
            }
            
            th, td {
                padding: 10px 8px;
                font-size: 12px;
            }
            
            .role-form {
                flex-direction: column;
                gap: 3px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }
            
            .action-btn, .update-btn {
                width: 100%;
                justify-content: center;
            }
            
            .role-select {
                width: 100%;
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
                    <a href="admin_bookings.php">
                        <i class="fas fa-calendar-check"></i> Bookings
                        <?php 
                        $pending_count = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'")->fetch_assoc()['count'];
                        if($pending_count > 0): 
                        ?>
                            <span class="badge"><?php echo $pending_count; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="admin_users.php" class="active">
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
            <h1 class="page-title">Manage Users</h1>
            
            <?php if(isset($_GET['msg'])): ?>
                <?php if($_GET['msg'] == 'role_updated'): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> User role updated successfully!
                    </div>
                <?php elseif($_GET['msg'] == 'deleted'): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> User deleted successfully!
                    </div>
                <?php elseif($_GET['msg'] == 'cannot_delete_self'): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> You cannot delete your own account!
                    </div>
                <?php elseif($_GET['msg'] == 'has_bookings'): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> Cannot delete user with existing bookings.
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <!-- Statistics Cards - 2 per row on mobile, 4 on desktop -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <div class="number"><?php echo $total_users; ?></div>
                    <div class="sub-text">Registered accounts</div>
                </div>
                <div class="stat-card">
                    <h3>Admins</h3>
                    <div class="number"><?php echo $total_admins; ?></div>
                    <div class="sub-text">Administrators</div>
                </div>
                <div class="stat-card">
                    <h3>Local Residents</h3>
                    <div class="number"><?php echo $total_locals; ?></div>
                    <div class="sub-text">Kenyan residents</div>
                </div>
                <div class="stat-card">
                    <h3>New Today</h3>
                    <div class="number"><?php echo $new_today; ?></div>
                    <div class="sub-text">Joined in last 24h</div>
                </div>
            </div>
            
            <!-- Filter Bar -->
            <div class="filter-bar">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Search by name, email or phone..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Role</label>
                        <select name="role">
                            <option value="">All Roles</option>
                            <option value="user" <?php echo $role_filter == 'user' ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="filter-btn">Apply Filters</button>
                        <a href="admin_users.php" class="reset-btn">Reset</a>
                    </div>
                </form>
            </div>
            
            <!-- Users Table - Scrollable on mobile -->
            <div class="table-container">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Contact</th>
                                <th>Location</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($users && $users->num_rows > 0): ?>
                                <?php while($user = $users->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $user['id']; ?></td>
                                    <td>
                                        <div class="user-info">
                                            <span class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                            <span class="user-email"><?php echo $user['username'] ? '@'.$user['username'] : ''; ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <span><?php echo $user['email']; ?></span>
                                            <?php if($user['phone']): ?>
                                                <span class="user-email"><?php echo $user['phone']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo $user['country'] ?? 'Not specified'; ?>
                                        <?php if($user['is_local']): ?>
                                            <div><span class="local-badge">🇰🇪 Kenyan Resident</span></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($user['id'] == $_SESSION['user_id']): ?>
                                            <span class="local-badge" style="background: #e2e8f0; color: #1e293b;">Current User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <!-- Role Update Form -->
                                            <form method="POST" class="role-form" onsubmit="return confirm('Change user role?')">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <select name="role" class="role-select">
                                                    <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                </select>
                                                <button type="submit" name="update_role" class="update-btn">Update</button>
                                            </form>
                                            
                                            <!-- View Button -->
                                            <a href="admin_view_user.php?id=<?php echo $user['id']; ?>" class="action-btn view-btn" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <!-- Delete Button (except self) -->
                                            <?php if($user['id'] != $_SESSION['user_id']): ?>
                                                <a href="?delete=<?php echo $user['id']; ?>" class="action-btn delete-btn" title="Delete" onclick="return confirm('Are you sure you want to delete this user?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty-message">No users found</td>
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