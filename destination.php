<?php
// destination.php - JamboSafaris Single Destination Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Get destination ID from URL
$destination_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if(!$destination_id) {
    header("Location: destinations.php");
    exit();
}

// Fetch destination details
$stmt = $conn->prepare("SELECT * FROM destinations WHERE id = ?");
$stmt->bind_param("i", $destination_id);
$stmt->execute();
$destination = $stmt->get_result()->fetch_assoc();

if(!$destination) {
    header("Location: destinations.php");
    exit();
}

// Fetch packages related to this destination (search in package title and description)
$packages = $conn->prepare("
    SELECT * FROM packages 
    WHERE is_published = 1 
    AND (title LIKE ? OR short_description LIKE ?) 
    ORDER BY price ASC 
    LIMIT 3
");
$search_term = "%" . $destination['name'] . "%";
$packages->bind_param("ss", $search_term, $search_term);
$packages->execute();
$related_packages = $packages->get_result();

// Get contact info from settings
$settings = [];
$settings_result = $conn->query("SELECT setting_key, setting_value FROM settings");
if($settings_result) {
    while($row = $settings_result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$contact_phone = $settings['contact_phone'] ?? '+254 700 123 456';
$contact_email = $settings['contact_email'] ?? 'info@jambosafaris.co.ke';
$contact_address = $settings['address'] ?? 'Diani Beach, Kwale County, Kenya';
$facebook_url = $settings['facebook_url'] ?? '#';
$instagram_url = $settings['instagram_url'] ?? '#';
$twitter_url = $settings['twitter_url'] ?? '#';
$youtube_url = $settings['youtube_url'] ?? '#';

// Check if user is admin (for navigation)
$is_admin = false;
if(isset($_SESSION['user_id'])) {
    if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
        $is_admin = true;
    } else {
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
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title><?php echo htmlspecialchars($destination['name']); ?> - JamboSafaris</title>
    <meta name="description" content="<?php echo htmlspecialchars(substr($destination['description'] ?? '', 0, 160)); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #faf9f7;
            color: #2d2d2d;
            line-height: 1.6;
            overflow-x: hidden;
        }

        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        h1, h2, h3, h4 {
            font-family: 'Playfair Display', serif;
        }

        /* Container */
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

        .nav-link:hover,
        .nav-link.active {
            color: #d98c2e;
        }

        .nav-link:hover::after,
        .nav-link.active::after {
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

        /* WhatsApp Floating Button */
        .whatsapp-float {
            position: fixed;
            bottom: 40px;
            right: 40px;
            background-color: #25d366;
            color: #FFF;
            border-radius: 50px;
            text-align: center;
            font-size: 30px;
            box-shadow: 2px 2px 10px rgba(0,0,0,0.3);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
            width: 70px;
            height: 70px;
            animation: pulse 2s infinite;
        }

        .whatsapp-float:hover {
            background-color: #128C7E;
            transform: scale(1.1);
            box-shadow: 2px 2px 20px rgba(0,0,0,0.4);
        }

        .whatsapp-float i {
            font-size: 40px;
        }

        .whatsapp-float .tooltip {
            visibility: hidden;
            width: 200px;
            background-color: #333;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 8px 12px;
            position: absolute;
            z-index: 1;
            right: 110%;
            top: 50%;
            transform: translateY(-50%);
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 16px;
            font-weight: 500;
            white-space: nowrap;
            pointer-events: none;
        }

        .whatsapp-float .tooltip::after {
            content: "";
            position: absolute;
            top: 50%;
            left: 100%;
            margin-top: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: transparent transparent transparent #333;
        }

        .whatsapp-float:hover .tooltip {
            visibility: visible;
            opacity: 1;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7);
            }
            
            70% {
                transform: scale(1.05);
                box-shadow: 0 0 0 15px rgba(37, 211, 102, 0);
            }
            
            100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(37, 211, 102, 0);
            }
        }

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 30px 0 20px;
            font-size: 14px;
        }

        .breadcrumb a {
            color: #718096;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            color: #d98c2e;
        }

        .breadcrumb i {
            color: #d98c2e;
            font-size: 12px;
        }

        .breadcrumb span {
            color: #1e3c3f;
            font-weight: 600;
        }

        /* Destination Hero */
        .destination-hero {
            position: relative;
            height: 500px;
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 40px;
        }

        .destination-hero img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .destination-hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.3) 100%);
            display: flex;
            align-items: flex-end;
            padding: 50px;
        }

        .destination-hero-content {
            color: white;
            max-width: 600px;
        }

        .destination-hero-badge {
            display: inline-block;
            background: #d98c2e;
            color: white;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .destination-hero-content h1 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .destination-hero-content .region {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 18px;
            opacity: 0.9;
        }

        /* Destination Content */
        .destination-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
            margin-bottom: 60px;
        }

        /* Main Content */
        .destination-main h2 {
            font-size: 28px;
            color: #1e3c3f;
            margin-bottom: 20px;
        }

        .destination-main p {
            color: #4a5568;
            margin-bottom: 20px;
            font-size: 16px;
            line-height: 1.8;
        }

        /* Sidebar */
        .destination-sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }

        .sidebar-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }

        .sidebar-card h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }

        .sidebar-card h3 i {
            color: #d98c2e;
        }

        .quick-facts {
            list-style: none;
        }

        .quick-facts li {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .quick-facts li:last-child {
            border-bottom: none;
        }

        .quick-facts i {
            width: 20px;
            color: #d98c2e;
        }

        .booking-cta {
            text-align: center;
        }

        .booking-cta .price {
            font-size: 36px;
            font-weight: 700;
            color: #1e3c3f;
            margin-bottom: 5px;
        }

        .booking-cta .price small {
            font-size: 14px;
            font-weight: 400;
            color: #718096;
        }

        .booking-cta .btn {
            width: 100%;
            padding: 15px;
            justify-content: center;
            margin: 15px 0;
        }

        .booking-note {
            font-size: 12px;
            color: #718096;
        }

        /* Related Packages */
        .related-packages {
            margin-bottom: 60px;
        }

        .related-packages h2 {
            font-size: 28px;
            color: #1e3c3f;
            margin-bottom: 25px;
        }

        .packages-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .package-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            text-decoration: none;
            color: inherit;
        }

        .package-card:hover {
            transform: translateY(-5px);
        }

        .package-image {
            height: 180px;
            overflow: hidden;
        }

        .package-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .package-card:hover .package-image img {
            transform: scale(1.1);
        }

        .package-content {
            padding: 20px;
        }

        .package-title {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 8px;
            font-family: 'Playfair Display', serif;
        }

        .package-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 10px;
            font-size: 13px;
            color: #718096;
        }

        .package-meta i {
            color: #d98c2e;
        }

        .package-price {
            font-size: 20px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .package-price small {
            font-size: 12px;
            font-weight: 400;
            color: #718096;
        }

        /* Footer */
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
            flex-wrap: wrap;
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

        /* Mobile Responsive */
        @media (max-width: 1024px) {
            .destination-content {
                grid-template-columns: 1fr;
            }
            
            .destination-sidebar {
                position: static;
            }
            
            .packages-grid {
                grid-template-columns: repeat(2, 1fr);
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

            .destination-hero {
                height: 400px;
            }

            .destination-hero-overlay {
                padding: 30px;
            }

            .destination-hero-content h1 {
                font-size: 36px;
            }

            .packages-grid {
                grid-template-columns: 1fr;
            }

            .whatsapp-float {
                bottom: 20px;
                right: 20px;
                width: 60px;
                height: 60px;
            }

            .whatsapp-float i {
                font-size: 30px;
            }

            .whatsapp-float .tooltip {
                display: none;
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

            .destination-hero {
                height: 300px;
            }

            .destination-hero-overlay {
                padding: 20px;
            }

            .destination-hero-content h1 {
                font-size: 28px;
            }

            .destination-hero-content .region {
                font-size: 14px;
            }

            .whatsapp-float {
                bottom: 15px;
                right: 15px;
                width: 55px;
                height: 55px;
            }

            .whatsapp-float i {
                font-size: 28px;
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
                <a href="destinations.php" class="nav-link active">Destinations</a>
                <a href="about.php" class="nav-link">About</a>
                <a href="contact.php" class="nav-link">Contact</a>
                <div class="nav-buttons">
                    <?php if(isset($_SESSION['user_id'])): ?>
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

    <!-- WhatsApp Floating Icon -->
    <a href="https://wa.me/254727037374?text=Hello%20JamboSafaris!%20I'm%20interested%20in%20<?php echo urlencode($destination['name']); ?>%20and%20would%20like%20more%20information." 
       class="whatsapp-float" 
       target="_blank" 
       rel="noopener noreferrer">
        <i class="fab fa-whatsapp"></i>
        <span class="tooltip">Chat with us on WhatsApp</span>
    </a>

    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="destinations.php">Destinations</a>
            <i class="fas fa-chevron-right"></i>
            <span><?php echo htmlspecialchars($destination['name']); ?></span>
        </div>

        <!-- Destination Hero -->
        <div class="destination-hero">
            <img src="<?php echo $destination['image']; ?>" alt="<?php echo htmlspecialchars($destination['name']); ?>">
            <div class="destination-hero-overlay">
                <div class="destination-hero-content">
                    <?php if($destination['is_popular']): ?>
                        <span class="destination-hero-badge">⭐ Popular Destination</span>
                    <?php endif; ?>
                    <h1><?php echo htmlspecialchars($destination['name']); ?></h1>
                    <div class="region">
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo htmlspecialchars($destination['region'] ?? 'Kenya'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="destination-content">
            <div class="destination-main">
                <h2>About <?php echo htmlspecialchars($destination['name']); ?></h2>
                <p><?php echo nl2br(htmlspecialchars($destination['description'] ?? 'No description available.')); ?></p>
            </div>

            <div class="destination-sidebar">
                <!-- Quick Facts Card -->
                <div class="sidebar-card">
                    <h3><i class="fas fa-info-circle"></i> Quick Facts</h3>
                    <ul class="quick-facts">
                        <li>
                            <i class="fas fa-map-pin"></i>
                            <span><strong>Region:</strong> <?php echo htmlspecialchars($destination['region'] ?? 'Kenya'); ?></span>
                        </li>
                        <li>
                            <i class="fas fa-calendar-alt"></i>
                            <span><strong>Added:</strong> <?php echo date('F Y', strtotime($destination['created_at'])); ?></span>
                        </li>
                    </ul>
                </div>

                <!-- Booking CTA Card -->
                <div class="sidebar-card booking-cta">
                    <h3><i class="fas fa-calendar-check"></i> Start Your Adventure</h3>
                    <p>Ready to explore <?php echo htmlspecialchars($destination['name']); ?>?</p>
                    <div class="price">
                        From KES 45,000 <small>per person</small>
                    </div>
                    <a href="packages.php?destination=<?php echo urlencode($destination['name']); ?>" class="btn btn-primary">
                        <i class="fas fa-search"></i> View Packages
                    </a>
                    <a href="contact.php" class="btn btn-outline" style="width: 100%; justify-content: center;">
                        <i class="fas fa-envelope"></i> Inquiry
                    </a>
                    <p class="booking-note">
                        <i class="fas fa-shield-alt"></i> 50% deposit to book, pay later
                    </p>
                </div>

                <!-- Contact Card -->
                <div class="sidebar-card">
                    <h3><i class="fas fa-phone-alt"></i> Need Help?</h3>
                    <p style="margin-bottom: 15px;">Our team is here to help you plan your perfect safari.</p>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="tel:<?php echo $contact_phone; ?>" style="text-decoration: none; color: #1e3c3f;">
                            <i class="fas fa-phone" style="color: #d98c2e; width: 20px;"></i>
                            <?php echo $contact_phone; ?>
                        </a>
                        <a href="mailto:<?php echo $contact_email; ?>" style="text-decoration: none; color: #1e3c3f;">
                            <i class="fas fa-envelope" style="color: #d98c2e; width: 20px;"></i>
                            <?php echo $contact_email; ?>
                        </a>
                        <a href="https://wa.me/254727037374" target="_blank" style="text-decoration: none; color: #1e3c3f;">
                            <i class="fab fa-whatsapp" style="color: #25d366; width: 20px;"></i>
                            0727 037374 (WhatsApp)
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Packages -->
        <?php if($related_packages && $related_packages->num_rows > 0): ?>
        <div class="related-packages">
            <h2>Safari Packages in <?php echo htmlspecialchars($destination['name']); ?></h2>
            <div class="packages-grid">
                <?php while($package = $related_packages->fetch_assoc()): ?>
                <a href="package-details.php?id=<?php echo $package['id']; ?>" class="package-card">
                    <div class="package-image">
                        <img src="<?php echo $package['featured_image']; ?>" alt="<?php echo htmlspecialchars($package['title']); ?>">
                    </div>
                    <div class="package-content">
                        <h3 class="package-title"><?php echo htmlspecialchars($package['title']); ?></h3>
                        <div class="package-meta">
                            <span><i class="fas fa-clock"></i> <?php echo $package['duration']; ?></span>
                        </div>
                        <div class="package-price">
                            KES <?php echo number_format($package['price']); ?> <small>per person</small>
                        </div>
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
                        <a href="<?php echo $facebook_url; ?>" class="social-link" target="_blank"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?php echo $instagram_url; ?>" class="social-link" target="_blank"><i class="fab fa-instagram"></i></a>
                        <a href="<?php echo $twitter_url; ?>" class="social-link" target="_blank"><i class="fab fa-twitter"></i></a>
                        <a href="<?php echo $youtube_url; ?>" class="social-link" target="_blank"><i class="fab fa-youtube"></i></a>
                        <a href="https://wa.me/254727037374" class="social-link" target="_blank" style="background: #25d366; color: white;">
                            <i class="fab fa-whatsapp"></i>
                        </a>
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
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo $contact_address; ?>
                        </li>
                        <li>
                            <i class="fas fa-phone-alt"></i>
                            <?php echo $contact_phone; ?>
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            <?php echo $contact_email; ?>
                        </li>
                        <li>
                            <i class="fab fa-whatsapp" style="color: #25d366;"></i>
                            <a href="https://wa.me/254727037374" style="color: #a0b8b8; text-decoration: none;">0727 037374 (WhatsApp)</a>
                        </li>
                        <li>
                            <i class="fas fa-clock"></i>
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

        // Click animation for WhatsApp button
        document.querySelector('.whatsapp-float').addEventListener('click', function(e) {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 200);
        });
    </script>
</body>
</html>