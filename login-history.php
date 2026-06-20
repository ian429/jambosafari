<?php
// login-history.php - JamboSafaris Login History Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = false;

// Check if user is admin
if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $is_admin = true;
}

// Create login_history table if it doesn't exist
$conn->query("
    CREATE TABLE IF NOT EXISTS login_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        device_type VARCHAR(50),
        browser VARCHAR(50),
        operating_system VARCHAR(50),
        location VARCHAR(100),
        status ENUM('success', 'failed') DEFAULT 'success',
        INDEX idx_user_id (user_id),
        INDEX idx_login_time (login_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// Clear history if requested
if(isset($_POST['clear_history']) && $is_admin) {
    $user_id_to_clear = isset($_POST['user_id']) ? intval($_POST['user_id']) : $user_id;
    $stmt = $conn->prepare("DELETE FROM login_history WHERE user_id = ?");
    $stmt->bind_param("i", $user_id_to_clear);
    if($stmt->execute()) {
        $success = "Login history cleared successfully.";
    } else {
        $error = "Failed to clear login history.";
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter by user (admin only)
$user_filter = isset($_GET['user_id']) ? intval($_GET['user_id']) : $user_id;
if(!$is_admin) {
    $user_filter = $user_id; // Non-admins can only see their own history
}

// Get total records for pagination
$total_result = $conn->prepare("SELECT COUNT(*) as count FROM login_history WHERE user_id = ?");
$total_result->bind_param("i", $user_filter);
$total_result->execute();
$total_row = $total_result->get_result()->fetch_assoc();
$total_logins = $total_row['count'];
$total_pages = ceil($total_logins / $limit);

// Fetch login history
$stmt = $conn->prepare("
    SELECT lh.*, u.full_name, u.email 
    FROM login_history lh
    JOIN users u ON lh.user_id = u.id
    WHERE lh.user_id = ?
    ORDER BY lh.login_time DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("iii", $user_filter, $limit, $offset);
$stmt->execute();
$login_history = $stmt->get_result();

// Get login statistics
$stats = [];
$stats_query = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT DATE(login_time)) as days_active,
        MAX(login_time) as last_login,
        MIN(login_time) as first_login,
        COUNT(DISTINCT ip_address) as unique_ips,
        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
    FROM login_history 
    WHERE user_id = ?
");
$stats_query->bind_param("i", $user_filter);
$stats_query->execute();
$stats = $stats_query->get_result()->fetch_assoc();

// Get users list for admin filter
$users = [];
if($is_admin) {
    $users_result = $conn->query("SELECT id, full_name, email FROM users ORDER BY full_name");
    while($row = $users_result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Get current user info
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Login History - JamboSafaris</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        h1, h2, h3 {
            font-family: 'Playfair Display', serif;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        @media (max-width: 768px) {
            .navbar .container {
                padding: 0 16px;
            }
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
            font-weight: 800;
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
            font-size: 15px;
        }

        .nav-links a:hover {
            color: #d98c2e;
        }

        .btn {
            padding: 8px 18px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 14px;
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

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 40px 20px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-title {
            font-size: 32px;
            color: #1e3c3f;
        }

        .page-title i {
            color: #d98c2e;
            margin-right: 10px;
        }

        .user-info-bar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            background: #d98c2e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            font-weight: 600;
        }

        .user-details h2 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 5px;
        }

        .user-details p {
            color: #718096;
            font-size: 14px;
        }

        .user-details p i {
            color: #d98c2e;
            width: 20px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            text-align: center;
        }

        .stat-card .stat-icon {
            width: 50px;
            height: 50px;
            background: #fef3c7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            color: #d98c2e;
            font-size: 22px;
        }

        .stat-card .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .stat-card .stat-label {
            color: #718096;
            font-size: 13px;
            margin-top: 5px;
        }

        /* Filters */
        .filters {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .filter-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 8px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
            min-width: 200px;
        }

        .filter-select:focus {
            outline: none;
            border-color: #d98c2e;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            padding: 8px 15px;
            border-radius: 8px;
        }

        .search-box i {
            color: #a0aec0;
        }

        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            font-size: 13px;
            width: 200px;
        }

        /* Table */
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            overflow-x: auto;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        th {
            text-align: left;
            padding: 15px 12px;
            background: #f8fafc;
            color: #1e3c3f;
            font-weight: 600;
            font-size: 13px;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 15px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-success {
            background: #dcfce7;
            color: #166534;
        }

        .status-failed {
            background: #fee2e2;
            color: #991b1b;
        }

        .device-info {
            display: flex;
            flex-direction: column;
        }

        .device-type {
            font-weight: 600;
            color: #1e3c3f;
        }

        .browser {
            font-size: 11px;
            color: #718096;
        }

        .ip-address {
            font-family: monospace;
            background: #f8fafc;
            padding: 3px 6px;
            border-radius: 4px;
            font-size: 12px;
        }

        .location {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .location i {
            color: #d98c2e;
            font-size: 12px;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .page-link {
            min-width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: white;
            color: #1e3c3f;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 13px;
            padding: 0 8px;
        }

        .page-link:hover,
        .page-link.active {
            background: #d98c2e;
            color: white;
        }

        .page-link.disabled {
            opacity: 0.5;
            pointer-events: none;
        }

        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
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

        /* Empty state */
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

        /* Mobile responsive */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .mobile-menu-btn {
                display: flex;
            }

            .page-title {
                font-size: 28px;
            }

            .user-info-bar {
                flex-direction: column;
                text-align: center;
            }

            .stats-grid {
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card .stat-value {
                font-size: 22px;
            }

            .filters {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-group {
                flex-direction: column;
            }

            .filter-select {
                width: 100%;
            }

            .search-box {
                width: 100%;
            }

            .search-box input {
                width: 100%;
            }

            .table-container {
                padding: 10px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .logo-image {
                height: 40px;
            }

            .logo-text {
                font-size: 20px;
            }

            .page-title {
                font-size: 24px;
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
                <?php if($is_admin): ?>
                    <a href="admin_dashboard.php" class="btn btn-primary">Dashboard</a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn btn-primary">Dashboard</a>
                <?php endif; ?>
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
            <?php if($is_admin): ?>
                <a href="admin_dashboard.php">Dashboard</a>
            <?php else: ?>
                <a href="dashboard.php">Dashboard</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-history"></i> Login History
            </h1>
            <?php if($is_admin && $user_filter != $user_id): ?>
                <a href="login-history.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to My History
                </a>
            <?php endif; ?>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- User Info Bar -->
        <div class="user-info-bar">
            <div class="user-avatar">
                <?php 
                if($user_filter == $user_id) {
                    echo strtoupper(substr($user['full_name'], 0, 1));
                } else {
                    foreach($users as $u) {
                        if($u['id'] == $user_filter) {
                            echo strtoupper(substr($u['full_name'], 0, 1));
                            break;
                        }
                    }
                }
                ?>
            </div>
            <div class="user-details">
                <h2>
                    <?php 
                    if($user_filter == $user_id) {
                        echo htmlspecialchars($user['full_name']) . " (You)";
                    } else {
                        foreach($users as $u) {
                            if($u['id'] == $user_filter) {
                                echo htmlspecialchars($u['full_name']);
                                break;
                            }
                        }
                    }
                    ?>
                </h2>
                <p>
                    <i class="fas fa-envelope"></i> 
                    <?php 
                    if($user_filter == $user_id) {
                        echo htmlspecialchars($user['email']);
                    } else {
                        foreach($users as $u) {
                            if($u['id'] == $user_filter) {
                                echo htmlspecialchars($u['email']);
                                break;
                            }
                        }
                    }
                    ?>
                </p>
            </div>
            <div style="margin-left: auto; display: flex; gap: 10px;">
                <?php if($is_admin && $user_filter != $user_id): ?>
                    <form method="POST" onsubmit="return confirm('Clear login history for this user?')">
                        <input type="hidden" name="user_id" value="<?php echo $user_filter; ?>">
                        <button type="submit" name="clear_history" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Clear History
                        </button>
                    </form>
                <?php elseif($total_logins > 0): ?>
                    <form method="POST" onsubmit="return confirm('Clear your login history?')">
                        <button type="submit" name="clear_history" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Clear My History
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total'] ?? 0); ?></div>
                <div class="stat-label">Total Logins</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['days_active'] ?? 0); ?></div>
                <div class="stat-label">Active Days</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-network-wired"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['unique_ips'] ?? 0); ?></div>
                <div class="stat-label">Unique IPs</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value"><?php echo $stats['first_login'] ? date('M j', strtotime($stats['first_login'])) : 'N/A'; ?></div>
                <div class="stat-label">First Login</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <div class="filter-group">
                <?php if($is_admin): ?>
                    <select class="filter-select" onchange="window.location.href='?user_id='+this.value">
                        <option value="">Select User</option>
                        <?php foreach($users as $u): ?>
                            <option value="<?php echo $u['id']; ?>" <?php echo $user_filter == $u['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['full_name']) . ' (' . htmlspecialchars($u['email']) . ')'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                
                <select class="filter-select" id="statusFilter">
                    <option value="all">All Status</option>
                    <option value="success">Success Only</option>
                    <option value="failed">Failed Only</option>
                </select>
            </div>
            
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search by IP or device...">
            </div>
        </div>

        <!-- Login History Table -->
        <div class="table-container">
            <?php if($login_history && $login_history->num_rows > 0): ?>
                <table id="loginTable">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th>IP Address</th>
                            <th>Device</th>
                            <th>Location</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($login = $login_history->fetch_assoc()): 
                            $login_time = strtotime($login['login_time']);
                            $time_diff = time() - $login_time;
                            
                            if($time_diff < 60) {
                                $time_ago = 'Just now';
                            } elseif($time_diff < 3600) {
                                $time_ago = floor($time_diff/60) . ' min ago';
                            } elseif($time_diff < 86400) {
                                $time_ago = floor($time_diff/3600) . ' hr ago';
                            } else {
                                $time_ago = date('M j, Y', $login_time);
                            }
                        ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600;"><?php echo date('M j, Y', $login_time); ?></div>
                                <div style="font-size: 11px; color: #718096;">
                                    <?php echo date('h:i A', $login_time); ?>
                                    <span style="margin-left: 5px;">(<?php echo $time_ago; ?>)</span>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $login['status']; ?>">
                                    <i class="fas fa-<?php echo $login['status'] == 'success' ? 'check-circle' : 'times-circle'; ?>"></i>
                                    <?php echo ucfirst($login['status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="ip-address"><?php echo $login['ip_address']; ?></span>
                            </td>
                            <td>
                                <div class="device-info">
                                    <span class="device-type">
                                        <i class="fas fa-<?php 
                                            echo $login['device_type'] == 'Mobile' ? 'mobile-alt' : 
                                                ($login['device_type'] == 'Tablet' ? 'tablet-alt' : 'desktop'); 
                                        ?>"></i>
                                        <?php echo $login['device_type'] ?? 'Unknown'; ?>
                                    </span>
                                    <span class="browser">
                                        <?php 
                                        echo $login['browser'] ?? 'Unknown';
                                        if($login['operating_system']) {
                                            echo ' on ' . $login['operating_system'];
                                        }
                                        ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <?php if($login['location']): ?>
                                    <div class="location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($login['location']); ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #a0aec0;">Unknown</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-history"></i>
                    <h3>No Login History</h3>
                    <p>No login records found for this user.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
            <div class="pagination">
                <a href="?page=1<?php echo $user_filter != $user_id ? '&user_id='.$user_filter : ''; ?>" class="page-link <?php echo $page == 1 ? 'disabled' : ''; ?>">
                    <i class="fas fa-angle-double-left"></i>
                </a>
                <a href="?page=<?php echo $page-1; ?><?php echo $user_filter != $user_id ? '&user_id='.$user_filter : ''; ?>" class="page-link <?php echo $page == 1 ? 'disabled' : ''; ?>">
                    <i class="fas fa-angle-left"></i>
                </a>
                
                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                for($i = $start; $i <= $end; $i++):
                ?>
                <a href="?page=<?php echo $i; ?><?php echo $user_filter != $user_id ? '&user_id='.$user_filter : ''; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <a href="?page=<?php echo $page+1; ?><?php echo $user_filter != $user_id ? '&user_id='.$user_filter : ''; ?>" class="page-link <?php echo $page == $total_pages ? 'disabled' : ''; ?>">
                    <i class="fas fa-angle-right"></i>
                </a>
                <a href="?page=<?php echo $total_pages; ?><?php echo $user_filter != $user_id ? '&user_id='.$user_filter : ''; ?>" class="page-link <?php echo $page == $total_pages ? 'disabled' : ''; ?>">
                    <i class="fas fa-angle-double-right"></i>
                </a>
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

        // Filter by status
        document.getElementById('statusFilter').addEventListener('change', function() {
            const status = this.value;
            const rows = document.querySelectorAll('#loginTable tbody tr');
            
            rows.forEach(row => {
                const statusCell = row.querySelector('td:nth-child(2) .status-badge');
                if(status === 'all' || statusCell.classList.contains('status-' + status)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#loginTable tbody tr');
            
            rows.forEach(row => {
                const ip = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
                const device = row.querySelector('td:nth-child(4)').textContent.toLowerCase();
                const location = row.querySelector('td:nth-child(5)').textContent.toLowerCase();
                
                if(ip.includes(searchTerm) || device.includes(searchTerm) || location.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>