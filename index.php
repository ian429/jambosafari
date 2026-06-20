<?php
// index.php - JamboSafaris Professional Landing Page
require_once 'db_connection.php';
session_start();

// Check if maintenance mode is enabled
$maintenance_mode = false;
$settings_result = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'maintenance_mode'");
if($settings_result && $settings_result->num_rows > 0) {
    $maintenance_mode = $settings_result->fetch_assoc()['setting_value'] == '1';
}

// Check if user is admin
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

// If maintenance mode is on and user is not admin, show maintenance page
if($maintenance_mode && !$is_admin) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Maintenance Mode - JamboSafaris</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            body {
                font-family: 'Montserrat', sans-serif;
                background: #f5f2eb;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                text-align: center;
                padding: 20px;
            }
            .maintenance-container {
                background: white;
                padding: 50px;
                border-radius: 20px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                max-width: 500px;
            }
            .maintenance-container i {
                font-size: 80px;
                color: #d98c2e;
                margin-bottom: 20px;
            }
            .maintenance-container h1 {
                color: #1e3c3f;
                margin-bottom: 20px;
                font-family: 'Playfair Display', serif;
            }
            .maintenance-container p {
                color: #4a5568;
                line-height: 1.6;
            }
        </style>
    </head>
    <body>
        <div class="maintenance-container">
            <i class="fas fa-tools"></i>
            <h1>Under Maintenance</h1>
            <p>We're currently performing scheduled maintenance to improve your experience. Please check back soon.</p>
        </div>
    </body>
    </html>
    <?php
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>JamboSafaris - Authentic Kenyan Safari Experiences | Local & International Tours</title>
    <meta name="description" content="Discover Kenya with JamboSafaris. Curated safari packages for international and local travelers. Book with 50% deposit, pay the rest later.">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Botpress Chatbot Integration - Mobile Optimized -->
    <script src="https://cdn.botpress.cloud/webchat/v3.6/inject.js"></script>
    <script src="https://files.bpcontent.cloud/2026/03/06/14/20260306142102-1FCE5A4F.js" defer></script>

    <!-- Optimized Botpress Styling for Desktop & Mobile -->
    <style>
        /* Default desktop styling */
        .bp-widget-web {
            width: 380px !important;
            height: 550px !important;
            max-width: 90vw !important;
            max-height: 80vh !important;
            bottom: 20px !important;
            right: 20px !important;
            position: fixed !important;
            z-index: 9999 !important;
            border-radius: 16px !important;
            overflow: hidden !important;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2) !important;
            transition: all 0.3s ease !important;
        }
        
        /* Style the chat button */
        .bpw-chat-button {
            background-color: #d98c2e !important;
            width: 60px !important;
            height: 60px !important;
            bottom: 20px !important;
            right: 20px !important;
            box-shadow: 0 4px 15px rgba(217, 140, 46, 0.4) !important;
            transition: transform 0.2s !important;
        }
        
        .bpw-chat-button:hover {
            transform: scale(1.1) !important;
        }
        
        /* Adjust WhatsApp button */
        .whatsapp-float {
            bottom: 100px !important;
            right: 20px !important;
            z-index: 9998 !important;
        }
        
        /* Tablet Styles */
        @media (max-width: 1024px) and (min-width: 769px) {
            .bp-widget-web {
                width: 350px !important;
                height: 500px !important;
                bottom: 20px !important;
                right: 20px !important;
            }
            
            .whatsapp-float {
                bottom: 90px !important;
            }
        }
        
        /* Mobile Styles - KEEP AS WIDGET, NOT FULLSCREEN */
        @media (max-width: 768px) {
            .bp-widget-web {
                width: 340px !important;
                height: 500px !important;
                max-width: 90% !important;
                max-height: 70vh !important;
                bottom: 80px !important;
                right: 10px !important;
                left: auto !important;
                border-radius: 16px !important;
                box-shadow: 0 10px 30px rgba(0,0,0,0.25) !important;
                /* NOT fullscreen - still a floating window */
            }
            
            /* Smaller chat button on mobile */
            .bpw-chat-button {
                width: 55px !important;
                height: 55px !important;
                bottom: 15px !important;
                right: 15px !important;
            }
            
            /* Adjust WhatsApp button for mobile */
            .whatsapp-float {
                bottom: 85px !important;
                right: 15px !important;
                width: 50px !important;
                height: 50px !important;
            }
            
            .whatsapp-float i {
                font-size: 24px !important;
            }
        }
        
        /* Small phones */
        @media (max-width: 480px) {
            .bp-widget-web {
                width: 300px !important;
                height: 450px !important;
                bottom: 75px !important;
                right: 5px !important;
            }
            
            .whatsapp-float {
                bottom: 80px !important;
            }
        }
        
        /* Extra small phones */
        @media (max-width: 360px) {
            .bp-widget-web {
                width: 280px !important;
                height: 400px !important;
            }
        }
        
        /* Ensure iframe fills container */
        .bp-widget-web iframe {
            width: 100% !important;
            height: 100% !important;
            border: none !important;
        }
    </style>
    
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
            line-height: 1.5;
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

        /* ===== MAINTENANCE BANNER FOR ADMINS ===== */
        <?php if($maintenance_mode && $is_admin): ?>
        .maintenance-banner {
            background: #fef3c7;
            border: 2px solid #d98c2e;
            color: #92400e;
            padding: 12px 20px;
            margin-top: 71px;
            text-align: center;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .maintenance-banner i {
            color: #d98c2e;
        }
        <?php endif; ?>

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
            z-index: 998;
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

        /* ===== NAVIGATION ===== */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            z-index: 1000;
            padding: 8px 0;
        }

        .navbar .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* ===== LOGO WITH GRADIENT COLORS ===== */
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

        /* ===== HERO SECTION ===== */
        .hero {
            margin-top: 71px;
            position: relative;
            height: 600px;
            overflow: hidden;
        }

        .hero-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 50%, rgba(0,0,0,0.2) 100%);
            z-index: 2;
        }

        .hero-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            color: white;
            z-index: 3;
            width: 90%;
            max-width: 900px;
        }

        .hero-badge {
            display: inline-block;
            background: rgba(217, 140, 46, 0.9);
            color: white;
            padding: 8px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 20px;
            backdrop-filter: blur(4px);
        }

        .hero-content h1 {
            font-size: 56px;
            font-weight: 800;
            margin-bottom: 16px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            line-height: 1.2;
        }

        .hero-content p {
            font-size: 18px;
            margin-bottom: 28px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-cta {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: white;
            color: #1e3c3f;
            padding: 16px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.3s;
            box-shadow: 0 20px 30px rgba(0,0,0,0.2);
        }

        .hero-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 25px 40px rgba(0,0,0,0.3);
            background: #d98c2e;
            color: white;
        }

        /* ===== INTRODUCTION ===== */
        .intro {
            padding: 70px 0 50px;
            background: white;
            text-align: center;
        }

        .intro h2 {
            font-size: 42px;
            color: #1e3c3f;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
        }

        .intro h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: #d98c2e;
        }

        .intro p {
            max-width: 800px;
            margin: 30px auto 0;
            color: #4a5568;
            font-size: 18px;
            line-height: 1.7;
        }

        /* ===== FEATURED PACKAGES ===== */
        .featured-packages {
            padding: 50px 0 70px;
            background: #f5f2eb;
        }

        .section-header {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 40px;
        }

        .section-subtitle {
            color: #d98c2e;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .section-title {
            font-size: 42px;
            color: #1e3c3f;
            margin-bottom: 16px;
            line-height: 1.3;
        }

        .packages-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-bottom: 40px;
        }

        .package-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 30px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border: 1px solid #f0f0f0;
        }

        .package-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 40px rgba(217, 140, 46, 0.15);
        }

        .package-image {
            height: 160px;
            overflow: hidden;
            position: relative;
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

        .package-badge {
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

        .package-content {
            padding: 16px;
        }

        .package-title {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 4px;
            font-family: 'Playfair Display', serif;
        }

        .package-duration {
            color: #d98c2e;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .package-description {
            color: #4a5568;
            font-size: 13px;
            margin-bottom: 10px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .package-price-row {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 10px;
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

        .package-deposit {
            background: #e8f0fe;
            padding: 6px 8px;
            border-radius: 6px;
            font-size: 11px;
            color: #1e3c3f;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .package-btn {
            display: block;
            text-align: center;
            background: #d98c2e;
            color: white;
            padding: 8px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 12px;
            transition: all 0.3s;
        }

        .package-btn:hover {
            background: #b37326;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(217, 140, 46, 0.3);
        }

        .view-all {
            text-align: center;
        }

        .view-all a {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #d98c2e;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            transition: gap 0.3s;
        }

        .view-all a:hover {
            gap: 15px;
            color: #b37326;
        }

        .no-packages {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 16px;
            color: #718096;
            font-size: 16px;
            grid-column: 1/-1;
        }

        /* ===== WHY CHOOSE US ===== */
        .why-us {
            padding: 70px 0;
            background: white;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-top: 40px;
        }

        .feature-item {
            text-align: center;
            padding: 30px 20px;
            background: #f8fafc;
            border-radius: 20px;
            transition: all 0.3s;
        }

        .feature-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 30px rgba(0,0,0,0.05);
        }

        .feature-icon {
            width: 70px;
            height: 70px;
            background: #d98c2e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 30px;
            color: white;
        }

        .feature-item h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 10px;
        }

        .feature-item p {
            color: #4a5568;
            font-size: 14px;
            line-height: 1.6;
        }

        /* ===== TESTIMONIALS ===== */
        .testimonials {
            padding: 70px 0;
            background: #f5f2eb;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 40px;
        }

        .testimonial-card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            position: relative;
            border: 1px solid #f0f0f0;
        }

        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: 10px;
            left: 20px;
            font-size: 80px;
            color: #d98c2e;
            opacity: 0.2;
            font-family: serif;
        }

        .testimonial-text {
            color: #2d2d2d;
            line-height: 1.7;
            margin-bottom: 20px;
            font-style: italic;
            position: relative;
            z-index: 2;
            font-size: 15px;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .author-avatar {
            width: 45px;
            height: 45px;
            background: #d98c2e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
        }

        .author-info h4 {
            font-size: 15px;
            color: #1e3c3f;
            margin-bottom: 4px;
        }

        .author-info p {
            color: #718096;
            font-size: 13px;
        }

        /* ===== CTA SECTION ===== */
        .cta {
            padding: 70px 0;
            background: linear-gradient(135deg, #1e3c3f 0%, #2d5a5f 100%);
            position: relative;
            overflow: hidden;
        }

        .cta::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 80%;
            height: 200%;
            background: radial-gradient(circle, rgba(217,140,46,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .cta .container {
            position: relative;
            z-index: 2;
            text-align: center;
            color: white;
        }

        .cta h2 {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 20px;
        }

        .cta p {
            font-size: 18px;
            margin-bottom: 40px;
            opacity: 0.9;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }

        .cta-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .cta .btn-primary {
            background: white;
            color: #1e3c3f;
            box-shadow: 0 20px 30px rgba(0,0,0,0.2);
            padding: 16px 40px;
            font-size: 16px;
        }

        .cta .btn-primary:hover {
            background: #d98c2e;
            color: white;
            transform: translateY(-5px);
            box-shadow: 0 30px 40px rgba(0,0,0,0.3);
        }

        .cta .btn-outline {
            border: 2px solid white;
            color: white;
            background: transparent;
            padding: 16px 40px;
            font-size: 16px;
        }

        .cta .btn-outline:hover {
            background: white;
            color: #1e3c3f;
            transform: translateY(-5px);
        }

        /* ===== FOOTER ===== */
        .footer {
            background: #0f2a2d;
            color: white;
            padding: 60px 0 30px;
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
            .hero-content h1 {
                font-size: 48px;
            }
            
            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .testimonials-grid {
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

            .hero {
                height: 450px;
                margin-top: 71px;
            }
            
            .hero-content h1 {
                font-size: 36px;
            }
            
            .hero-content p {
                font-size: 16px;
                margin-bottom: 20px;
            }
            
            .hero-cta {
                padding: 14px 32px;
                font-size: 15px;
            }

            .hero-badge {
                font-size: 12px;
                padding: 6px 18px;
                margin-bottom: 15px;
            }

            .intro {
                padding: 50px 0 40px;
            }

            .intro h2 {
                font-size: 32px;
            }

            .intro p {
                font-size: 16px;
            }

            .section-title {
                font-size: 32px;
            }

            .packages-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .package-image {
                height: 120px;
            }

            .package-content {
                padding: 12px;
            }

            .package-title {
                font-size: 15px;
                margin-bottom: 6px;
            }

            .package-duration {
                font-size: 11px;
                margin-bottom: 6px;
            }

            .package-description {
                font-size: 11px;
                margin-bottom: 8px;
                -webkit-line-clamp: 2;
                line-height: 1.4;
            }

            .package-price-row {
                margin-bottom: 8px;
            }

            .package-price {
                font-size: 16px;
            }

            .package-price small {
                font-size: 10px;
            }

            .package-deposit {
                padding: 6px 8px;
                font-size: 10px;
                margin-bottom: 10px;
            }

            .package-btn {
                padding: 8px;
                font-size: 11px;
            }

            .features-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }

            .feature-item {
                padding: 20px 15px;
            }

            .feature-icon {
                width: 55px;
                height: 55px;
                font-size: 24px;
                margin-bottom: 15px;
            }

            .feature-item h3 {
                font-size: 15px;
            }

            .feature-item p {
                font-size: 13px;
            }

            .testimonials-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .testimonial-card {
                padding: 25px;
            }

            .cta {
                padding: 50px 0;
            }

            .cta h2 {
                font-size: 32px;
            }
            
            .cta p {
                font-size: 16px;
                margin-bottom: 30px;
            }

            .cta-buttons {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }
            
            .cta .btn-primary,
            .cta .btn-outline {
                width: 100%;
                text-align: center;
                justify-content: center;
                padding: 14px 30px;
                font-size: 15px;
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
            .hero {
                height: 400px;
            }
            
            .hero-content h1 {
                font-size: 28px;
            }
            
            .hero-content p {
                font-size: 15px;
            }
            
            .hero-cta {
                padding: 12px 28px;
                font-size: 14px;
            }

            .logo-image {
                height: 40px;
            }

            .logo-text {
                font-size: 20px;
            }

            .packages-grid {
                gap: 10px;
            }

            .package-image {
                height: 100px;
            }

            .package-content {
                padding: 10px;
            }

            .package-title {
                font-size: 14px;
            }

            .package-duration {
                font-size: 10px;
            }

            .package-description {
                font-size: 10px;
                margin-bottom: 6px;
            }

            .package-price {
                font-size: 15px;
            }

            .package-deposit {
                font-size: 9px;
                padding: 5px 6px;
            }

            .package-btn {
                font-size: 10px;
                padding: 6px;
            }

            .footer-grid > div {
                min-width: 240px;
            }
        }
    </style>
</head>
<body>
    <?php if($maintenance_mode && $is_admin): ?>
    <div class="maintenance-banner">
        <i class="fas fa-tools"></i>
        <span>Maintenance Mode is ACTIVE. Only admins can see the site. Regular users will see a maintenance page.</span>
        <a href="admin_settings.php" style="color: #92400e; text-decoration: underline; margin-left: 10px;">Disable</a>
    </div>
    <?php endif; ?>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">
                <div class="logo-image">
                    <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris Eco-Tours">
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
    <a href="https://wa.me/254727037374?text=Hello%20JamboSafaris!%20I'm%20interested%20in%20booking%20a%20safari.%20Can%20you%20help%20me%20with%20more%20information%3F" 
       class="whatsapp-float" 
       target="_blank" 
       rel="noopener noreferrer">
        <i class="fab fa-whatsapp"></i>
        <span class="tooltip">Chat with us on WhatsApp</span>
    </a>

    <!-- Hero Section -->
    <section class="hero">
        <img src="https://images.unsplash.com/photo-1516426122078-c23e76319801?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
             alt="Kenyan Safari" 
             class="hero-image">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <div class="hero-badge">🇰🇪 AUTHENTIC KENYAN EXPERIENCES</div>
            <h1>Discover the Wild Beauty of Kenya</h1>
            <p>Curated safari packages for international & local adventurers. Book with just 50% deposit.</p>
            <a href="packages.php" class="hero-cta">
                Explore Packages
                <span>→</span>
            </a>
        </div>
    </section>

    <!-- Introduction -->
    <section class="intro">
        <div class="container">
            <h2>Welcome to JamboSafaris</h2>
            <p>We're a Kenyan tour company dedicated to showing you the real Africa. From the iconic Maasai Mara to pristine Diani beaches, we craft unforgettable experiences for both international visitors and locals looking to explore their own backyard.</p>
        </div>
    </section>

    <!-- Featured Packages -->
    <section class="featured-packages">
        <div class="container">
            <div class="section-header">
                <div class="section-subtitle">POPULAR CHOICES</div>
                <h2 class="section-title">Featured Safari Packages</h2>
                <p>Hand-picked experiences for every type of traveler</p>
            </div>
            
            <div class="packages-grid">
                <?php
                // Fetch featured packages from database ONLY
                $stmt = $conn->prepare("SELECT * FROM packages WHERE is_featured = 1 AND is_published = 1 ORDER BY created_at DESC LIMIT 3");
                $stmt->execute();
                $featured_packages = $stmt->get_result();
                
                if($featured_packages->num_rows > 0):
                    while($package = $featured_packages->fetch_assoc()):
                ?>
                <div class="package-card">
                    <div class="package-image">
                        <img src="<?php echo htmlspecialchars($package['featured_image']); ?>" 
                             alt="<?php echo htmlspecialchars($package['title']); ?>">
                        <div class="package-badge"><?php echo htmlspecialchars($package['badge_text'] ?? 'Featured'); ?></div>
                    </div>
                    <div class="package-content">
                        <h3 class="package-title"><?php echo htmlspecialchars($package['title']); ?></h3>
                        <div class="package-duration">
                            <span>⏱️</span> <?php echo htmlspecialchars($package['duration']); ?>
                        </div>
                        <p class="package-description"><?php echo htmlspecialchars($package['short_description']); ?></p>
                        <div class="package-price-row">
                            <span class="package-price">KES <?php echo number_format($package['price']); ?></span>
                            <small>per person</small>
                        </div>
                        <div class="package-deposit">
                            <span>💰</span> Pay only 50% (KES <?php echo number_format($package['price']/2); ?>) to book
                        </div>
                        <a href="package-details.php?id=<?php echo $package['id']; ?>" class="package-btn">
                            View Details
                        </a>
                    </div>
                </div>
                <?php 
                    endwhile;
                else:
                ?>
                <div class="no-packages">
                    <p>No featured packages available yet. Check back soon!</p>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="view-all">
                <a href="packages.php">
                    View All Packages
                    <span>→</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="why-us">
        <div class="container">
            <div class="section-header">
                <div class="section-subtitle">WHY JAMBOSAFARIS</div>
                <h2 class="section-title">The JamboSafaris Difference</h2>
                <p>What makes us the preferred choice for travelers</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-item">
                    <div class="feature-icon">🌍</div>
                    <h3>Local Expertise</h3>
                    <p>Born and raised in Kenya – we know the hidden gems and authentic experiences.</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">✈️</div>
                    <h3>Tailor-Made Packages</h3>
                    <p>Flexible itineraries crafted to suit your preferences and budget.</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">💰</div>
                    <h3>50% Deposit</h3>
                    <p>Secure your booking with just half payment. Pay the rest later.</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">🛡️</div>
                    <h3>24/7 Support</h3>
                    <p>We're here for you throughout your journey, anytime you need us.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="testimonials">
        <div class="container">
            <div class="section-header">
                <div class="section-subtitle">TRAVELER STORIES</div>
                <h2 class="section-title">What Our Guests Say</h2>
                <p>Real experiences from real travelers</p>
            </div>
            
            <div class="testimonials-grid">
                <div class="testimonial-card">
                    <p class="testimonial-text">"An unforgettable experience! The team at JamboSafaris took care of every detail, and the half-payment option made booking so easy. Our guide was knowledgeable and friendly."</p>
                    <div class="testimonial-author">
                        <div class="author-avatar">SM</div>
                        <div class="author-info">
                            <h4>Sarah Mitchell</h4>
                            <p>United Kingdom</p>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <p class="testimonial-text">"As a local from Nairobi, I discovered places I never knew existed. Perfect weekend getaway packages. Highly recommended for Kenyans wanting to explore their country!"</p>
                    <div class="testimonial-author">
                        <div class="author-avatar">JK</div>
                        <div class="author-info">
                            <h4>James Kariuki</h4>
                            <p>Nairobi, Kenya</p>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <p class="testimonial-text">"The Masai Mara package exceeded expectations. Luxury camp, incredible wildlife sightings, and seamless booking. Already planning my next trip with JamboSafaris!"</p>
                    <div class="testimonial-author">
                        <div class="author-avatar">CR</div>
                        <div class="author-info">
                            <h4>Carlos Rodriguez</h4>
                            <p>Spain</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <h2>Ready for Your Kenyan Adventure?</h2>
            <p>Secure your spot with just 50% deposit. Flexible dates and instant confirmation. Join hundreds of satisfied travelers who've experienced Kenya with us.</p>
            <div class="cta-buttons">
                <a href="packages.php" class="btn btn-primary">Browse Packages</a>
                <a href="contact.php" class="btn btn-outline">Contact Us</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <div class="footer-logo">
                        <div class="footer-logo-image">
                            <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris Eco-Tours">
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
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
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