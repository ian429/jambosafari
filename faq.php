<?php
// faq.php - JamboSafaris Frequently Asked Questions Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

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

// Fetch FAQs from database if table exists
$faqs = [];
$faq_categories = [];

$table_check = $conn->query("SHOW TABLES LIKE 'faqs'");
if($table_check->num_rows > 0) {
    // Get categories
    $categories_result = $conn->query("SELECT DISTINCT category FROM faqs WHERE is_published = 1 ORDER BY category");
    if($categories_result) {
        while($cat = $categories_result->fetch_assoc()) {
            $faq_categories[] = $cat['category'];
        }
    }
    
    // Get FAQs
    $faqs_result = $conn->query("SELECT * FROM faqs WHERE is_published = 1 ORDER BY category, sort_order ASC, created_at DESC");
    if($faqs_result) {
        while($faq = $faqs_result->fetch_assoc()) {
            $faqs[] = $faq;
        }
    }
}

// If no FAQs in database, use default ones
if(empty($faqs)) {
    $faqs = [
        [
            'id' => 1,
            'category' => 'Booking & Payments',
            'question' => 'How do I book a safari package?',
            'answer' => 'Booking with JamboSafaris is easy! Simply browse our packages, select your preferred safari, and click "Book Now". You\'ll need to create an account (or log in) and pay a 50% deposit to confirm your booking. The remaining balance can be paid up to 30 days before your departure.'
        ],
        [
            'id' => 2,
            'category' => 'Booking & Payments',
            'question' => 'What payment methods do you accept?',
            'answer' => 'We accept various payment methods including M-Pesa (for Kenyan residents), bank transfers, credit/debit cards (Visa, Mastercard), and PayPal. All payments are processed securely.'
        ],
        [
            'id' => 3,
            'category' => 'Booking & Payments',
            'question' => 'Is the 50% deposit refundable?',
            'answer' => 'The 50% deposit is refundable if you cancel at least 30 days before your scheduled departure. Cancellations made 14-30 days before departure receive a 50% refund of the deposit. Cancellations within 14 days are non-refundable. We strongly recommend travel insurance.'
        ],
        [
            'id' => 4,
            'category' => 'Safari Experience',
            'question' => 'What should I pack for a safari?',
            'answer' => 'We recommend packing lightweight, neutral-colored clothing (beige, khaki, olive), a warm jacket for early morning game drives, comfortable walking shoes, hat, sunglasses, sunscreen, insect repellent, camera, binoculars, and any personal medications. A detailed packing list will be provided after booking.'
        ],
        [
            'id' => 5,
            'category' => 'Safari Experience',
            'question' => 'Is it safe to go on safari?',
            'answer' => 'Yes, safaris are generally very safe when you follow your guide\'s instructions. Our guides are professionally trained and experienced in wildlife behavior. You\'ll always be in safe vehicles and maintain a respectful distance from wildlife.'
        ],
        [
            'id' => 6,
            'category' => 'Safari Experience',
            'question' => 'What is the best time to visit Kenya for safari?',
            'answer' => 'The best time for safari in Kenya is during the dry seasons from June to October and January to February. These months offer the best wildlife viewing, especially for the Great Migration in Masai Mara. However, Kenya is a year-round destination with each season offering unique experiences.'
        ],
        [
            'id' => 7,
            'category' => 'Accommodation',
            'question' => 'What types of accommodation do you offer?',
            'answer' => 'We offer a range of accommodations to suit every budget and preference, including luxury lodges, tented camps, budget-friendly campsites, and boutique hotels. Each package includes details about the accommodation type.'
        ],
        [
            'id' => 8,
            'category' => 'Accommodation',
            'question' => 'Can I customize my accommodation?',
            'answer' => 'Absolutely! We can customize your package to match your preferred accommodation style and budget. Contact us to discuss your preferences and we\'ll create a tailored itinerary for you.'
        ],
        [
            'id' => 9,
            'category' => 'Travel Requirements',
            'question' => 'Do I need a visa to visit Kenya?',
            'answer' => 'Most international visitors require a visa to enter Kenya. You can apply for an e-visa online before travel or get a visa on arrival at the airport. We recommend checking with the Kenyan embassy in your country for specific requirements.'
        ],
        [
            'id' => 10,
            'category' => 'Travel Requirements',
            'question' => 'What vaccinations do I need?',
            'answer' => 'Yellow fever vaccination is required and you must carry your certificate. Other recommended vaccinations include Hepatitis A & B, Typhoid, Tetanus, and Polio. Malaria prophylaxis is strongly recommended. Consult your doctor at least 4-6 weeks before travel.'
        ],
        [
            'id' => 11,
            'category' => 'Travel Requirements',
            'question' => 'Is travel insurance mandatory?',
            'answer' => 'While not mandatory, we strongly recommend comprehensive travel insurance that covers medical emergencies, trip cancellation, lost luggage, and personal liability. It provides peace of mind for your safari adventure.'
        ],
        [
            'id' => 12,
            'category' => 'Local Travelers',
            'question' => 'Can Kenyan residents book safaris?',
            'answer' => 'Yes, absolutely! We have special packages designed for Kenyan residents and East African citizens with resident rates. You can book using M-Pesa and enjoy our flexible payment options.'
        ],
        [
            'id' => 13,
            'category' => 'Local Travelers',
            'question' => 'Do you offer group discounts for locals?',
            'answer' => 'Yes, we offer special group rates for families, friends, and corporate groups. Contact us for a customized quote based on your group size and preferences.'
        ]
    ];
    
    // Group by category for display
    foreach($faqs as $faq) {
        if(!in_array($faq['category'], $faq_categories)) {
            $faq_categories[] = $faq['category'];
        }
    }
}

// Group FAQs by category
$grouped_faqs = [];
foreach($faqs as $faq) {
    $category = $faq['category'];
    if(!isset($grouped_faqs[$category])) {
        $grouped_faqs[$category] = [];
    }
    $grouped_faqs[$category][] = $faq;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Frequently Asked Questions - JamboSafaris</title>
    <meta name="description" content="Find answers to common questions about booking safaris with JamboSafaris. Learn about payments, accommodations, travel requirements, and more.">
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

        /* ===== PAGE HEADER ===== */
        .page-header {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1516426122078-c23e76319801?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: white;
            padding: 80px 0;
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

        /* ===== SEARCH SECTION ===== */
        .faq-search {
            background: white;
            border-radius: 15px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            text-align: center;
        }

        .faq-search h2 {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 20px;
        }

        .search-box {
            max-width: 600px;
            margin: 0 auto;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 18px 20px;
            padding-right: 60px;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            font-family: 'Montserrat', sans-serif;
            font-size: 16px;
            transition: all 0.3s;
        }

        .search-box input:focus {
            outline: none;
            border-color: #d98c2e;
            box-shadow: 0 0 0 3px rgba(217, 140, 46, 0.1);
        }

        .search-box button {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: #d98c2e;
            color: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s;
        }

        .search-box button:hover {
            background: #b37326;
            transform: translateY(-50%) scale(1.05);
        }

        /* ===== CATEGORY TABS ===== */
        .category-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 40px;
            justify-content: center;
        }

        .category-tab {
            padding: 10px 24px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            color: #4a5568;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .category-tab:hover,
        .category-tab.active {
            background: #d98c2e;
            border-color: #d98c2e;
            color: white;
        }

        /* ===== FAQ ACCORDION ===== */
        .faq-section {
            margin-bottom: 50px;
        }

        .faq-category {
            margin-bottom: 40px;
        }

        .faq-category h2 {
            font-size: 28px;
            color: #1e3c3f;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #d98c2e;
            display: inline-block;
        }

        .faq-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .faq-item {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border: 1px solid #f0f0f0;
        }

        .faq-question {
            padding: 20px 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: all 0.3s;
        }

        .faq-question:hover {
            background: #f8fafc;
        }

        .faq-question h3 {
            font-size: 18px;
            color: #1e3c3f;
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            padding-right: 20px;
        }

        .faq-question i {
            color: #d98c2e;
            font-size: 20px;
            transition: transform 0.3s;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        .faq-answer {
            padding: 0 25px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease-in-out;
            background: #f8fafc;
            border-top: 1px solid transparent;
        }

        .faq-item.active .faq-answer {
            padding: 20px 25px;
            max-height: 500px;
            border-top-color: #e2e8f0;
        }

        .faq-answer p {
            color: #4a5568;
            line-height: 1.7;
            font-size: 15px;
        }

        /* ===== STILL HAVE QUESTIONS ===== */
        .still-questions {
            background: linear-gradient(135deg, #1e3c3f 0%, #2d5a5f 100%);
            color: white;
            padding: 60px 0;
            border-radius: 20px;
            margin: 50px 0;
            text-align: center;
        }

        .still-questions h2 {
            font-size: 32px;
            margin-bottom: 15px;
        }

        .still-questions p {
            font-size: 18px;
            margin-bottom: 30px;
            opacity: 0.9;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .still-questions .btn-group {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .still-questions .btn-primary {
            background: white;
            color: #1e3c3f;
            padding: 15px 35px;
            font-size: 16px;
        }

        .still-questions .btn-primary:hover {
            background: #d98c2e;
            color: white;
            transform: translateY(-3px);
        }

        .still-questions .btn-outline {
            border: 2px solid white;
            color: white;
            padding: 15px 35px;
            font-size: 16px;
        }

        .still-questions .btn-outline:hover {
            background: white;
            color: #1e3c3f;
            transform: translateY(-3px);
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
            .page-header h1 {
                font-size: 42px;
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
                font-size: 32px;
            }
            
            .page-header p {
                font-size: 16px;
            }

            .faq-search {
                padding: 30px 20px;
            }

            .faq-search h2 {
                font-size: 20px;
            }

            .search-box input {
                padding: 15px 20px;
                font-size: 14px;
            }

            .category-tab {
                padding: 8px 18px;
                font-size: 13px;
            }

            .faq-category h2 {
                font-size: 24px;
            }

            .faq-question {
                padding: 15px 20px;
            }

            .faq-question h3 {
                font-size: 15px;
            }

            .faq-answer p {
                font-size: 14px;
            }

            .still-questions {
                padding: 40px 20px;
            }

            .still-questions h2 {
                font-size: 24px;
            }

            .still-questions p {
                font-size: 16px;
            }

            .still-questions .btn-group {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }

            .still-questions .btn-primary,
            .still-questions .btn-outline {
                width: 100%;
                text-align: center;
                padding: 12px 25px;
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

            .faq-category h2 {
                font-size: 22px;
            }

            .faq-question h3 {
                font-size: 14px;
            }

            .faq-answer p {
                font-size: 13px;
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
    <a href="https://wa.me/254727037374?text=Hello%20JamboSafaris!%20I%20have%20a%20question%20about%20your%20safari%20packages.%20Can%20you%20help%3F" 
       class="whatsapp-float" 
       target="_blank" 
       rel="noopener noreferrer">
        <i class="fab fa-whatsapp"></i>
        <span class="tooltip">Ask us a question on WhatsApp</span>
    </a>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Frequently Asked Questions</h1>
            <p>Find answers to common questions about booking safaris, payments, accommodations, and more.</p>
        </div>
    </section>

    <div class="container">
        <!-- Search Box -->
        <div class="faq-search">
            <h2>How can we help you?</h2>
            <div class="search-box">
                <input type="text" id="faqSearch" placeholder="Search for questions or keywords...">
                <button type="button" id="searchBtn"><i class="fas fa-search"></i></button>
            </div>
        </div>

        <!-- Category Tabs -->
        <div class="category-tabs">
            <a href="#all" class="category-tab active" data-category="all">All Questions</a>
            <?php foreach($faq_categories as $category): ?>
                <a href="#<?php echo strtolower(str_replace(' ', '-', $category)); ?>" class="category-tab" data-category="<?php echo strtolower(str_replace(' ', '-', $category)); ?>">
                    <?php echo htmlspecialchars($category); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- FAQ Sections -->
        <div class="faq-section">
            <?php foreach($grouped_faqs as $category => $category_faqs): ?>
            <div class="faq-category" id="<?php echo strtolower(str_replace(' ', '-', $category)); ?>">
                <h2><?php echo htmlspecialchars($category); ?></h2>
                <div class="faq-list">
                    <?php foreach($category_faqs as $index => $faq): ?>
                    <div class="faq-item" data-question="<?php echo htmlspecialchars(strtolower($faq['question'])); ?>" data-answer="<?php echo htmlspecialchars(strtolower($faq['answer'])); ?>">
                        <div class="faq-question" onclick="toggleFaq(this)">
                            <h3><?php echo htmlspecialchars($faq['question']); ?></h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p><?php echo nl2br(htmlspecialchars($faq['answer'])); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Still Have Questions -->
        <div class="still-questions">
            <h2>Still Have Questions?</h2>
            <p>Can't find the answer you're looking for? We're here to help!</p>
            <div class="btn-group">
                <a href="contact.php" class="btn btn-primary">
                    <i class="fas fa-envelope"></i> Contact Us
                </a>
                <a href="https://wa.me/254727037374" class="btn btn-outline" target="_blank">
                    <i class="fab fa-whatsapp"></i> WhatsApp Us
                </a>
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

        // FAQ Accordion Function
        function toggleFaq(element) {
            const faqItem = element.closest('.faq-item');
            faqItem.classList.toggle('active');
        }

        // Category Tabs
        const categoryTabs = document.querySelectorAll('.category-tab');
        const faqCategories = document.querySelectorAll('.faq-category');

        categoryTabs.forEach(tab => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                
                // Update active tab
                categoryTabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                
                const category = tab.dataset.category;
                
                if (category === 'all') {
                    faqCategories.forEach(cat => cat.style.display = 'block');
                } else {
                    faqCategories.forEach(cat => {
                        if (cat.id === category) {
                            cat.style.display = 'block';
                        } else {
                            cat.style.display = 'none';
                        }
                    });
                }
            });
        });

        // Search Functionality
        const searchInput = document.getElementById('faqSearch');
        const searchBtn = document.getElementById('searchBtn');
        const faqItems = document.querySelectorAll('.faq-item');

        function performSearch() {
            const searchTerm = searchInput.value.toLowerCase().trim();
            
            if (searchTerm === '') {
                // Show all items and categories
                faqItems.forEach(item => item.style.display = 'block');
                faqCategories.forEach(cat => cat.style.display = 'block');
                categoryTabs.forEach(tab => tab.classList.remove('active'));
                document.querySelector('[data-category="all"]').classList.add('active');
                return;
            }

            // Hide all categories first
            faqCategories.forEach(cat => cat.style.display = 'none');
            
            // Show items that match search
            faqItems.forEach(item => {
                const question = item.dataset.question || '';
                const answer = item.dataset.answer || '';
                
                if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                    item.style.display = 'block';
                    // Show the parent category
                    const parentCategory = item.closest('.faq-category');
                    if (parentCategory) {
                        parentCategory.style.display = 'block';
                    }
                } else {
                    item.style.display = 'none';
                }
            });

            // Update tabs to show no active category
            categoryTabs.forEach(tab => tab.classList.remove('active'));
        }

        searchInput.addEventListener('keyup', (e) => {
            if (e.key === 'Enter') {
                performSearch();
            }
        });

        searchBtn.addEventListener('click', performSearch);

        // Optional: Add click animation to WhatsApp button
        document.querySelector('.whatsapp-float').addEventListener('click', function(e) {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 200);
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Handle hash in URL on page load
        if (window.location.hash) {
            const targetCategory = document.querySelector(window.location.hash);
            if (targetCategory) {
                // Remove .faq-category from the selector since we want the category itself
                setTimeout(() => {
                    targetCategory.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    
                    // Activate the corresponding tab
                    const categoryId = window.location.hash.substring(1);
                    categoryTabs.forEach(tab => {
                        if (tab.dataset.category === categoryId) {
                            tab.click();
                        }
                    });
                }, 100);
            }
        }
    </script>
</body>
</html>