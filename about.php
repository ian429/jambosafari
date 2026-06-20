<?php
// about.php - JamboSafaris About Us Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if testimonials table exists
$testimonials = null;
$testimonials_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'testimonials'");
if($table_check && $table_check->num_rows > 0) {
    $testimonials_exists = true;
    $testimonials = $conn->query("SELECT * FROM testimonials WHERE is_approved = 1 ORDER BY created_at DESC LIMIT 3");
}

// Team members - YOU WILL UPLOAD YOUR OWN PHOTOS
// Placeholder images are used until you upload your own
$team_members = [
    [
        'name' => 'Ian Masha',
        'position' => 'Founder & CEO',
        'bio' => 'Born and raised in Kenya, Ian has over 10 years of experience in the safari industry. His passion for wildlife and conservation drives JamboSafaris.',
        'image' => 'images/team/ian-masha.jpg', // You'll upload to: /JamboSafari/images/team/ian-masha.jpg
        'social' => ['linkedin' => '#', 'twitter' => '#']
    ],
    [
        'name' => 'Sarah Mueni',
        'position' => 'Head Guide',
        'bio' => 'Sarah is a certified safari guide with extensive knowledge of Kenyan wildlife, birds, and plants. She ensures every safari is educational and exciting.',
        'image' => 'images/team/sarah-mueni.jpg', // You'll upload to: /JamboSafari/images/team/sarah-mueni.jpg
        'social' => ['linkedin' => '#', 'twitter' => '#']
    ],
    [
        'name' => 'David Omondi',
        'position' => 'Tour Coordinator',
        'bio' => 'David handles all logistics and ensures every safari runs smoothly. His attention to detail guarantees a hassle-free experience for our guests.',
        'image' => 'images/team/david-omondi.jpg', // You'll upload to: /JamboSafari/images/team/david-omondi.jpg
        'social' => ['linkedin' => '#', 'twitter' => '#']
    ],
    [
        'name' => 'Grace Wanjiku',
        'position' => 'Customer Experience',
        'bio' => 'Grace ensures every guest feels welcome and supported from the moment they book until they return home. She speaks English, Swahili, and French.',
        'image' => 'images/team/grace-wanjiku.jpg', // You'll upload to: /JamboSafari/images/team/grace-wanjiku.jpg
        'social' => ['linkedin' => '#', 'twitter' => '#']
    ]
];

// Get statistics
$total_packages = $conn->query("SELECT COUNT(*) as count FROM packages WHERE is_published = 1")->fetch_assoc()['count'] ?? 0;
$total_destinations = $conn->query("SELECT COUNT(*) as count FROM destinations")->fetch_assoc()['count'] ?? 0;
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'] ?? 0;
$happy_clients = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'completed'")->fetch_assoc()['count'] ?? 0;

// WhatsApp number
$whatsapp_number = '254727037374'; // Format: country code + number without leading 0
$whatsapp_display = '0727 037 374';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>About Us - JamboSafaris</title>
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

        /* Floating WhatsApp Icon */
        .whatsapp-float {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        .whatsapp-float a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            background: #25D366;
            color: white;
            border-radius: 50%;
            text-decoration: none;
            font-size: 30px;
            box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3);
            transition: all 0.3s;
            animation: pulse 2s infinite;
        }

        .whatsapp-float a:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(37, 211, 102, 0.4);
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.5);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(37, 211, 102, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(37, 211, 102, 0);
            }
        }

        /* Tooltip */
        .whatsapp-float .tooltip {
            position: absolute;
            right: 70px;
            top: 50%;
            transform: translateY(-50%);
            background: white;
            color: #1e3c3f;
            padding: 8px 15px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
            box-shadow: 0 5px 10px rgba(0,0,0,0.1);
            visibility: hidden;
            opacity: 0;
            transition: all 0.3s;
        }

        .whatsapp-float:hover .tooltip {
            visibility: visible;
            opacity: 1;
            right: 80px;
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

        /* Story Section */
        .story-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
            margin-bottom: 80px;
        }

        .story-content h2 {
            font-size: 36px;
            color: #1e3c3f;
            margin-bottom: 25px;
            position: relative;
        }

        .story-content h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 80px;
            height: 3px;
            background: #d98c2e;
        }

        .story-content p {
            color: #4a5568;
            margin-bottom: 20px;
            font-size: 16px;
            line-height: 1.8;
        }

        .story-image {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .story-image img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* Stats Section */
        .stats-section {
            background: white;
            border-radius: 30px;
            padding: 50px;
            margin-bottom: 80px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            text-align: center;
        }

        .stat-item {
            padding: 20px;
        }

        .stat-number {
            font-size: 48px;
            font-weight: 800;
            color: #d98c2e;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 16px;
            color: #4a5568;
            font-weight: 600;
        }

        /* Mission/Vision Section */
        .mission-section {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            margin-bottom: 80px;
        }

        .mission-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .mission-card:hover {
            transform: translateY(-10px);
        }

        .mission-icon {
            width: 70px;
            height: 70px;
            background: #fef3c7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #d98c2e;
            font-size: 30px;
            margin-bottom: 25px;
        }

        .mission-card h3 {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 15px;
        }

        .mission-card p {
            color: #4a5568;
            line-height: 1.8;
        }

        /* Values Section */
        .values-section {
            margin-bottom: 80px;
        }

        .values-section h2 {
            font-size: 36px;
            color: #1e3c3f;
            text-align: center;
            margin-bottom: 50px;
            position: relative;
        }

        .values-section h2:after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: #d98c2e;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
        }

        .value-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .value-card:hover {
            transform: translateY(-5px);
        }

        .value-icon {
            width: 60px;
            height: 60px;
            background: #fef3c7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #d98c2e;
            font-size: 24px;
            margin: 0 auto 20px;
        }

        .value-card h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 15px;
        }

        .value-card p {
            color: #4a5568;
            font-size: 14px;
            line-height: 1.7;
        }

        /* Team Section */
        .team-section {
            margin-bottom: 80px;
        }

        .team-section h2 {
            font-size: 36px;
            color: #1e3c3f;
            text-align: center;
            margin-bottom: 50px;
            position: relative;
        }

        .team-section h2:after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: #d98c2e;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
        }

        .team-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .team-card:hover {
            transform: translateY(-10px);
        }

        .team-image {
            height: 280px;
            overflow: hidden;
            background: #e2e8f0; /* Placeholder background */
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .team-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .team-card:hover .team-image img {
            transform: scale(1.1);
        }

        /* Placeholder for when image doesn't exist yet */
        .team-image .placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #d98c2e;
            color: white;
            font-size: 60px;
            font-weight: 700;
        }

        .team-info {
            padding: 20px;
            text-align: center;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .team-info h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 5px;
        }

        .team-info .position {
            color: #d98c2e;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .team-info .bio {
            color: #4a5568;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 15px;
            flex: 1;
        }

        .team-social {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: auto;
        }

        .team-social a {
            width: 32px;
            height: 32px;
            background: #f8fafc;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1e3c3f;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }

        .team-social a:hover {
            background: #d98c2e;
            color: white;
        }

        /* Testimonials Section */
        .testimonials-section {
            background: white;
            border-radius: 30px;
            padding: 60px 40px;
            margin-bottom: 80px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .testimonials-section h2 {
            font-size: 36px;
            color: #1e3c3f;
            text-align: center;
            margin-bottom: 50px;
            position: relative;
        }

        .testimonials-section h2:after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: #d98c2e;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
        }

        .testimonial-card {
            background: #f8fafc;
            border-radius: 15px;
            padding: 30px;
            position: relative;
        }

        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: 20px;
            left: 20px;
            font-size: 60px;
            color: #d98c2e;
            opacity: 0.2;
            font-family: serif;
        }

        .testimonial-text {
            color: #4a5568;
            font-style: italic;
            margin-bottom: 20px;
            line-height: 1.8;
            position: relative;
            z-index: 2;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .author-avatar {
            width: 50px;
            height: 50px;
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
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 3px;
        }

        .author-info p {
            color: #718096;
            font-size: 12px;
        }

        /* CTA Section */
        .cta-section {
            text-align: center;
            margin-bottom: 60px;
        }

        .cta-section h2 {
            font-size: 32px;
            color: #1e3c3f;
            margin-bottom: 20px;
        }

        .cta-section p {
            color: #4a5568;
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .cta-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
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

        /* ===== MOBILE RESPONSIVE - 2 CARDS PER ROW ===== */
        @media (max-width: 1024px) {
            .team-grid {
                grid-template-columns: repeat(2, 1fr); /* 2 cards on tablet */
                gap: 20px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .values-grid {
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

            .page-header {
                padding: 70px 0;
            }

            .page-header h1 {
                font-size: 36px;
            }

            .page-header p {
                font-size: 18px;
            }

            .story-section {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .story-content h2 {
                font-size: 28px;
            }

            .stats-section {
                padding: 30px 20px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }

            .stat-number {
                font-size: 32px;
            }

            .stat-label {
                font-size: 14px;
            }

            .mission-section {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .mission-card {
                padding: 30px;
            }

            .values-grid {
                grid-template-columns: repeat(2, 1fr); /* 2 cards on mobile */
                gap: 15px;
            }

            .value-card {
                padding: 20px;
            }

            .value-icon {
                width: 50px;
                height: 50px;
                font-size: 20px;
            }

            .value-card h3 {
                font-size: 16px;
            }

            .value-card p {
                font-size: 13px;
            }

            .team-grid {
                grid-template-columns: repeat(2, 1fr); /* 2 cards on mobile */
                gap: 15px;
            }

            .team-image {
                height: 200px;
            }

            .team-info {
                padding: 15px;
            }

            .team-info h3 {
                font-size: 16px;
            }

            .team-info .position {
                font-size: 12px;
            }

            .team-info .bio {
                font-size: 12px;
            }

            .testimonials-grid {
                grid-template-columns: 1fr; /* 1 card on mobile for testimonials */
                gap: 20px;
            }

            .testimonials-section {
                padding: 40px 20px;
            }

            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }

            .cta-buttons .btn {
                width: 100%;
                justify-content: center;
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

            .whatsapp-float {
                bottom: 20px;
                right: 20px;
            }

            .whatsapp-float a {
                width: 50px;
                height: 50px;
                font-size: 25px;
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

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .stat-number {
                font-size: 28px;
            }

            .values-grid {
                grid-template-columns: repeat(2, 1fr); /* Still 2 cards on small mobile */
                gap: 10px;
            }

            .value-card {
                padding: 15px 10px;
            }

            .value-icon {
                width: 45px;
                height: 45px;
                font-size: 18px;
                margin-bottom: 10px;
            }

            .value-card h3 {
                font-size: 14px;
                margin-bottom: 8px;
            }

            .value-card p {
                font-size: 11px;
                line-height: 1.5;
            }

            .team-grid {
                grid-template-columns: repeat(2, 1fr); /* 2 cards on small mobile */
                gap: 10px;
            }

            .team-image {
                height: 150px;
            }

            .team-info {
                padding: 10px;
            }

            .team-info h3 {
                font-size: 14px;
            }

            .team-info .position {
                font-size: 10px;
                margin-bottom: 5px;
            }

            .team-info .bio {
                font-size: 10px;
                line-height: 1.4;
                margin-bottom: 8px;
            }

            .footer-grid > div {
                min-width: 240px;
            }
        }
    </style>
</head>
<body>
    <!-- Floating WhatsApp Icon -->
    <div class="whatsapp-float">
        <a href="https://wa.me/<?php echo $whatsapp_number; ?>?text=Hello%20JamboSafaris!%20I'm%20interested%20in%20booking%20a%20safari." target="_blank">
            <i class="fab fa-whatsapp"></i>
            <span class="tooltip">Chat with us</span>
        </a>
    </div>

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
                <a href="about.php" class="nav-link active">About</a>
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

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>About JamboSafaris</h1>
            <p>Discover the story behind Kenya's most trusted safari experience company.</p>
        </div>
    </section>

    <div class="container">
        <!-- Our Story -->
        <div class="story-section">
            <div class="story-content">
                <h2>Our Story</h2>
                <p>JamboSafaris was born from a deep love for Kenya's incredible wildlife and landscapes. Founded in 2020 by Ian Masha, a Kenyan safari guide with over a decade of experience, our company was built on the belief that authentic safari experiences should be accessible to everyone.</p>
                <p>What started as a small operation with just two vehicles has grown into a trusted name in Kenyan tourism. We've guided hundreds of travelers from around the world, showing them the magic of the Maasai Mara, the beauty of Amboseli, and the tranquility of Diani Beach.</p>
                <p>Today, we continue to uphold the values that started it all: exceptional service, deep respect for nature, and a commitment to sharing the real Kenya with every guest.</p>
            </div>
            <div class="story-image">
                <img src="https://images.unsplash.com/photo-1523805009345-74488490875e?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80" alt="Kenyan Safari">
            </div>
        </div>

        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_packages > 0 ? $total_packages : '10+'; ?></div>
                    <div class="stat-label">Safari Packages</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_destinations > 0 ? $total_destinations : '15+'; ?></div>
                    <div class="stat-label">Destinations</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $happy_clients > 0 ? $happy_clients : '500+'; ?></div>
                    <div class="stat-label">Happy Clients</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_bookings > 0 ? $total_bookings : '1000+'; ?></div>
                    <div class="stat-label">Bookings Completed</div>
                </div>
            </div>
        </div>

        <!-- Mission & Vision -->
        <div class="mission-section">
            <div class="mission-card">
                <div class="mission-icon"><i class="fas fa-bullseye"></i></div>
                <h3>Our Mission</h3>
                <p>To provide authentic, sustainable, and unforgettable safari experiences that connect travelers with the true beauty of Kenya while supporting local communities and conservation efforts.</p>
            </div>
            <div class="mission-card">
                <div class="mission-icon"><i class="fas fa-eye"></i></div>
                <h3>Our Vision</h3>
                <p>To become Kenya's leading safari company, recognized for exceptional service, environmental stewardship, and creating life-changing experiences for every traveler.</p>
            </div>
        </div>

        <!-- Our Values - 2 per row on mobile -->
        <div class="values-section">
            <h2>Our Core Values</h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-leaf"></i></div>
                    <h3>Sustainability</h3>
                    <p>We're committed to eco-friendly practices that protect Kenya's natural heritage for future generations.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-hand-holding-heart"></i></div>
                    <h3>Community</h3>
                    <p>We work closely with local communities, ensuring tourism benefits everyone.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-star"></i></div>
                    <h3>Excellence</h3>
                    <p>We never compromise on quality, ensuring every safari exceeds expectations.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-shield-alt"></i></div>
                    <h3>Safety</h3>
                    <p>Your safety is our top priority, with trained guides and well-maintained vehicles.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-users"></i></div>
                    <h3>Inclusivity</h3>
                    <p>We welcome travelers from all backgrounds, creating experiences for everyone.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-heart"></i></div>
                    <h3>Passion</h3>
                    <p>We genuinely love what we do, and it shows in every safari we create.</p>
                </div>
            </div>
        </div>

        <!-- Our Team - 2 per row on mobile -->
        <div class="team-section">
            <h2>Meet Our Team</h2>
            <div class="team-grid">
                <?php foreach($team_members as $member): ?>
                <div class="team-card">
                    <div class="team-image">
                        <?php
                        // Check if image file exists, if not show placeholder with first letter
                        $image_path = $_SERVER['DOCUMENT_ROOT'] . '/JamboSafari/' . $member['image'];
                        if(file_exists($image_path)) {
                            echo '<img src="' . $member['image'] . '" alt="' . $member['name'] . '">';
                        } else {
                            // Show a colored placeholder with first letter
                            $initial = strtoupper(substr($member['name'], 0, 1));
                            echo '<div class="placeholder" style="background: #d98c2e; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: white; font-size: 60px; font-weight: 700;">' . $initial . '</div>';
                        }
                        ?>
                    </div>
                    <div class="team-info">
                        <h3><?php echo $member['name']; ?></h3>
                        <div class="position"><?php echo $member['position']; ?></div>
                        <p class="bio"><?php echo $member['bio']; ?></p>
                        <div class="team-social">
                            <a href="<?php echo $member['social']['linkedin']; ?>"><i class="fab fa-linkedin-in"></i></a>
                            <a href="<?php echo $member['social']['twitter']; ?>"><i class="fab fa-twitter"></i></a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <p style="text-align: center; margin-top: 20px; color: #718096; font-size: 14px;">
                <i class="fas fa-info-circle"></i> Upload your team photos to <strong>/JamboSafari/images/team/</strong> folder
            </p>
        </div>

        <!-- Testimonials -->
        <div class="testimonials-section">
            <h2>What Our Guests Say</h2>
            <div class="testimonials-grid">
                <?php if($testimonials_exists && $testimonials && $testimonials->num_rows > 0): ?>
                    <?php while($testimonial = $testimonials->fetch_assoc()): ?>
                    <div class="testimonial-card">
                        <p class="testimonial-text">"<?php echo htmlspecialchars($testimonial['testimonial_text']); ?>"</p>
                        <div class="testimonial-author">
                            <div class="author-avatar"><?php echo strtoupper(substr($testimonial['client_name'], 0, 1)); ?></div>
                            <div class="author-info">
                                <h4><?php echo htmlspecialchars($testimonial['client_name']); ?></h4>
                                <p><?php echo htmlspecialchars($testimonial['client_country'] ?? 'Kenya'); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <!-- Static testimonials -->
                    <div class="testimonial-card">
                        <p class="testimonial-text">"An unforgettable experience! The team at JamboSafaris took care of every detail. Our guide was knowledgeable and friendly. Already planning my next trip!"</p>
                        <div class="testimonial-author">
                            <div class="author-avatar">SM</div>
                            <div class="author-info">
                                <h4>Sarah Mitchell</h4>
                                <p>United Kingdom</p>
                            </div>
                        </div>
                    </div>
                    <div class="testimonial-card">
                        <p class="testimonial-text">"As a local from Nairobi, I discovered places I never knew existed. Perfect weekend getaway packages. Highly recommended for Kenyans!"</p>
                        <div class="testimonial-author">
                            <div class="author-avatar">JK</div>
                            <div class="author-info">
                                <h4>James Kariuki</h4>
                                <p>Nairobi, Kenya</p>
                            </div>
                        </div>
                    </div>
                    <div class="testimonial-card">
                        <p class="testimonial-text">"The Masai Mara package exceeded expectations. Luxury camp, incredible wildlife sightings, and seamless booking. Already booking another safari!"</p>
                        <div class="testimonial-author">
                            <div class="author-avatar">CR</div>
                            <div class="author-info">
                                <h4>Carlos Rodriguez</h4>
                                <p>Spain</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2>Ready for Your Kenyan Adventure?</h2>
            <p>Join hundreds of satisfied travelers who've experienced the magic of Kenya with us.</p>
            <div class="cta-buttons">
                <a href="packages.php" class="btn btn-primary">Browse Packages</a>
                <a href="contact.php" class="btn btn-outline">Contact Us</a>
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
                        <li><i class="fas fa-map-marker-alt"></i> Diani Beach, Kenya</li>
                        <li><i class="fas fa-phone"></i> +254 700 123 456</li>
                        <li><i class="fas fa-envelope"></i> info@jambosafaris.co.ke</li>
                        <li><i class="fab fa-whatsapp"></i> <?php echo $whatsapp_display; ?></li>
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
    </script>
</body>
</html>