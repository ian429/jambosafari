<?php
// admin_add_destination.php - JamboSafaris Add New Destination
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    $region = trim($_POST['region']);
    $description = trim($_POST['description']);
    $is_popular = isset($_POST['is_popular']) ? 1 : 0;
    
    // Validation
    if(empty($name) || empty($slug) || empty($region) || empty($description)) {
        $error = "Please fill in all required fields";
    } elseif(!isset($_FILES['destination_image']) || $_FILES['destination_image']['error'] != 0) {
        $error = "Please upload a destination image";
    } else {
        // Check if slug already exists
        $check_slug = $conn->prepare("SELECT id FROM destinations WHERE slug = ?");
        $check_slug->bind_param("s", $slug);
        $check_slug->execute();
        $check_slug->store_result();
        
        if($check_slug->num_rows > 0) {
            $error = "Slug already exists. Please use a different slug.";
        } else {
            // Create upload directory if it doesn't exist
            $upload_dir = 'uploads/destinations/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Handle image upload
            $image_name = time() . '_' . preg_replace('/[^a-zA-Z0-9\._-]/', '', basename($_FILES["destination_image"]["name"]));
            $image_file = $upload_dir . $image_name;
            $image_path = 'uploads/destinations/' . $image_name;
            
            // Check file type
            $imageFileType = strtolower(pathinfo($image_file, PATHINFO_EXTENSION));
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if(!in_array($imageFileType, $allowed_types)) {
                $error = "Only JPG, JPEG, PNG, GIF & WEBP files are allowed.";
            } elseif ($_FILES["destination_image"]["size"] > 5000000) { // 5MB limit
                $error = "Image size too large. Maximum 5MB allowed.";
            } else {
                if(move_uploaded_file($_FILES["destination_image"]["tmp_name"], $image_file)) {
                    // Insert into database
                    $stmt = $conn->prepare("INSERT INTO destinations (name, slug, description, image, region, is_popular) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssssi", $name, $slug, $description, $image_path, $region, $is_popular);
                    
                    if($stmt->execute()) {
                        // Add notification - FIXED with prepared statement
                        $notif_stmt = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
                        $notif_type = 'destination';
                        $notif_message = "New destination '" . $name . "' was added";
                        $notif_link = 'admin_destinations.php';
                        $notif_stmt->bind_param("sss", $notif_type, $notif_message, $notif_link);
                        $notif_stmt->execute();
                        $notif_stmt->close();
                        
                        header("Location: admin_destinations.php?msg=added");
                        exit();
                    } else {
                        $error = "Error adding destination: " . $conn->error;
                    }
                } else {
                    $error = "Error uploading image";
                }
            }
        }
        $check_slug->close();
    }
}

// Get unread notifications count for header
$unread_notifications = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
if($result) {
    $unread_notifications = $result->fetch_assoc()['count'];
}

// Function to generate slug from name (for JavaScript)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Add Destination - JamboSafaris</title>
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
            max-width: 800px;
            margin: 0 auto;
        }

        .form-section {
            margin-bottom: 30px;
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
            min-height: 120px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .slug-helper {
            margin-top: 5px;
            font-size: 12px;
            color: #718096;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .slug-helper i {
            color: #d98c2e;
            cursor: pointer;
        }

        .slug-helper i:hover {
            color: #b37326;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
            padding: 15px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .checkbox-group input {
            width: auto;
        }

        .checkbox-group label {
            margin-bottom: 0;
            font-weight: 500;
        }

        /* Image Upload */
        .upload-area {
            border: 2px dashed #e2e8f0;
            border-radius: 8px;
            padding: 40px 20px;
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
            font-size: 48px;
            color: #d98c2e;
            margin-bottom: 15px;
        }

        .upload-area p {
            color: #4a5568;
            font-size: 16px;
            margin-bottom: 5px;
        }

        .upload-area .small {
            font-size: 13px;
            color: #718096;
        }

        .image-preview {
            margin-top: 20px;
            border-radius: 8px;
            overflow: hidden;
            max-width: 300px;
            position: relative;
        }

        .image-preview img {
            width: 100%;
            height: auto;
            display: block;
        }

        .image-preview .preview-label {
            position: absolute;
            bottom: 10px;
            left: 10px;
            background: rgba(0,0,0,0.6);
            color: white;
            padding: 4px 10px;
            border-radius: 4px;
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

        /* Info Box */
        .info-box {
            background: #ebf8ff;
            border-left: 4px solid #4299e1;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .info-box p {
            color: #2c5282;
            font-size: 13px;
            line-height: 1.6;
        }

        .info-box i {
            color: #4299e1;
            margin-right: 8px;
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
            
            .upload-area {
                padding: 30px 15px;
            }
            
            .upload-area i {
                font-size: 36px;
            }
            
            .upload-area p {
                font-size: 14px;
            }
        }

        @media (max-width: 480px) {
            .form-container {
                padding: 15px;
            }
            
            .image-preview {
                max-width: 100%;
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
                <h1 class="page-title">Add New Destination</h1>
                <a href="admin_destinations.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Destinations
                </a>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" enctype="multipart/form-data" id="destinationForm">
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h2><i class="fas fa-info-circle"></i> Destination Information</h2>
                        
                        <div class="form-group">
                            <label>Destination Name <span class="required">*</span></label>
                            <input type="text" name="name" id="name" placeholder="e.g., Masai Mara" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Slug <span class="required">*</span></label>
                                <input type="text" name="slug" id="slug" placeholder="e.g., masai-mara" value="<?php echo isset($_POST['slug']) ? htmlspecialchars($_POST['slug']) : ''; ?>" required>
                                <div class="slug-helper">
                                    <i class="fas fa-magic" onclick="generateSlug()" title="Generate from name"></i>
                                    <span>URL-friendly name (lowercase, hyphens)</span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Region <span class="required">*</span></label>
                                <select name="region" required>
                                    <option value="">Select Region</option>
                                    <option value="Rift Valley" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Rift Valley') ? 'selected' : ''; ?>>Rift Valley</option>
                                    <option value="Coast" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Coast') ? 'selected' : ''; ?>>Coast</option>
                                    <option value="Central" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Central') ? 'selected' : ''; ?>>Central</option>
                                    <option value="Western" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Western') ? 'selected' : ''; ?>>Western</option>
                                    <option value="Eastern" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Eastern') ? 'selected' : ''; ?>>Eastern</option>
                                    <option value="Nairobi" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Nairobi') ? 'selected' : ''; ?>>Nairobi</option>
                                    <option value="Northern" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Northern') ? 'selected' : ''; ?>>Northern</option>
                                    <option value="Nyanza" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Nyanza') ? 'selected' : ''; ?>>Nyanza</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Description <span class="required">*</span></label>
                            <textarea name="description" placeholder="Describe this destination, its attractions, and what makes it special..." required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" name="is_popular" id="is_popular" <?php echo isset($_POST['is_popular']) ? 'checked' : ''; ?>>
                            <label for="is_popular">
                                <i class="fas fa-star" style="color: #d98c2e;"></i> 
                                Mark as Popular Destination (will show a "Popular" badge)
                            </label>
                        </div>
                    </div>
                    
                    <!-- Destination Image -->
                    <div class="form-section">
                        <h2><i class="fas fa-image"></i> Destination Image</h2>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <p>Upload a high-quality image that represents this destination. Recommended size: 1200x800px. Max file size: 5MB.</p>
                        </div>
                        
                        <div class="form-group">
                            <label>Destination Image <span class="required">*</span></label>
                            <div class="upload-area" onclick="document.getElementById('destination_image').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload destination image</p>
                                <p class="small">JPG, JPEG, PNG, GIF or WEBP (Max 5MB)</p>
                                <input type="file" id="destination_image" name="destination_image" accept="image/*" style="display: none;" onchange="previewImage(this)" required>
                            </div>
                            <div class="image-preview" id="imagePreview"></div>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Destination
                        </button>
                        <a href="admin_destinations.php" class="btn btn-secondary">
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

        // Generate slug from name
        function generateSlug() {
            const name = document.getElementById('name').value;
            if (name) {
                const slug = name
                    .toLowerCase()
                    .replace(/[^\w\s-]/g, '') // Remove special characters
                    .replace(/\s+/g, '-') // Replace spaces with hyphens
                    .replace(/--+/g, '-') // Replace multiple hyphens with single hyphen
                    .trim();
                document.getElementById('slug').value = slug;
            } else {
                alert('Please enter a destination name first');
            }
        }

        // Preview image
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <span class="preview-label">Preview</span>
                    `;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Auto-generate slug when name is entered (optional)
        document.getElementById('name').addEventListener('blur', function() {
            const slugField = document.getElementById('slug');
            if (!slugField.value) {
                generateSlug();
            }
        });
    </script>
</body>
</html>