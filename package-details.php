<?php
// package-details.php - JamboSafaris Package Details Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if package ID is provided
if(!isset($_GET['id'])) {
    header("Location: packages.php");
    exit();
}

$id = intval($_GET['id']);
$package = $conn->query("SELECT * FROM packages WHERE id = $id AND is_published = 1")->fetch_assoc();

if(!$package) {
    header("Location: packages.php");
    exit();
}

// Get gallery images
$gallery_images = json_decode($package['gallery_images'], true) ?: [];

// Parse itinerary into days
$itinerary_days = explode("\n", trim($package['itinerary'] ?? ''));

// Parse inclusions and exclusions into lists
$inclusions_list = explode("\n", trim($package['inclusions'] ?? ''));
$exclusions_list = explode("\n", trim($package['exclusions'] ?? ''));

// Get related packages (same region/type, excluding current)
$related = $conn->query("SELECT * FROM packages WHERE id != $id AND is_published = 1 ORDER BY RAND() LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title><?php echo htmlspecialchars($package['title']); ?> - JamboSafaris</title>
    <meta name="description" content="<?php echo htmlspecialchars($package['short_description']); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #faf9f7;
            color: #2d2d2d;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* ===== GOOGLE FONTS ===== */
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        h1, h2, h3, h4 {
            font-family: 'Playfair Display', serif;
        }

        /* ===== CONTAINER ===== */
        .container {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 16px;
            }
        }

        /* ===== NAVIGATION ===== */
        .navbar {
            position: sticky;
            top: 0;
            background: white;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            z-index: 1000;
            padding: 8px 0;
        }

        .navbar .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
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
            height: 55px;
            width: auto;
        }

        .logo-image img {
            height: 100%;
            width: auto;
            object-fit: contain;
            display: block;
        }

        .logo-text {
            font-size: 28px;
            font-weight: 800;
            font-family: 'Playfair Display', serif;
            background: linear-gradient(135deg, #1e3c3f 0%, #2d5a5f 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .logo-text span {
            background: linear-gradient(135deg, #d98c2e 0%, #b37326 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 32px;
        }

        .nav-link {
            color: #2d5a5f;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            position: relative;
            font-size: 15px;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 0;
            height: 2px;
            background: #d98c2e;
            transition: width 0.3s;
        }

        .nav-link:hover {
            color: #d98c2e;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .nav-buttons {
            display: flex;
            gap: 12px;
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
            transform: translateY(-2px);
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
            box-shadow: 0 8px 16px rgba(217, 140, 46, 0.2);
        }

        .btn-primary:hover {
            background: #b37326;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(217, 140, 46, 0.3);
        }

        .btn-large {
            padding: 12px 30px;
            font-size: 16px;
        }

        .btn-disabled {
            background: #a0aec0;
            color: white;
            cursor: not-allowed;
            opacity: 0.7;
            pointer-events: none;
        }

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

        /* ===== LOGIN PROMPT ===== */
        .login-prompt {
            background: #fef9f0;
            border: 2px solid #d98c2e;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
        }

        .login-prompt p {
            color: #1e3c3f;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .login-prompt .btn {
            margin: 0 5px;
        }

        /* ===== BREADCRUMB ===== */
        .breadcrumb {
            padding: 20px 0;
            color: #718096;
            font-size: 14px;
        }

        .breadcrumb a {
            color: #718096;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            color: #d98c2e;
        }

        .breadcrumb span {
            color: #1e3c3f;
            font-weight: 600;
        }

        /* ===== PACKAGE HEADER ===== */
        .package-header {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 50px;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .gallery-section {
            padding: 30px;
        }

        .main-image {
            width: 100%;
            height: 400px;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .thumbnail-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
        }

        .thumbnail {
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s;
        }

        .thumbnail:hover {
            border-color: #d98c2e;
            transform: scale(1.05);
        }

        .thumbnail.active {
            border-color: #d98c2e;
        }

        .thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .info-section {
            padding: 40px;
            background: #f8fafc;
        }

        .package-badge {
            display: inline-block;
            padding: 5px 15px;
            background: #d98c2e;
            color: white;
            border-radius: 25px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .package-title {
            font-size: 36px;
            color: #1e3c3f;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .package-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 25px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #4a5568;
            font-size: 15px;
        }

        .meta-item i {
            color: #d98c2e;
            width: 20px;
        }

        .package-price-box {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin: 25px 0;
        }

        .price-label {
            font-size: 14px;
            color: #718096;
            margin-bottom: 5px;
        }

        .price-amount {
            font-size: 42px;
            font-weight: 800;
            color: #1e3c3f;
        }

        .price-amount small {
            font-size: 16px;
            font-weight: 400;
            color: #718096;
        }

        .deposit-info {
            margin: 15px 0;
            padding: 15px;
            background: #e8f0fe;
            border-radius: 10px;
            color: #1e3c3f;
            font-size: 15px;
        }

        .deposit-info i {
            color: #d98c2e;
            margin-right: 8px;
        }

        .booking-section {
            margin-top: 30px;
        }

        .booking-section h3 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 15px;
        }

        .booking-form {
            display: grid;
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .form-group label {
            font-weight: 600;
            font-size: 14px;
            color: #1e3c3f;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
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

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        /* ===== PACKAGE DETAILS ===== */
        .package-details {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 50px;
        }

        .details-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .details-section h2 {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .details-section h2 i {
            color: #d98c2e;
        }

        .description-text {
            color: #4a5568;
            line-height: 1.8;
        }

        .itinerary-day {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #d98c2e;
        }

        .itinerary-day h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 10px;
        }

        .lists-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .list-box {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
        }

        .list-box h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .list-box ul {
            list-style: none;
        }

        .list-box li {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #4a5568;
        }

        .list-box i.fa-check {
            color: #38a169;
        }

        .list-box i.fa-times {
            color: #e53e3e;
        }

        /* ===== SIDEBAR ===== */
        .sidebar-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            position: sticky;
            top: 100px;
            margin-bottom: 20px;
        }

        .sidebar-section h3 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 20px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .summary-label {
            color: #718096;
        }

        .summary-value {
            font-weight: 700;
            color: #1e3c3f;
        }

        .total-price {
            font-size: 24px;
            color: #d98c2e;
            font-weight: 800;
        }

        /* ===== RELATED PACKAGES ===== */
        .related-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin: 50px 0;
        }

        .related-section h2 {
            font-size: 28px;
            color: #1e3c3f;
            margin-bottom: 30px;
            text-align: center;
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .related-card {
            background: #f8fafc;
            border-radius: 15px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            transition: transform 0.3s;
        }

        .related-card:hover {
            transform: translateY(-5px);
        }

        .related-image {
            height: 180px;
            overflow: hidden;
        }

        .related-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .related-card:hover .related-image img {
            transform: scale(1.1);
        }

        .related-content {
            padding: 20px;
        }

        .related-title {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 8px;
        }

        .related-price {
            color: #d98c2e;
            font-weight: 700;
            font-size: 16px;
        }

        /* ===== FOOTER ===== */
        .footer {
            background: #0f2a2d;
            color: white;
            padding: 60px 0 30px;
            margin-top: 80px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1.5fr;
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-about p {
            color: #a0b8b8;
            line-height: 1.7;
            margin: 20px 0;
            font-size: 14px;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .footer-logo-image {
            height: 45px;
            width: auto;
        }

        .footer-logo-image img {
            height: 100%;
            width: auto;
            object-fit: contain;
            display: block;
        }

        .footer-logo-text {
            font-size: 22px;
            font-weight: 800;
            font-family: 'Playfair Display', serif;
            color: white;
        }

        .footer-logo-text span {
            color: #d98c2e;
        }

        .social-links {
            display: flex;
            gap: 12px;
        }

        .social-link {
            width: 36px;
            height: 36px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 18px;
        }

        .social-link:hover {
            background: #d98c2e;
            transform: translateY(-3px);
        }

        .footer h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 20px;
            color: white;
            font-family: 'Montserrat', sans-serif;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #a0b8b8;
            text-decoration: none;
            transition: color 0.3s;
            font-size: 14px;
        }

        .footer-links a:hover {
            color: #d98c2e;
        }

        .contact-info {
            list-style: none;
        }

        .contact-info li {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #a0b8b8;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .contact-info i {
            color: #d98c2e;
            width: 20px;
        }

        .footer-bottom {
            padding-top: 30px;
            border-top: 1px solid #1e3c3f;
            text-align: center;
            color: #718096;
            font-size: 13px;
        }

        /* ===== MOBILE RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .package-header {
                grid-template-columns: 1fr;
            }
            
            .package-details {
                grid-template-columns: 1fr;
            }
            
            .related-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: flex;
            }

            .nav-menu {
                position: fixed;
                top: 71px;
                left: 0;
                right: 0;
                background: white;
                flex-direction: column;
                padding: 30px 20px;
                gap: 20px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                transform: translateY(-150%);
                opacity: 0;
                transition: all 0.3s;
                z-index: 999;
            }

            .nav-menu.active {
                transform: translateY(0);
                opacity: 1;
            }

            .nav-buttons {
                flex-direction: column;
                width: 100%;
            }

            .nav-buttons .btn {
                width: 100%;
                justify-content: center;
            }

            .logo-image {
                height: 45px;
            }

            .logo-text {
                font-size: 24px;
            }

            .gallery-section {
                padding: 20px;
            }

            .main-image {
                height: 300px;
            }

            .thumbnail-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
            }
            
            .thumbnail {
                height: 60px;
            }
            
            .info-section {
                padding: 30px;
            }

            .package-title {
                font-size: 28px;
            }

            .price-amount {
                font-size: 36px;
            }
            
            .lists-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .related-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }

            .related-image {
                height: 140px;
            }

            .related-content {
                padding: 15px;
            }

            .related-title {
                font-size: 16px;
            }

            .related-price {
                font-size: 14px;
            }
            
            .footer-grid {
                display: flex;
                overflow-x: auto;
                scroll-snap-type: x mandatory;
                gap: 20px;
                padding: 10px 0 20px;
                margin-bottom: 20px;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
                scrollbar-color: #d98c2e #1e3c3f;
            }
            
            .footer-grid::-webkit-scrollbar {
                height: 5px;
            }
            
            .footer-grid::-webkit-scrollbar-track {
                background: #1e3c3f;
                border-radius: 10px;
            }
            
            .footer-grid::-webkit-scrollbar-thumb {
                background: #d98c2e;
                border-radius: 10px;
            }
            
            .footer-grid > div {
                min-width: 260px;
                scroll-snap-align: start;
                padding: 0 10px;
            }
            
            .footer-about {
                min-width: 280px;
            }
            
            .footer-logo-image {
                height: 40px;
            }

            .footer-logo-text {
                font-size: 18px;
            }
            
            .social-links {
                justify-content: flex-start;
            }
            
            .footer-bottom {
                font-size: 12px;
                padding-top: 20px;
            }
        }

        @media (max-width: 480px) {
            .logo-image {
                height: 40px;
            }

            .logo-text {
                font-size: 20px;
            }

            .main-image {
                height: 250px;
            }

            .thumbnail-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .thumbnail {
                height: 50px;
            }
            
            .package-title {
                font-size: 24px;
            }
            
            .package-meta {
                flex-direction: column;
                gap: 8px;
            }
            
            .price-amount {
                font-size: 28px;
            }

            .price-amount small {
                font-size: 14px;
            }

            .booking-section h3 {
                font-size: 18px;
            }

            .sidebar-section {
                padding: 20px;
            }

            .related-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .related-image {
                height: 180px;
            }
            
            .footer-grid > div {
                min-width: 240px;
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

            <div class="nav-menu" id="navMenu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="packages.php" class="nav-link">Packages</a>
                <a href="destinations.php" class="nav-link">Destinations</a>
                <a href="about.php" class="nav-link">About</a>
                <a href="contact.php" class="nav-link">Contact</a>
                <div class="nav-buttons">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php
                        // Check if user is admin
                        $is_admin = false;
                        if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
                            $is_admin = true;
                        } elseif(isset($_SESSION['user_id'])) {
                            $role_check = $conn->prepare("SELECT role FROM users WHERE id = ?");
                            $role_check->bind_param("i", $_SESSION['user_id']);
                            $role_check->execute();
                            $role_result = $role_check->get_result();
                            if($role_result->num_rows == 1) {
                                $user_data = $role_result->fetch_assoc();
                                $is_admin = ($user_data['role'] == 'admin');
                                $_SESSION['role'] = $user_data['role'];
                            }
                        }
                        ?>
                        
                        <?php if($is_admin): ?>
                            <a href="admin_dashboard.php" class="btn btn-primary">Admin Dashboard</a>
                        <?php else: ?>
                            <a href="dashboard.php" class="btn btn-primary">My Dashboard</a>
                        <?php endif; ?>
                        
                        <a href="logout.php" class="btn btn-outline">Logout</a>
                        
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline">Login</a>
                        <a href="register.php" class="btn btn-primary">Register</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mobile-menu-btn" id="mobileMenuBtn">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php">Home</a> <i class="fas fa-chevron-right" style="margin: 0 10px; font-size: 12px;"></i>
            <a href="packages.php">Packages</a> <i class="fas fa-chevron-right" style="margin: 0 10px; font-size: 12px;"></i>
            <span><?php echo htmlspecialchars($package['title']); ?></span>
        </div>

        <!-- Package Header with Gallery -->
        <div class="package-header">
            <div class="gallery-section">
                <div class="main-image" id="mainImage">
                    <img src="<?php echo $package['featured_image']; ?>" alt="<?php echo htmlspecialchars($package['title']); ?>">
                </div>
                
                <?php if(count($gallery_images) > 0): ?>
                <div class="thumbnail-grid">
                    <div class="thumbnail active" onclick="changeImage('<?php echo $package['featured_image']; ?>', this)">
                        <img src="<?php echo $package['featured_image']; ?>" alt="Featured">
                    </div>
                    <?php foreach($gallery_images as $index => $img): ?>
                        <div class="thumbnail" onclick="changeImage('<?php echo $img; ?>', this)">
                            <img src="<?php echo $img; ?>" alt="Gallery <?php echo $index+1; ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="info-section">
                <?php if(!empty($package['badge_text'])): ?>
                    <span class="package-badge"><?php echo htmlspecialchars($package['badge_text']); ?></span>
                <?php endif; ?>
                
                <h1 class="package-title"><?php echo htmlspecialchars($package['title']); ?></h1>
                
                <div class="package-meta">
                    <span class="meta-item">
                        <i class="fas fa-clock"></i> <?php echo $package['duration']; ?>
                    </span>
                    <span class="meta-item">
                        <i class="fas fa-users"></i> Min 2 persons
                    </span>
                    <span class="meta-item">
                        <i class="fas fa-bed"></i> Accommodation included
                    </span>
                </div>
                
                <div class="package-price-box">
                    <div class="price-label">Starting from</div>
                    <div class="price-amount">KES <?php echo number_format($package['price']); ?> <small>per person</small></div>
                    
                    <div class="deposit-info">
                        <i class="fas fa-check-circle"></i>
                        Secure your booking with just <strong>50% deposit (KES <?php echo number_format($package['price']/2); ?>)</strong>
                    </div>
                </div>
                
                <div class="booking-section">
                    <h3>Book This Safari</h3>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <!-- User is logged in - show booking form -->
                        <form class="booking-form" method="POST" action="booking-process.php">
                            <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>">
                            
                            <div class="form-group">
                                <label>Travel Date</label>
                                <input type="date" name="travel_date" min="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Number of People</label>
                                <select name="num_people" id="numPeople" onchange="updateTotal()" required>
                                    <?php for($i = 1; $i <= 10; $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?> person(s)</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Special Requests (Optional)</label>
                                <textarea name="special_requests" rows="3" placeholder="Any special requirements or requests..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-large">Proceed to Booking</button>
                        </form>
                    <?php else: ?>
                        <!-- User not logged in - show login prompt -->
                        <div class="login-prompt">
                            <p><i class="fas fa-lock" style="color: #d98c2e;"></i> Please log in or register to book this safari</p>
                            <a href="login.php?redirect=package-details.php?id=<?php echo $package['id']; ?>" class="btn btn-primary">Login</a>
                            <a href="register.php?redirect=package-details.php?id=<?php echo $package['id']; ?>" class="btn btn-outline">Register</a>
                        </div>
                        
                        <!-- Disabled booking form (visual only) -->
                        <div style="opacity: 0.5; pointer-events: none;">
                            <div class="form-group">
                                <label>Travel Date</label>
                                <input type="date" disabled>
                            </div>
                            
                            <div class="form-group">
                                <label>Number of People</label>
                                <select disabled>
                                    <option>1 person(s)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Special Requests</label>
                                <textarea disabled rows="3" placeholder="Login to book"></textarea>
                            </div>
                            
                            <button class="btn btn-primary btn-large btn-disabled" disabled>Login to Book</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Package Details -->
        <div class="package-details">
            <div class="main-content">
                <!-- Description -->
                <div class="details-section">
                    <h2><i class="fas fa-info-circle"></i> About This Safari</h2>
                    <div class="description-text">
                        <?php echo nl2br(htmlspecialchars($package['full_description'])); ?>
                    </div>
                </div>

                <!-- Itinerary -->
                <?php if(!empty($itinerary_days)): ?>
                <div class="details-section">
                    <h2><i class="fas fa-map-signs"></i> Your Safari Journey</h2>
                    <?php foreach($itinerary_days as $day): ?>
                        <?php if(trim($day)): ?>
                        <div class="itinerary-day">
                            <h3><?php echo htmlspecialchars($day); ?></h3>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Accommodation -->
                <?php if(!empty($package['accommodation'])): ?>
                <div class="details-section">
                    <h2><i class="fas fa-bed"></i> Accommodation</h2>
                    <div class="description-text">
                        <?php echo nl2br(htmlspecialchars($package['accommodation'])); ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Inclusions & Exclusions -->
                <div class="details-section">
                    <h2><i class="fas fa-list-ul"></i> What's Included</h2>
                    <div class="lists-grid">
                        <div class="list-box">
                            <h3><i class="fas fa-check-circle" style="color: #38a169;"></i> Included</h3>
                            <ul>
                                <?php if(!empty($inclusions_list)): ?>
                                    <?php foreach($inclusions_list as $item): ?>
                                        <?php if(trim($item)): ?>
                                        <li>
                                            <i class="fas fa-check" style="color: #38a169;"></i>
                                            <?php echo htmlspecialchars($item); ?>
                                        </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li>All park entrance fees</li>
                                    <li>Professional guide</li>
                                    <li>Meals as specified</li>
                                    <li>Accommodation</li>
                                    <li>Game drives</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        
                        <div class="list-box">
                            <h3><i class="fas fa-times-circle" style="color: #e53e3e;"></i> Not Included</h3>
                            <ul>
                                <?php if(!empty($exclusions_list)): ?>
                                    <?php foreach($exclusions_list as $item): ?>
                                        <?php if(trim($item)): ?>
                                        <li>
                                            <i class="fas fa-times" style="color: #e53e3e;"></i>
                                            <?php echo htmlspecialchars($item); ?>
                                        </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li>International flights</li>
                                    <li>Travel insurance</li>
                                    <li>Tips and gratuities</li>
                                    <li>Personal expenses</li>
                                    <li>Alcoholic beverages</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="sidebar">
                <div class="sidebar-section">
                    <h3>Booking Summary</h3>
                    
                    <div class="summary-item">
                        <span class="summary-label">Package</span>
                        <span class="summary-value"><?php echo htmlspecialchars($package['title']); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span class="summary-label">Duration</span>
                        <span class="summary-value"><?php echo $package['duration']; ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span class="summary-label">Price per person</span>
                        <span class="summary-value">KES <?php echo number_format($package['price']); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span class="summary-label">Deposit required</span>
                        <span class="summary-value">50%</span>
                    </div>
                    
                    <div class="summary-item" style="border-bottom: none;">
                        <span class="summary-label">Deposit amount</span>
                        <span class="summary-value">KES <?php echo number_format($package['price']/2); ?></span>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <div class="summary-item">
                            <span class="summary-label">Total for <span id="peopleCount">2</span> people</span>
                            <span class="total-price" id="totalAmount">KES <?php echo number_format($package['price'] * 2); ?></span>
                        </div>
                    </div>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="#book-now" class="btn btn-primary btn-large" style="width: 100%; text-align: center; margin-top: 20px;">
                            Book Now
                        </a>
                    <?php else: ?>
                        <a href="login.php?redirect=package-details.php?id=<?php echo $package['id']; ?>" class="btn btn-primary btn-large" style="width: 100%; text-align: center; margin-top: 20px;">
                            Login to Book
                        </a>
                    <?php endif; ?>
                    
                    <p style="text-align: center; margin-top: 15px; font-size: 13px; color: #718096;">
                        <i class="fas fa-shield-alt"></i> Secure booking with 50% deposit
                    </p>
                </div>
                
                <div class="sidebar-section" style="margin-top: 20px;">
                    <h3>Need Help?</h3>
                    <p style="color: #4a5568; margin-bottom: 15px;">Our team is here to assist you with any questions.</p>
                    <a href="contact.php" class="btn btn-outline" style="width: 100%; text-align: center;">Contact Us</a>
                </div>
            </div>
        </div>

        <!-- Related Packages -->
        <?php if($related && $related->num_rows > 0): ?>
        <div class="related-section">
            <h2>You Might Also Like</h2>
            <div class="related-grid">
                <?php while($rel = $related->fetch_assoc()): ?>
                <a href="package-details.php?id=<?php echo $rel['id']; ?>" class="related-card">
                    <div class="related-image">
                        <img src="<?php echo $rel['featured_image']; ?>" alt="<?php echo htmlspecialchars($rel['title']); ?>">
                    </div>
                    <div class="related-content">
                        <h3 class="related-title"><?php echo htmlspecialchars($rel['title']); ?></h3>
                        <div class="related-price">KES <?php echo number_format($rel['price']); ?> per person</div>
                    </div>
                </a>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <div class="footer-logo">
                        <div class="footer-logo-image">
                            <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris">
                        </div>
                        <span class="footer-logo-text">Jambo<span>Safaris</span></span>
                    </div>
                    <p>Authentic Kenyan safari experiences for international and local travelers. We bring you closer to nature, culture, and adventure with flexible payment options.</p>
                    <div class="social-links">
                        <a href="#" class="social-link">📘</a>
                        <a href="#" class="social-link">📷</a>
                        <a href="#" class="social-link">🐦</a>
                        <a href="#" class="social-link">📧</a>
                    </div>
                </div>
                
                <div>
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="packages.php">Packages</a></li>
                        <li><a href="destinations.php">Destinations</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4>Support</h4>
                    <ul class="footer-links">
                        <li><a href="faq.php">FAQ</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                        <li><a href="terms.php">Terms & Conditions</a></li>
                        <li><a href="payment-policy.php">Payment Policy</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4>Contact Us</h4>
                    <ul class="contact-info">
                        <li>
                            <span>📍</span>
                            Diani Beach, Kwale County, Kenya
                        </li>
                        <li>
                            <span>📞</span>
                            +254 700 123 456
                        </li>
                        <li>
                            <span>✉️</span>
                            info@jambosafaris.co.ke
                        </li>
                        <li>
                            <span>⏰</span>
                            Mon-Sat: 8am - 6pm
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> JamboSafaris. All rights reserved. Proudly Kenyan.</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.getElementById('navMenu');

        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuBtn.classList.toggle('active');
            
            const spans = mobileMenuBtn.querySelectorAll('span');
            if (navMenu.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        });

        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
                const spans = mobileMenuBtn.querySelectorAll('span');
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            });
        });

        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if(window.scrollY > 50) {
                navbar.style.background = 'rgba(255, 255, 255, 0.98)';
                navbar.style.boxShadow = '0 2px 20px rgba(0,0,0,0.1)';
            } else {
                navbar.style.background = 'white';
                navbar.style.boxShadow = '0 2px 20px rgba(0,0,0,0.05)';
            }
        });

        // Gallery image changer
        function changeImage(src, element) {
            document.getElementById('mainImage').innerHTML = `<img src="${src}" alt="Package Image">`;
            
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            
            element.classList.add('active');
        }

        // Update total price based on number of people
        function updateTotal() {
            const numPeople = document.getElementById('numPeople').value;
            const pricePerPerson = <?php echo $package['price']; ?>;
            const total = numPeople * pricePerPerson;
            
            document.getElementById('peopleCount').textContent = numPeople;
            document.getElementById('totalAmount').textContent = 'KES ' + total.toLocaleString();
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            <?php if(isset($_SESSION['user_id'])): ?>
                updateTotal();
            <?php endif; ?>
        });

        // Smooth scroll to booking section
        const bookNowBtn = document.querySelector('a[href="#book-now"]');
        if(bookNowBtn) {
            bookNowBtn.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelector('.booking-section').scrollIntoView({
                    behavior: 'smooth'
                });
            });
        }
    </script>
</body>
</html>