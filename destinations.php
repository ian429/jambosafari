<?php
// destinations.php - JamboSafaris Destinations Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Get filter parameters
$region_filter = isset($_GET['region']) ? $_GET['region'] : '';
$popular_filter = isset($_GET['popular']) ? true : false;

// Build query
$query = "SELECT * FROM destinations WHERE 1=1";
$params = [];
$types = "";

if(!empty($region_filter)) {
    $query .= " AND region = ?";
    $params[] = $region_filter;
    $types .= "s";
}

if($popular_filter) {
    $query .= " AND is_popular = 1";
}

$query .= " ORDER BY is_popular DESC, name ASC";

$stmt = $conn->prepare($query);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$destinations = $stmt->get_result();

// Get unique regions for filter
$regions = $conn->query("SELECT DISTINCT region FROM destinations WHERE region IS NOT NULL ORDER BY region");

// Get total count
$total_destinations = $destinations->num_rows;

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Destinations - JamboSafaris</title>
    <meta name="description" content="Explore Kenya's most breathtaking destinations. From the Masai Mara to Diani Beach, discover where your safari adventure begins.">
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

        /* ===== WHATSAPP FLOATING BUTTON ===== */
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

        /* ===== PAGE HEADER (FULL WIDTH BANNER) ===== */
        .page-header {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('https://images.unsplash.com/photo-1516426122078-c23e76319801?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: white;
            padding: 100px 0;
            text-align: center;
            width: 100vw;
            position: relative;
            left: 50%;
            right: 50%;
            margin-left: -50vw;
            margin-right: -50vw;
            margin-bottom: 50px;
        }

        .page-header .container {
            position: relative;
            z-index: 2;
        }

        .page-header h1 {
            font-size: 48px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }

        .page-header p {
            font-size: 18px;
            max-width: 700px;
            margin: 0 auto;
            opacity: 0.95;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
        }

        /* ===== LAYOUT ===== */
        .destinations-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
            margin-bottom: 60px;
        }

        /* ===== FILTERS SIDEBAR ===== */
        .filters-sidebar {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .filters-sidebar h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }

        .filter-group {
            margin-bottom: 25px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #1e3c3f;
            font-size: 14px;
        }

        .filter-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
        }

        .filter-group select:focus {
            outline: none;
            border-color: #d98c2e;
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

        .filter-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .filter-btn {
            flex: 1;
            padding: 12px;
            background: #d98c2e;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }

        .filter-btn:hover {
            background: #b37326;
        }

        .reset-btn {
            flex: 1;
            padding: 12px;
            background: #718096;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            transition: background 0.3s;
        }

        .reset-btn:hover {
            background: #4a5568;
        }

        /* ===== MAIN CONTENT ===== */
        .destinations-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .results-count {
            color: #4a5568;
            font-size: 15px;
        }

        .results-count span {
            font-weight: 700;
            color: #d98c2e;
        }

        /* ===== DESTINATIONS GRID ===== */
        .destinations-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .destination-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
            border: 1px solid #f0f0f0;
        }

        .destination-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(217, 140, 46, 0.15);
        }

        .destination-image {
            height: 220px;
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
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            z-index: 2;
        }

        .destination-content {
            padding: 22px;
        }

        .destination-name {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 8px;
            font-family: 'Playfair Display', serif;
        }

        .destination-region {
            display: inline-block;
            padding: 4px 12px;
            background: #f0f0f0;
            color: #4a5568;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .destination-description {
            color: #4a5568;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .view-packages {
            display: inline-block;
            color: #d98c2e;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }

        .view-packages i {
            transition: transform 0.3s;
        }

        .destination-card:hover .view-packages i {
            transform: translateX(5px);
        }

        /* ===== POPULAR DESTINATIONS SECTION ===== */
        .popular-section {
            margin-bottom: 50px;
        }

        .popular-section h2 {
            font-size: 28px;
            color: #1e3c3f;
            margin-bottom: 25px;
        }

        .popular-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .popular-card {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            height: 250px;
            text-decoration: none;
            color: white;
        }

        .popular-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .popular-card:hover img {
            transform: scale(1.1);
        }

        .popular-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.8));
            padding: 20px;
        }

        .popular-overlay h3 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .popular-overlay p {
            font-size: 14px;
            opacity: 0.9;
        }

        .popular-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: #d98c2e;
            color: white;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            z-index: 2;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            grid-column: 1/-1;
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            color: #718096;
        }

        .empty-state i {
            font-size: 60px;
            color: #cbd5e0;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 10px;
        }

        .empty-state p {
            margin-bottom: 25px;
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

        /* ===== MOBILE RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .destinations-layout {
                grid-template-columns: 1fr;
            }
            
            .filters-sidebar {
                position: static;
                margin-bottom: 30px;
            }
            
            .destinations-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            
            .popular-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .whatsapp-float {
                bottom: 30px;
                right: 30px;
                width: 65px;
                height: 65px;
            }

            .whatsapp-float i {
                font-size: 35px;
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

            .page-header {
                padding: 60px 0;
            }

            .page-header h1 {
                font-size: 36px;
            }
            
            .page-header p {
                font-size: 16px;
            }
            
            .destinations-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }

            .destination-image {
                height: 160px;
            }

            .destination-content {
                padding: 15px;
            }

            .destination-name {
                font-size: 18px;
            }

            .destination-description {
                font-size: 13px;
                -webkit-line-clamp: 2;
            }

            .popular-grid {
                grid-template-columns: 1fr;
            }

            .popular-card {
                height: 200px;
            }

            .destinations-header {
                flex-direction: column;
                align-items: flex-start;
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

            .page-header {
                padding: 50px 0;
            }
            
            .page-header h1 {
                font-size: 28px;
            }
            
            .destinations-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .destination-image {
                height: 180px;
            }

            .destination-name {
                font-size: 20px;
            }

            .popular-card {
                height: 180px;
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

    <!-- WhatsApp Floating Icon -->
    <a href="https://wa.me/254727037374?text=Hello%20JamboSafaris!%20I'm%20interested%20in%20your%20safari%20destinations%20and%20packages." 
       class="whatsapp-float" 
       target="_blank" 
       rel="noopener noreferrer">
        <i class="fab fa-whatsapp"></i>
        <span class="tooltip">Chat with us on WhatsApp</span>
    </a>

    <!-- Page Header - Full Width Banner with Working Image -->
    <section class="page-header">
        <div class="container">
            <h1>Explore Kenyan Destinations</h1>
            <p>From the savannas of the Masai Mara to the pristine beaches of Diani, discover the incredible diversity of Kenya's landscapes.</p>
        </div>
    </section>

    <div class="container">
        <!-- Popular Destinations Section (if any) -->
        <?php
        $popular_destinations = $conn->query("SELECT * FROM destinations WHERE is_popular = 1 ORDER BY name ASC LIMIT 4");
        if($popular_destinations && $popular_destinations->num_rows > 0):
        ?>
        <div class="popular-section">
            <h2>Popular Destinations</h2>
            <div class="popular-grid">
                <?php while($pop = $popular_destinations->fetch_assoc()): ?>
                <a href="destination.php?id=<?php echo $pop['id']; ?>" class="popular-card">
                    <img src="<?php echo $pop['image']; ?>" alt="<?php echo htmlspecialchars($pop['name']); ?>">
                    <div class="popular-badge">Popular</div>
                    <div class="popular-overlay">
                        <h3><?php echo htmlspecialchars($pop['name']); ?></h3>
                        <p><?php echo htmlspecialchars($pop['region']); ?></p>
                    </div>
                </a>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="destinations-layout">
            <!-- Filters Sidebar -->
            <aside class="filters-sidebar">
                <h3><i class="fas fa-filter"></i> Filter Destinations</h3>
                
                <form method="GET" action="destinations.php">
                    <div class="filter-group">
                        <label>Region</label>
                        <select name="region">
                            <option value="">All Regions</option>
                            <?php 
                            if($regions && $regions->num_rows > 0):
                                while($reg = $regions->fetch_assoc()): 
                            ?>
                                <option value="<?php echo htmlspecialchars($reg['region']); ?>" <?php echo $region_filter == $reg['region'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($reg['region']); ?>
                                </option>
                            <?php 
                                endwhile;
                            endif; 
                            ?>
                        </select>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" name="popular" id="popular" <?php echo $popular_filter ? 'checked' : ''; ?>>
                        <label for="popular">Show popular only</label>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="filter-btn">Apply Filters</button>
                        <a href="destinations.php" class="reset-btn">Reset</a>
                    </div>
                </form>
            </aside>

            <!-- Main Content -->
            <main>
                <!-- Header with Results -->
                <div class="destinations-header">
                    <div class="results-count">
                        Showing <span><?php echo $total_destinations; ?></span> destination<?php echo $total_destinations != 1 ? 's' : ''; ?>
                    </div>
                </div>

                <!-- Destinations Grid -->
                <div class="destinations-grid">
                    <?php if($destinations && $destinations->num_rows > 0): ?>
                        <?php while($dest = $destinations->fetch_assoc()): ?>
                            <a href="destination.php?id=<?php echo $dest['id']; ?>" class="destination-card">
                                <div class="destination-image">
                                    <img src="<?php echo $dest['image']; ?>" alt="<?php echo htmlspecialchars($dest['name']); ?>">
                                    <?php if($dest['is_popular']): ?>
                                        <div class="destination-badge">Popular</div>
                                    <?php endif; ?>
                                </div>
                                <div class="destination-content">
                                    <h3 class="destination-name"><?php echo htmlspecialchars($dest['name']); ?></h3>
                                    <span class="destination-region"><?php echo htmlspecialchars($dest['region']); ?></span>
                                    <p class="destination-description"><?php echo htmlspecialchars($dest['description']); ?></p>
                                    <span class="view-packages">View Packages <i class="fas fa-arrow-right"></i></span>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-map-marked-alt"></i>
                            <h3>No Destinations Found</h3>
                            <p>We couldn't find any destinations matching your criteria. Try adjusting your filters.</p>
                            <a href="destinations.php" class="btn btn-primary">View All Destinations</a>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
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

        // Optional: Add click animation to WhatsApp button
        document.querySelector('.whatsapp-float').addEventListener('click', function(e) {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 200);
        });
    </script>
</body>
</html>