<?php
// admin_edit_package.php - JamboSafaris Edit Package
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Check if ID is provided
if(!isset($_GET['id'])) {
    header("Location: admin_packages.php");
    exit();
}

$id = intval($_GET['id']);
$package = $conn->query("SELECT * FROM packages WHERE id = $id")->fetch_assoc();

if(!$package) {
    header("Location: admin_packages.php");
    exit();
}

$gallery_images = json_decode($package['gallery_images'], true) ?: [];
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $duration = trim($_POST['duration']);
    $short_description = trim($_POST['short_description']);
    $full_description = trim($_POST['full_description']);
    $price = floatval($_POST['price']);
    $badge_text = trim($_POST['badge_text']);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $itinerary = trim($_POST['itinerary']);
    $accommodation = trim($_POST['accommodation']);
    $inclusions = trim($_POST['inclusions']);
    $exclusions = trim($_POST['exclusions']);
    
    // Validation
    if(empty($title) || empty($duration) || empty($short_description) || empty($full_description) || empty($price) || empty($itinerary) || empty($accommodation)) {
        $error = "Please fill in all required fields";
    } else {
        $featured_path = $package['featured_image'];
        $gallery = $gallery_images;
        
        // Handle featured image update
        if(isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] == 0) {
            // Delete old featured image
            if(file_exists($package['featured_image'])) {
                unlink($package['featured_image']);
            }
            
            // Upload new featured image
            $upload_dir = 'uploads/packages/';
            $featured_name = time() . '_featured_' . preg_replace('/[^a-zA-Z0-9\._-]/', '', basename($_FILES["featured_image"]["name"]));
            $featured_file = $upload_dir . $featured_name;
            
            if(move_uploaded_file($_FILES["featured_image"]["tmp_name"], $featured_file)) {
                $featured_path = 'uploads/packages/' . $featured_name;
            }
        }
        
        // Handle new gallery images
        if(isset($_FILES['gallery_images'])) {
            $files = $_FILES['gallery_images'];
            for($i = 0; $i < count($files['name']); $i++) {
                if($files['error'][$i] == 0) {
                    $gallery_name = time() . "_gallery_" . count($gallery) . "_$i." . pathinfo($files['name'][$i], PATHINFO_EXTENSION);
                    $gallery_file = 'uploads/packages/' . $gallery_name;
                    if(move_uploaded_file($files['tmp_name'][$i], $gallery_file)) {
                        $gallery[] = 'uploads/packages/' . $gallery_name;
                    }
                }
            }
        }
        
        // Handle image deletions
        if(isset($_POST['delete_images'])) {
            $to_delete = json_decode($_POST['delete_images'], true);
            if(is_array($to_delete)) {
                foreach($to_delete as $delete_img) {
                    $index = array_search($delete_img, $gallery);
                    if($index !== false) {
                        if(file_exists($delete_img)) {
                            unlink($delete_img);
                        }
                        unset($gallery[$index]);
                    }
                }
                $gallery = array_values($gallery); // Re-index array
            }
        }
        
        $gallery_json = json_encode($gallery);
        
        // Update database
        $stmt = $conn->prepare("UPDATE packages SET title=?, duration=?, short_description=?, full_description=?, price=?, featured_image=?, gallery_images=?, badge_text=?, is_featured=?, itinerary=?, accommodation=?, inclusions=?, exclusions=? WHERE id=?");
        $stmt->bind_param("ssssdsssissssi", $title, $duration, $short_description, $full_description, $price, $featured_path, $gallery_json, $badge_text, $is_featured, $itinerary, $accommodation, $inclusions, $exclusions, $id);
        
        if($stmt->execute()) {
            // Add notification
            $notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
            $notif_type = 'package';
            $notif_message = "Package '" . $title . "' was updated";
            $notif_link = 'admin_packages.php';
            $notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
            $notif_stmt->execute();
            $notif_stmt->close();
            
            header("Location: admin_packages.php?msg=updated");
            exit();
        } else {
            $error = "Error updating package: " . $conn->error;
        }
    }
}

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
    <title>Edit Package - JamboSafaris</title>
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
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: #4a5568;
        }

        /* Form Container */
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            max-width: 1000px;
            margin: 0 auto;
        }

        .form-section {
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid #e2e8f0;
        }

        .form-section:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .form-section h2 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-section h2 i {
            color: #d98c2e;
            font-size: 20px;
        }

        .form-row {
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

        .form-group label .required {
            color: #d98c2e;
            margin-left: 4px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #d98c2e;
            box-shadow: 0 0 0 3px rgba(217, 140, 46, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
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

        .checkbox-group label {
            margin-bottom: 0;
            font-weight: 500;
        }

        /* Current Images */
        .current-images {
            margin: 20px 0;
        }

        .current-images h3 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 15px;
        }

        .image-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .image-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 1;
            border: 2px solid #e2e8f0;
        }

        .image-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-item .delete-check {
            position: absolute;
            top: 5px;
            right: 5px;
            background: white;
            border-radius: 4px;
            padding: 4px;
            display: flex;
            align-items: center;
            gap: 2px;
            font-size: 11px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .image-item .delete-check input {
            margin-right: 2px;
        }

        .featured-badge {
            position: absolute;
            bottom: 5px;
            left: 5px;
            background: #d98c2e;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
        }

        /* Image Upload */
        .upload-area {
            border: 2px dashed #e2e8f0;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 20px;
        }

        .upload-area:hover {
            border-color: #d98c2e;
            background: #fef9f0;
        }

        .upload-area i {
            font-size: 40px;
            color: #d98c2e;
            margin-bottom: 10px;
        }

        .upload-area p {
            color: #718096;
            font-size: 14px;
        }

        .upload-area .small {
            font-size: 12px;
            color: #a0aec0;
            margin-top: 5px;
        }

        .image-preview {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .preview-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 1;
        }

        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .preview-item .remove-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            background: #e53e3e;
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 12px;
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

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .alert i {
            font-size: 18px;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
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

        .btn-secondary {
            background: #718096;
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5568;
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
            
            .form-container {
                padding: 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .image-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .image-preview {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            .form-container {
                padding: 15px;
            }
            
            .image-grid {
                grid-template-columns: 1fr;
            }
            
            .image-preview {
                grid-template-columns: 1fr;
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
                    <a href="admin_packages.php" class="active">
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
                <h1 class="page-title">Edit Package: <?php echo htmlspecialchars($package['title']); ?></h1>
                <a href="admin_packages.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Packages
                </a>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" enctype="multipart/form-data" id="packageForm">
                    <input type="hidden" name="delete_images" id="delete_images" value="[]">
                    
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h2><i class="fas fa-info-circle"></i> Basic Information</h2>
                        
                        <div class="form-group">
                            <label>Package Title <span class="required">*</span></label>
                            <input type="text" name="title" value="<?php echo htmlspecialchars($package['title']); ?>" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Duration <span class="required">*</span></label>
                                <input type="text" name="duration" value="<?php echo htmlspecialchars($package['duration']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Price (KES) <span class="required">*</span></label>
                                <input type="number" name="price" value="<?php echo $package['price']; ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Badge Text</label>
                                <input type="text" name="badge_text" value="<?php echo htmlspecialchars($package['badge_text'] ?? ''); ?>" placeholder="e.g., Best Seller, Beach Special">
                                <small style="color: #718096; font-size: 11px;">Optional: Appears as a label on the package card</small>
                            </div>
                            <div class="checkbox-group">
                                <input type="checkbox" name="is_featured" id="is_featured" <?php echo $package['is_featured'] ? 'checked' : ''; ?>>
                                <label for="is_featured">Mark as Featured Package</label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Descriptions -->
                    <div class="form-section">
                        <h2><i class="fas fa-align-left"></i> Descriptions</h2>
                        
                        <div class="form-group">
                            <label>Short Description <span class="required">*</span></label>
                            <textarea name="short_description" rows="3" required><?php echo htmlspecialchars($package['short_description']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Full Description <span class="required">*</span></label>
                            <textarea name="full_description" rows="6" required><?php echo htmlspecialchars($package['full_description']); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Itinerary & Accommodation -->
                    <div class="form-section">
                        <h2><i class="fas fa-map-signs"></i> Itinerary & Accommodation</h2>
                        
                        <div class="form-group">
                            <label>Daily Itinerary <span class="required">*</span></label>
                            <textarea name="itinerary" rows="8" required><?php echo htmlspecialchars($package['itinerary'] ?? ''); ?></textarea>
                            <small style="color: #718096; font-size: 11px;">One day per line. This will be displayed day by day.</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Accommodation <span class="required">*</span></label>
                            <textarea name="accommodation" rows="4" required><?php echo htmlspecialchars($package['accommodation'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Inclusions & Exclusions -->
                    <div class="form-section">
                        <h2><i class="fas fa-list-ul"></i> Inclusions & Exclusions</h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Inclusions</label>
                                <textarea name="inclusions" rows="6" placeholder="What's included (one per line)"><?php echo htmlspecialchars($package['inclusions'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Exclusions</label>
                                <textarea name="exclusions" rows="6" placeholder="What's not included (one per line)"><?php echo htmlspecialchars($package['exclusions'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Current Images -->
                    <div class="form-section">
                        <h2><i class="fas fa-images"></i> Current Images</h2>
                        
                        <div class="current-images">
                            <h3>Featured Image</h3>
                            <div style="max-width: 200px; margin-bottom: 20px;">
                                <div class="image-item">
                                    <img src="<?php echo $package['featured_image']; ?>" alt="Featured">
                                    <span class="featured-badge">Featured</span>
                                </div>
                            </div>
                            
                            <?php if(count($gallery_images) > 0): ?>
                                <h3>Gallery Images (check to delete)</h3>
                                <div class="image-grid" id="currentGallery">
                                    <?php foreach($gallery_images as $img): ?>
                                        <div class="image-item" data-image="<?php echo $img; ?>">
                                            <img src="<?php echo $img; ?>" alt="Gallery">
                                            <div class="delete-check">
                                                <input type="checkbox" class="delete-image" value="<?php echo $img; ?>"> Delete
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Upload New Images -->
                    <div class="form-section">
                        <h2><i class="fas fa-cloud-upload-alt"></i> Update Images</h2>
                        
                        <div class="form-group">
                            <label>New Featured Image (leave empty to keep current)</label>
                            <div class="upload-area" onclick="document.getElementById('featured_image').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload new featured image</p>
                                <p class="small">This will replace the current featured image</p>
                                <input type="file" id="featured_image" name="featured_image" accept="image/*" style="display: none;" onchange="previewFeaturedImage(this)">
                            </div>
                            <div class="image-preview" id="featuredPreview"></div>
                        </div>
                        
                        <div class="form-group">
                            <label>Add More Gallery Images</label>
                            <div class="upload-area" onclick="document.getElementById('gallery_images').click()">
                                <i class="fas fa-images"></i>
                                <p>Click to select additional gallery images</p>
                                <p class="small">You can select multiple images at once</p>
                                <input type="file" id="gallery_images" name="gallery_images[]" multiple accept="image/*" style="display: none;" onchange="previewGalleryImages(this)">
                            </div>
                            <div class="image-preview" id="galleryPreview"></div>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Package
                        </button>
                        <a href="admin_packages.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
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

        // Handle image deletions
        const deleteImages = new Set();
        const deleteInput = document.getElementById('delete_images');
        
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.delete-image').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const imgPath = this.value;
                    if (this.checked) {
                        deleteImages.add(imgPath);
                    } else {
                        deleteImages.delete(imgPath);
                    }
                    deleteInput.value = JSON.stringify(Array.from(deleteImages));
                });
            });
        });

        // Preview new featured image
        function previewFeaturedImage(input) {
            const preview = document.getElementById('featuredPreview');
            preview.innerHTML = '';
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'preview-item';
                    div.innerHTML = `
                        <img src="${e.target.result}" alt="Featured">
                        <span class="featured-badge">New Featured</span>
                    `;
                    preview.appendChild(div);
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Preview new gallery images
        function previewGalleryImages(input) {
            const preview = document.getElementById('galleryPreview');
            preview.innerHTML = '';
            
            if (input.files) {
                for (let i = 0; i < input.files.length; i++) {
                    const file = input.files[i];
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = 'preview-item';
                        div.innerHTML = `
                            <img src="${e.target.result}" alt="Gallery ${i+1}">
                            <button type="button" class="remove-btn" onclick="this.parentElement.remove()">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                        preview.appendChild(div);
                    }
                    
                    reader.readAsDataURL(file);
                }
            }
        }
    </script>
</body>
</html>