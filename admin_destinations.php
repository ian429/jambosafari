<?php
// admin_destinations.php - JamboSafaris Destination Management
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle delete
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get destination image before deleting
    $dest = $conn->query("SELECT * FROM destinations WHERE id = $id")->fetch_assoc();
    
    if($dest) {
        // Delete image file
        if(file_exists($dest['image'])) {
            unlink($dest['image']);
        }
        
        // Delete from database
        $conn->query("DELETE FROM destinations WHERE id = $id");
        
        // Add notification using prepared statement to avoid SQL errors with special characters
        $notif = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
        $type = 'destination';
        $message = "Destination '" . $dest['name'] . "' was deleted";
        $link = 'admin_destinations.php';
        $notif->bind_param("sss", $type, $message, $link);
        $notif->execute();
        $notif->close();
    }
    
    header("Location: admin_destinations.php?msg=deleted");
    exit();
}

// Get all destinations
$destinations = $conn->query("SELECT * FROM destinations ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Manage Destinations - JamboSafaris</title>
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

        .add-btn {
            padding: 10px 20px;
            background: #d98c2e;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .add-btn:hover {
            background: #b37326;
        }

        .add-btn i {
            font-size: 16px;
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

        /* Destinations Grid */
        .destinations-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .destination-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .destination-card:hover {
            transform: translateY(-5px);
        }

        .destination-image {
            height: 200px;
            position: relative;
            overflow: hidden;
        }

        .destination-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .destination-card:hover .destination-image img {
            transform: scale(1.1);
        }

        .destination-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #d98c2e;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 2;
        }

        .destination-content {
            padding: 20px;
        }

        .destination-name {
            font-size: 18px;
            font-weight: 700;
            color: #1e3c3f;
            margin-bottom: 8px;
            font-family: 'Playfair Display', serif;
        }

        .destination-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 12px;
        }

        .destination-meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            color: #4a5568;
        }

        .destination-meta-item i {
            color: #d98c2e;
            width: 16px;
        }

        .destination-description {
            color: #4a5568;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .destination-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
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
            flex: 1;
            justify-content: center;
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

        .popular-badge {
            display: inline-block;
            padding: 4px 10px;
            background: #fef3c7;
            color: #92400e;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            margin-right: 8px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
            color: #718096;
            grid-column: 1/-1;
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

        @media (max-width: 1024px) {
            .destinations-grid {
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
            
            .destinations-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .destination-image {
                height: 180px;
            }
            
            .destination-actions {
                flex-direction: column;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .add-btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .destination-meta {
                flex-direction: column;
                gap: 8px;
            }
            
            .action-btn {
                width: 100%;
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
                <?php
                $unread_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")->fetch_assoc()['count'];
                ?>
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
                    <a href="admin_destinations.php" class="active">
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
                <h1 class="page-title">Manage Destinations</h1>
                <a href="admin_add_destination.php" class="add-btn">
                    <i class="fas fa-plus-circle"></i> Add New Destination
                </a>
            </div>
            
            <?php if(isset($_GET['msg'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php 
                    if($_GET['msg'] == 'added') echo "Destination added successfully!";
                    if($_GET['msg'] == 'updated') echo "Destination updated successfully!";
                    if($_GET['msg'] == 'deleted') echo "Destination deleted successfully!";
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="destinations-grid">
                <?php if($destinations && $destinations->num_rows > 0): ?>
                    <?php while($dest = $destinations->fetch_assoc()): ?>
                    <div class="destination-card">
                        <div class="destination-image">
                            <img src="<?php echo $dest['image']; ?>" alt="<?php echo $dest['name']; ?>">
                            <?php if($dest['is_popular']): ?>
                                <div class="destination-badge">Popular</div>
                            <?php endif; ?>
                        </div>
                        <div class="destination-content">
                            <h3 class="destination-name"><?php echo htmlspecialchars($dest['name']); ?></h3>
                            
                            <div class="destination-meta">
                                <span class="destination-meta-item">
                                    <i class="fas fa-map-pin"></i> <?php echo $dest['region']; ?>
                                </span>
                                <span class="destination-meta-item">
                                    <i class="fas fa-link"></i> <?php echo $dest['slug']; ?>
                                </span>
                            </div>
                            
                            <?php if($dest['is_popular']): ?>
                                <span class="popular-badge">⭐ Popular Destination</span>
                            <?php endif; ?>
                            
                            <p class="destination-description"><?php echo htmlspecialchars($dest['description']); ?></p>
                            
                            <div class="destination-actions">
                                <a href="admin_edit_destination.php?id=<?php echo $dest['id']; ?>" class="action-btn edit-btn">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="?delete=<?php echo $dest['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this destination?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-map-marked-alt"></i>
                        <h3>No Destinations Yet</h3>
                        <p>Get started by adding your first Kenyan destination.</p>
                        <a href="admin_add_destination.php" class="add-btn">
                            <i class="fas fa-plus-circle"></i> Add Your First Destination
                        </a>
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