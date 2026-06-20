<?php
// contact.php - JamboSafaris Contact Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

$success = '';
$error = '';

// Get user data if logged in (for pre-filling form)
$user = null;
$user_id = null;
if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
}

// Handle contact form submission
if(isset($_POST['send_message'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    // Validation
    if(empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = "Please fill in all required fields.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // INSERT INTO CONTACT_MESSAGES TABLE (THIS WAS MISSING)
        $insert = $conn->prepare("INSERT INTO contact_messages (full_name, email_address, phone_number, subject_line, message_content, user_id, ip_address, user_agent, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'unread')");
        $insert->bind_param("sssssiss", $name, $email, $phone, $subject, $message, $user_id, $ip_address, $user_agent);
        
        if($insert->execute()) {
            // Create notification for admin (you already had this)
            $notif = $conn->prepare("INSERT INTO notifications (type, message, link) VALUES (?, ?, ?)");
            $type = 'contact';
            $notif_message = "New contact message from {$name}: {$subject}";
            $link = 'admin_contacts.php';
            $notif->bind_param("sss", $type, $notif_message, $link);
            $notif->execute();
            
            $success = "Thank you for contacting us! We'll get back to you within 24 hours.";
        } else {
            $error = "There was an error sending your message. Please try again.";
        }
        
        // Optional: Send email (commented out for now)
        /*
        $to = "info@jambosafaris.co.ke";
        $headers = "From: " . $email . "\r\n";
        $headers .= "Reply-To: " . $email . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        mail($to, $subject, $message, $headers);
        */
    }
}

// Get contact information from settings if available
$settings = [];
$settings_result = $conn->query("SELECT setting_key, setting_value FROM settings");
if($settings_result) {
    while($row = $settings_result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Default contact info if not in settings
$contact_email = $settings['contact_email'] ?? 'info@jambosafaris.co.ke';
$contact_phone = $settings['contact_phone'] ?? '+254 700 123 456';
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
    <title>Contact Us - JamboSafaris</title>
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
            overflow-x: hidden;
        }

        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        h1, h2, h3, h4 {
            font-family: 'Playfair Display', serif;
        }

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

        /* Page Header - WITH IMAGE like homepage */
        .page-header {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1516426122078-c23e76319801?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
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
            font-size: 56px;
            font-weight: 800;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }

        .page-header p {
            font-size: 20px;
            max-width: 700px;
            margin: 0 auto;
            opacity: 0.95;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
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

        /* Tooltip for WhatsApp */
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

        /* Contact Grid */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 60px;
        }

        /* Contact Info Cards - 2 per row on ALL devices */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .info-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            height: 100%;
            text-align: center;
        }

        .info-card:hover {
            transform: translateY(-5px);
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: #fef3c7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #d98c2e;
            font-size: 20px;
            margin: 0 auto 12px;
        }

        .info-card h3 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 8px;
        }

        .info-card p {
            color: #718096;
            font-size: 13px;
            line-height: 1.5;
            word-break: break-word;
        }

        .info-card a {
            color: #718096;
            text-decoration: none;
            transition: color 0.3s;
            font-size: 13px;
        }

        .info-card a:hover {
            color: #d98c2e;
        }

        /* Social Links */
        .social-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-top: 15px;
        }

        .social-section h3 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .social-section h3 i {
            color: #d98c2e;
        }

        .social-links {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .social-link {
            width: 45px;
            height: 45px;
            background: #f8fafc;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1e3c3f;
            text-decoration: none;
            font-size: 18px;
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
        }

        .social-link:hover {
            background: #d98c2e;
            color: white;
            transform: translateY(-3px);
        }

        /* Map */
        .map-container {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-top: 20px;
        }

        .map-container iframe {
            width: 100%;
            height: 250px;
            border: none;
        }

        /* Contact Form */
        .form-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .form-card h2 {
            font-size: 28px;
            color: #1e3c3f;
            margin-bottom: 30px;
        }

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

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e3c3f;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #d98c2e;
            box-shadow: 0 0 0 3px rgba(217, 140, 46, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .required::after {
            content: '*';
            color: #d98c2e;
            margin-left: 4px;
        }

        .form-footer {
            margin-top: 30px;
        }

        /* FAQ Section */
        .faq-section {
            margin-top: 60px;
            margin-bottom: 60px;
        }

        .faq-section h2 {
            font-size: 32px;
            color: #1e3c3f;
            text-align: center;
            margin-bottom: 40px;
        }

        .faq-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .faq-item {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .faq-item:hover {
            transform: translateY(-5px);
        }

        .faq-item h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .faq-item h3 i {
            color: #d98c2e;
        }

        .faq-item p {
            color: #4a5568;
            font-size: 14px;
            line-height: 1.7;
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

        .footer h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 20px;
            color: white;
            font-family: 'Montserrat', sans-serif;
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
            .page-header h1 {
                font-size: 48px;
            }
            
            .contact-grid {
                grid-template-columns: 1fr;
            }

            .faq-grid {
                grid-template-columns: 1fr;
            }

            .whatsapp-float {
                bottom: 20px;
                right: 20px;
                width: 60px;
                height: 60px;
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
                padding: 70px 0;
            }

            .page-header h1 {
                font-size: 36px;
            }

            .page-header p {
                font-size: 18px;
            }

            /* Info cards remain 2 per row on mobile */
            .info-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .info-card {
                padding: 15px 10px;
            }

            .info-icon {
                width: 45px;
                height: 45px;
                font-size: 18px;
                margin-bottom: 10px;
            }

            .info-card h3 {
                font-size: 14px;
            }

            .info-card p {
                font-size: 12px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .form-card {
                padding: 30px 20px;
            }

            .form-card h2 {
                font-size: 24px;
            }

            .social-links {
                justify-content: center;
            }

            .map-container iframe {
                height: 200px;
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

            .whatsapp-float .tooltip {
                display: none;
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

            .page-header p {
                font-size: 16px;
            }

            /* Still 2 per row on very small screens */
            .info-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .info-card {
                padding: 12px 8px;
            }

            .info-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }

            .info-card h3 {
                font-size: 13px;
            }

            .info-card p {
                font-size: 11px;
            }

            .footer-grid > div {
                min-width: 240px;
            }

            .whatsapp-float {
                bottom: 15px;
                right: 15px;
                width: 55px;
                height: 55px;
            }

            .whatsapp-float i {
                font-size: 30px;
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
                <a href="contact.php" class="nav-link active">Contact</a>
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
    <a href="https://wa.me/254727037374?text=Hello%20JamboSafaris!%20I'm%20interested%20in%20your%20safari%20packages." 
       class="whatsapp-float" 
       target="_blank" 
       rel="noopener noreferrer">
        <i class="fab fa-whatsapp"></i>
        <span class="tooltip">Chat with us on WhatsApp</span>
    </a>

    <!-- Page Header - WITH IMAGE like homepage -->
    <section class="page-header">
        <div class="container">
            <h1>Contact Us</h1>
            <p>We'd love to hear from you. Get in touch with our team for any inquiries or assistance.</p>
        </div>
    </section>

    <div class="container">
        <!-- Contact Grid -->
        <div class="contact-grid">
            <!-- Left Column - Contact Info Cards (2 per row on ALL devices) -->
            <div>
                <div class="info-grid">
                    <!-- Visit Us Card -->
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <h3>Visit Us</h3>
                        <p><?php echo $contact_address; ?></p>
                    </div>

                    <!-- Call Us Card -->
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                        <h3>Call Us</h3>
                        <p><a href="tel:<?php echo str_replace(' ', '', $contact_phone); ?>"><?php echo $contact_phone; ?></a></p>
                    </div>

                    <!-- Email Us Card -->
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-envelope"></i></div>
                        <h3>Email Us</h3>
                        <p><a href="mailto:<?php echo $contact_email; ?>"><?php echo $contact_email; ?></a></p>
                    </div>

                    <!-- Business Hours Card -->
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-clock"></i></div>
                        <h3>Hours</h3>
                        <p>Mon-Sat: 8am-6pm</p>
                        <p>Sun: Closed</p>
                    </div>
                </div>

                <!-- Social Links Section -->
                <div class="social-section">
                    <h3><i class="fas fa-share-alt"></i> Follow Us</h3>
                    <div class="social-links">
                        <a href="<?php echo $facebook_url; ?>" class="social-link" target="_blank"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?php echo $instagram_url; ?>" class="social-link" target="_blank"><i class="fab fa-instagram"></i></a>
                        <a href="<?php echo $twitter_url; ?>" class="social-link" target="_blank"><i class="fab fa-twitter"></i></a>
                        <a href="<?php echo $youtube_url; ?>" class="social-link" target="_blank"><i class="fab fa-youtube"></i></a>
                        <!-- Added WhatsApp to social links as well -->
                        <a href="https://wa.me/254727037374" class="social-link" target="_blank" style="background: #25d366; color: white; border-color: #25d366;">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>

                <!-- Map -->
                <div class="map-container">
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d127034.45752681256!2d39.51220455!3d-4.3166667!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x181639f7c9f7c7c7%3A0x7c7c7c7c7c7c7c7c!2sDiani%20Beach!5e0!3m2!1sen!2ske!4v1234567890" 
                        allowfullscreen="" 
                        loading="lazy">
                    </iframe>
                </div>
            </div>

            <!-- Right Column - Contact Form -->
            <div class="form-card">
                <h2>Send us a Message</h2>
                
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="required">Your Name</label>
                            <input type="text" name="name" value="<?php echo isset($user['full_name']) ? htmlspecialchars($user['full_name']) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="required">Email Address</label>
                            <input type="email" name="email" value="<?php echo isset($user['email']) ? htmlspecialchars($user['email']) : ''; ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Phone Number (Optional)</label>
                        <input type="tel" name="phone" value="<?php echo isset($user['phone']) ? htmlspecialchars($user['phone']) : ''; ?>" placeholder="+254 ...">
                    </div>

                    <div class="form-group">
                        <label class="required">Subject</label>
                        <input type="text" name="subject" required>
                    </div>

                    <div class="form-group">
                        <label class="required">Message</label>
                        <textarea name="message" placeholder="How can we help you?" required></textarea>
                    </div>

                    <div class="form-footer">
                        <button type="submit" name="send_message" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </div>
                </form>

                <p style="margin-top: 20px; font-size: 13px; color: #718096;">
                    <i class="fas fa-lock"></i> Your information is safe with us. We'll respond within 24 hours.
                </p>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="faq-section">
            <h2>Frequently Asked Questions</h2>
            <div class="faq-grid">
                <div class="faq-item">
                    <h3><i class="fas fa-question-circle"></i> How do I book a safari?</h3>
                    <p>Browse our packages, select your preferred safari, and click "Book Now". You'll need to create an account and pay a 50% deposit to confirm your booking.</p>
                </div>

                <div class="faq-item">
                    <h3><i class="fas fa-question-circle"></i> What's your cancellation policy?</h3>
                    <p>Cancellations made 14+ days before travel receive full refund. Cancellations within 14 days are non-refundable. See our full policy for details.</p>
                </div>

                <div class="faq-item">
                    <h3><i class="fas fa-question-circle"></i> Do you offer group discounts?</h3>
                    <p>Yes! Contact us for group bookings of 6 or more people for special rates.</p>
                </div>

                <div class="faq-item">
                    <h3><i class="fas fa-question-circle"></i> Is travel insurance required?</h3>
                    <p>We strongly recommend travel insurance for all bookings, though it's not mandatory.</p>
                </div>
            </div>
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
                    <p>Authentic Kenyan safari experiences for international and local travelers. We bring you closer to nature, culture, and adventure.</p>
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
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i> <?php echo $contact_address; ?></li>
                        <li><i class="fas fa-phone"></i> <?php echo $contact_phone; ?></li>
                        <li><i class="fas fa-envelope"></i> <?php echo $contact_email; ?></li>
                        <li><i class="fab fa-whatsapp" style="color: #25d366;"></i> <a href="https://wa.me/254727037374" style="color: #a0b8b8;">0727 037374 (WhatsApp)</a></li>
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

        // Optional: Add smooth scroll to top when clicking WhatsApp
        document.querySelector('.whatsapp-float').addEventListener('click', function(e) {
            // Don't prevent default - we want the link to open WhatsApp
            // Just adding a small animation effect
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 200);
        });
    </script>
</body>
</html>