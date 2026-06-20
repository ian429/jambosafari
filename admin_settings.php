<?php
// admin_settings.php - JamboSafaris System Settings
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Create settings table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'email', 'phone') DEFAULT 'text',
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Insert default settings if they don't exist
$default_settings = [
    ['site_name', 'JamboSafaris', 'text', 'Website name'],
    ['contact_email', 'info@jambosafaris.co.ke', 'email', 'Primary contact email'],
    ['contact_phone', '+254 700 123 456', 'phone', 'Contact phone number'],
    ['address', 'Diani Beach, Kwale County, Kenya', 'text', 'Business address'],
    ['currency', 'KES', 'text', 'Default currency'],
    ['deposit_percentage', '50', 'number', 'Required deposit percentage'],
    ['maintenance_mode', '0', 'boolean', 'Enable maintenance mode'],
    ['booking_min_days', '7', 'number', 'Minimum days in advance for booking'],
    ['max_people_per_booking', '10', 'number', 'Maximum people per booking'],
    ['facebook_url', '#', 'text', 'Facebook page URL'],
    ['instagram_url', '#', 'text', 'Instagram page URL'],
    ['twitter_url', '#', 'text', 'Twitter page URL'],
    ['youtube_url', '#', 'text', 'YouTube channel URL']
];

foreach($default_settings as $setting) {
    $check = $conn->prepare("SELECT id FROM settings WHERE setting_key = ?");
    $check->bind_param("s", $setting[0]);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows == 0) {
        $insert = $conn->prepare("INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES (?, ?, ?, ?)");
        $insert->bind_param("ssss", $setting[0], $setting[1], $setting[2], $setting[3]);
        $insert->execute();
        $insert->close();
    }
    $check->close();
}

$message = '';
$error = '';

// Handle settings update
if(isset($_POST['update_settings'])) {
    $settings = $_POST['settings'] ?? [];
    
    $conn->begin_transaction();
    
    try {
        foreach($settings as $key => $value) {
            // Sanitize based on setting type
            $type_result = $conn->query("SELECT setting_type FROM settings WHERE setting_key = '$key'");
            if($type_result && $type_result->num_rows > 0) {
                $type = $type_result->fetch_assoc()['setting_type'];
                
                if($type == 'boolean') {
                    $value = $value ? '1' : '0';
                } elseif($type == 'number') {
                    $value = floatval($value);
                }
            }
            
            $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->bind_param("ss", $value, $key);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->commit();
        $message = "Settings updated successfully!";
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error updating settings: " . $e->getMessage();
    }
}

// Handle system reset
if(isset($_POST['reset_system'])) {
    // Verify it's not an instant wipe - requires confirmation step
    if(!isset($_POST['confirm_reset']) || $_POST['confirm_reset'] !== 'yes') {
        $error = "Please confirm system reset by checking the confirmation box.";
    } else {
        // Double check with a second step - requires typing "RESET"
        if(!isset($_POST['reset_confirm_text']) || $_POST['reset_confirm_text'] !== 'RESET') {
            $error = "Please type 'RESET' in the confirmation field to proceed.";
        } else {
            // Begin transaction
            $conn->begin_transaction();
            
            try {
                // Get current admin IDs to preserve
                $admins = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                $admin_ids = [];
                while($admin = $admins->fetch_assoc()) {
                    $admin_ids[] = $admin['id'];
                }
                
                // If no admins found, preserve current user as admin
                if(empty($admin_ids)) {
                    $admin_ids[] = $_SESSION['user_id'];
                }
                
                $admin_list = implode(',', $admin_ids);
                
                // Delete all bookings (these are dependent on users and packages)
                $conn->query("DELETE FROM bookings");
                
                // Delete all packages (but keep images? we'll keep images for now)
                $conn->query("DELETE FROM packages");
                
                // Delete all destinations
                $conn->query("DELETE FROM destinations");
                
                // Delete all regular users (non-admins)
                $conn->query("DELETE FROM users WHERE role != 'admin'");
                
                // Reset auto-increment counters
                $conn->query("ALTER TABLE bookings AUTO_INCREMENT = 1");
                $conn->query("ALTER TABLE packages AUTO_INCREMENT = 1");
                $conn->query("ALTER TABLE destinations AUTO_INCREMENT = 1");
                $conn->query("ALTER TABLE users AUTO_INCREMENT = " . (max($admin_ids) + 1));
                
                // Add notification about system reset
                $notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
                $notif_type = 'system';
                $notif_message = "System was reset by administrator. All non-admin data cleared.";
                $notif_link = 'admin_dashboard.php';
                $notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
                $notif_stmt->execute();
                $notif_stmt->close();
                
                // Commit transaction
                $conn->commit();
                
                $message = "System reset successfully! All non-admin data has been cleared.";
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Error during system reset: " . $e->getMessage();
            }
        }
    }
}

// Get all settings
$settings_result = $conn->query("SELECT * FROM settings ORDER BY id");
$settings = [];
while($row = $settings_result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row;
}

// Get system statistics
$total_packages = $conn->query("SELECT COUNT(*) as count FROM packages")->fetch_assoc()['count'];
$total_destinations = $conn->query("SELECT COUNT(*) as count FROM destinations")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_admins = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];

// Get database size (approximate)
$db_size = $conn->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb FROM information_schema.tables WHERE table_schema = DATABASE()")->fetch_assoc()['size_mb'] ?? 0;

// Get unread notifications count for header
$unread_notifications = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
if($result) {
    $unread_notifications = $result->fetch_assoc()['count'];
}

// Check if maintenance mode is enabled
$maintenance_mode = isset($settings['maintenance_mode']) ? $settings['maintenance_mode']['setting_value'] == '1' : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>System Settings - JamboSafaris</title>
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
        }

        /* Settings Sections */
        .settings-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        .settings-section h2 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }

        .settings-section h2 i {
            color: #d98c2e;
            font-size: 20px;
        }

        .settings-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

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

        .form-group label .description {
            font-weight: 400;
            color: #718096;
            font-size: 12px;
            margin-left: 5px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #d98c2e;
        }

        .form-group input[type="email"] {
            font-family: monospace;
        }

        .form-group input[type="tel"] {
            font-family: monospace;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 15px 0;
        }

        .checkbox-group input {
            width: auto;
        }

        /* Toggle Switch for Maintenance Mode */
        .toggle-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 20px 0;
            padding: 15px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 30px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .3s;
            border-radius: 30px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 24px;
            width: 24px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background-color: #d98c2e;
        }

        input:checked + .toggle-slider:before {
            transform: translateX(30px);
        }

        .toggle-label {
            font-size: 16px;
            font-weight: 600;
            color: #1e3c3f;
        }

        .toggle-description {
            font-size: 13px;
            color: #718096;
            margin-top: 2px;
        }

        .maintenance-warning {
            background: #fee2e2;
            border: 1px solid #f87171;
            border-radius: 8px;
            padding: 12px 15px;
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #991b1b;
            font-size: 14px;
        }

        .maintenance-warning i {
            font-size: 18px;
        }

        /* Info Item */
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .info-item label {
            font-size: 13px;
            color: #718096;
            font-weight: 500;
        }

        .info-item .value {
            font-size: 16px;
            font-weight: 600;
            color: #1e3c3f;
        }

        /* Danger Zone */
        .danger-zone {
            background: #fff5f5;
            border: 2px solid #fc8181;
            border-radius: 12px;
            padding: 25px;
            margin-top: 30px;
        }

        .danger-zone h3 {
            color: #c53030;
            font-size: 18px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .danger-zone h3 i {
            color: #c53030;
        }

        .danger-zone p {
            color: #4a5568;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .reset-confirmation {
            background: #fed7d7;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .reset-confirmation .warning-text {
            color: #c53030;
            font-weight: 600;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .reset-confirmation .warning-text i {
            font-size: 18px;
        }

        .reset-confirmation ul {
            margin-left: 30px;
            margin-bottom: 20px;
            color: #4a5568;
        }

        .reset-confirmation .form-group {
            margin-bottom: 15px;
        }

        .reset-confirmation .form-group:last-child {
            margin-bottom: 0;
        }

        .reset-confirmation input[type="text"] {
            background: white;
            border-color: #fc8181;
        }

        .reset-confirmation input[type="text"]:focus {
            border-color: #c53030;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        .btn-secondary {
            background: #718096;
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5568;
        }

        .btn-success {
            background: #38a169;
            color: white;
        }

        .btn-success:hover {
            background: #2f855a;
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

        .alert i {
            font-size: 18px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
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
            
            .settings-grid {
                grid-template-columns: repeat(3, 1fr);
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
            
            .settings-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .reset-confirmation {
                padding: 15px;
            }

            .form-actions {
                flex-direction: column;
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
                    <a href="admin_settings.php" class="active">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <h1 class="page-title">System Settings</h1>
            
            <?php if($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- System Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Packages</h3>
                    <div class="number"><?php echo $total_packages; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Destinations</h3>
                    <div class="number"><?php echo $total_destinations; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <div class="number"><?php echo $total_users; ?></div>
                    <div class="sub-text"><?php echo $total_admins; ?> admins</div>
                </div>
                <div class="stat-card">
                    <h3>Total Bookings</h3>
                    <div class="number"><?php echo $total_bookings; ?></div>
                    <div class="sub-text">Database: ~<?php echo $db_size; ?> MB</div>
                </div>
            </div>
            
            <!-- General Settings Form -->
            <form method="POST">
                <div class="settings-section">
                    <h2><i class="fas fa-sliders-h"></i> General Settings</h2>
                    
                    <div class="settings-grid">
                        <!-- Site Name -->
                        <div class="form-group">
                            <label>Site Name <span class="description">- Website name</span></label>
                            <input type="text" name="settings[site_name]" value="<?php echo htmlspecialchars($settings['site_name']['setting_value'] ?? 'JamboSafaris'); ?>" required>
                        </div>
                        
                        <!-- Contact Email -->
                        <div class="form-group">
                            <label>Contact Email <span class="description">- Primary email</span></label>
                            <input type="email" name="settings[contact_email]" value="<?php echo htmlspecialchars($settings['contact_email']['setting_value'] ?? 'info@jambosafaris.co.ke'); ?>" required>
                        </div>
                        
                        <!-- Contact Phone -->
                        <div class="form-group">
                            <label>Contact Phone <span class="description">- Phone number</span></label>
                            <input type="tel" name="settings[contact_phone]" value="<?php echo htmlspecialchars($settings['contact_phone']['setting_value'] ?? '+254 700 123 456'); ?>" required>
                        </div>
                        
                        <!-- Address -->
                        <div class="form-group">
                            <label>Address <span class="description">- Business address</span></label>
                            <input type="text" name="settings[address]" value="<?php echo htmlspecialchars($settings['address']['setting_value'] ?? 'Diani Beach, Kwale County, Kenya'); ?>" required>
                        </div>
                        
                        <!-- Currency -->
                        <div class="form-group">
                            <label>Currency <span class="description">- Default currency</span></label>
                            <input type="text" name="settings[currency]" value="<?php echo htmlspecialchars($settings['currency']['setting_value'] ?? 'KES'); ?>" required>
                        </div>
                        
                        <!-- Deposit Percentage -->
                        <div class="form-group">
                            <label>Deposit Percentage <span class="description">- Required deposit %</span></label>
                            <input type="number" name="settings[deposit_percentage]" min="1" max="100" value="<?php echo htmlspecialchars($settings['deposit_percentage']['setting_value'] ?? '50'); ?>" required>
                        </div>
                        
                        <!-- Min Booking Days -->
                        <div class="form-group">
                            <label>Min Booking Days <span class="description">- Days in advance</span></label>
                            <input type="number" name="settings[booking_min_days]" min="0" max="365" value="<?php echo htmlspecialchars($settings['booking_min_days']['setting_value'] ?? '7'); ?>" required>
                        </div>
                        
                        <!-- Max People Per Booking -->
                        <div class="form-group">
                            <label>Max People <span class="description">- Per booking</span></label>
                            <input type="number" name="settings[max_people_per_booking]" min="1" max="50" value="<?php echo htmlspecialchars($settings['max_people_per_booking']['setting_value'] ?? '10'); ?>" required>
                        </div>
                    </div>

                    <!-- Social Media Links -->
                    <h3 style="margin: 30px 0 20px; font-size: 16px; color: #1e3c3f;">Social Media Links</h3>
                    
                    <div class="settings-grid">
                        <!-- Facebook -->
                        <div class="form-group">
                            <label>Facebook URL</label>
                            <input type="url" name="settings[facebook_url]" value="<?php echo htmlspecialchars($settings['facebook_url']['setting_value'] ?? '#'); ?>" placeholder="https://facebook.com/...">
                        </div>
                        
                        <!-- Instagram -->
                        <div class="form-group">
                            <label>Instagram URL</label>
                            <input type="url" name="settings[instagram_url]" value="<?php echo htmlspecialchars($settings['instagram_url']['setting_value'] ?? '#'); ?>" placeholder="https://instagram.com/...">
                        </div>
                        
                        <!-- Twitter -->
                        <div class="form-group">
                            <label>Twitter URL</label>
                            <input type="url" name="settings[twitter_url]" value="<?php echo htmlspecialchars($settings['twitter_url']['setting_value'] ?? '#'); ?>" placeholder="https://twitter.com/...">
                        </div>
                        
                        <!-- YouTube -->
                        <div class="form-group">
                            <label>YouTube URL</label>
                            <input type="url" name="settings[youtube_url]" value="<?php echo htmlspecialchars($settings['youtube_url']['setting_value'] ?? '#'); ?>" placeholder="https://youtube.com/...">
                        </div>
                    </div>

                    <!-- Maintenance Mode Toggle -->
                    <div class="toggle-wrapper">
                        <label class="toggle-switch">
                            <input type="hidden" name="settings[maintenance_mode]" value="0">
                            <input type="checkbox" name="settings[maintenance_mode]" value="1" <?php echo $maintenance_mode ? 'checked' : ''; ?> onchange="toggleMaintenanceWarning(this)">
                            <span class="toggle-slider"></span>
                        </label>
                        <div>
                            <div class="toggle-label">Maintenance Mode</div>
                            <div class="toggle-description">When enabled, the website will be inaccessible to regular users. Admins can still access the admin panel.</div>
                        </div>
                    </div>
                    
                    <!-- Maintenance Mode Warning (shown when enabled) -->
                    <div id="maintenanceWarning" class="maintenance-warning" style="<?php echo $maintenance_mode ? 'display: flex;' : 'display: none;'; ?>">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><strong>Warning:</strong> Maintenance mode is enabled. The public website will show a maintenance message. Only admins can access the site.</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_settings" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                    </div>
                </div>
            </form>
            
            <!-- Danger Zone - System Reset -->
            <div class="danger-zone">
                <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
                <p>These actions are irreversible. Please proceed with caution.</p>
                
                <form method="POST" onsubmit="return validateResetForm()">
                    <div class="reset-confirmation">
                        <div class="warning-text">
                            <i class="fas fa-skull-crosswind"></i>
                            <strong>Warning: This will permanently delete:</strong>
                        </div>
                        <ul>
                            <li>All packages and their gallery images</li>
                            <li>All destinations and their images</li>
                            <li>All bookings and transaction records</li>
                            <li>All regular user accounts (non-admins)</li>
                        </ul>
                        <p style="font-weight: 600; color: #c53030;">Admin accounts will be preserved. This action cannot be undone!</p>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="confirm_reset" value="yes" id="confirmReset">
                                <span style="margin-left: 8px;">I understand that this action is irreversible</span>
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>Type <strong style="color: #c53030;">RESET</strong> to confirm:</label>
                            <input type="text" name="reset_confirm_text" id="resetConfirmText" placeholder="RESET">
                        </div>
                    </div>
                    
                    <button type="submit" name="reset_system" class="btn btn-danger" id="resetBtn">
                        <i class="fas fa-radiation"></i> Reset System (Preserve Admins)
                    </button>
                </form>
            </div>
            
            <!-- System Information -->
            <div class="settings-section">
                <h2><i class="fas fa-info-circle"></i> System Information</h2>
                
                <div class="settings-grid">
                    <div class="info-item">
                        <label>PHP Version</label>
                        <div class="value"><?php echo phpversion(); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <label>Database</label>
                        <div class="value">MySQL/MariaDB</div>
                    </div>
                    
                    <div class="info-item">
                        <label>Server</label>
                        <div class="value"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Localhost'; ?></div>
                    </div>
                    
                    <div class="info-item">
                        <label>Last Reset</label>
                        <div class="value">Never</div>
                    </div>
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

        // Toggle maintenance warning
        function toggleMaintenanceWarning(checkbox) {
            const warning = document.getElementById('maintenanceWarning');
            if (checkbox.checked) {
                warning.style.display = 'flex';
            } else {
                warning.style.display = 'none';
            }
        }

        // Validate reset form
        function validateResetForm() {
            const confirmCheck = document.getElementById('confirmReset');
            const confirmText = document.getElementById('resetConfirmText');
            
            if (!confirmCheck.checked) {
                alert('Please confirm that you understand this action is irreversible.');
                return false;
            }
            
            if (confirmText.value !== 'RESET') {
                alert('Please type "RESET" in the confirmation field.');
                return false;
            }
            
            return confirm('⚠️ FINAL WARNING: This will permanently delete all packages, destinations, bookings, and regular users. Admin accounts will be preserved. Are you absolutely sure?');
        }
    </script>
</body>
</html>