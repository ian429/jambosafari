<?php
// terms.php - JamboSafaris Terms and Conditions Page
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
$company_name = $settings['company_name'] ?? 'JamboSafaris';
$website_url = $settings['website_url'] ?? 'www.jambosafaris.co.ke';
$facebook_url = $settings['facebook_url'] ?? '#';
$instagram_url = $settings['instagram_url'] ?? '#';
$twitter_url = $settings['twitter_url'] ?? '#';
$youtube_url = $settings['youtube_url'] ?? '#';
$registration_number = $settings['registration_number'] ?? 'PR123456789';
$vat_number = $settings['vat_number'] ?? 'VAT-12345678';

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

// Get terms content from database if available
$terms_content = '';
$last_updated = 'January 1, 2025';

$content_check = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'terms_content'");
if($content_check && $content_check->num_rows > 0) {
    $terms_content = $content_check->fetch_assoc()['setting_value'];
}

$updated_check = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'terms_updated'");
if($updated_check && $updated_check->num_rows > 0) {
    $last_updated = $updated_check->fetch_assoc()['setting_value'];
}

// If no content in database, use default
if(empty($terms_content)) {
    $terms_content = "
    <h2>1. Acceptance of Terms</h2>
    <p>Welcome to {$company_name}. By accessing or using our website {$website_url}, booking our safari packages, or using any of our services, you agree to be bound by these Terms and Conditions (\"Terms\"). If you do not agree to all of these Terms, please do not use our services.</p>
    <p>These Terms constitute a legally binding agreement between you (\"the Client,\" \"you,\" or \"your\") and {$company_name} (\"the Company,\" \"we,\" \"us,\" or \"our\").</p>

    <h2>2. Company Information</h2>
    <p>{$company_name} is a registered tour operator in Kenya with the following details:</p>
    <ul>
        <li><strong>Registration Number:</strong> {$registration_number}</li>
        <li><strong>VAT Number:</strong> {$vat_number}</li>
        <li><strong>Physical Address:</strong> {$contact_address}</li>
        <li><strong>Email:</strong> {$contact_email}</li>
        <li><strong>Phone:</strong> {$contact_phone}</li>
    </ul>

    <h2>3. Booking and Contract</h2>
    <p>When you make a booking through our website, you are offering to purchase safari services subject to these Terms. All bookings are subject to availability and confirmation.</p>
    <p><strong>3.1 Booking Process:</strong> To make a booking, you must complete the online booking form and pay the required deposit. You will receive a confirmation email with your booking details and invoice.</p>
    <p><strong>3.2 Contract Formation:</strong> A contract between you and {$company_name} is formed when we issue a written confirmation of your booking. It is your responsibility to verify that all details on the confirmation are correct.</p>
    <p><strong>3.3 Accuracy of Information:</strong> You are responsible for providing accurate information during the booking process. Any errors in names, dates, or other details may result in additional charges or inability to provide services.</p>

    <h2>4. Pricing and Payments</h2>
    <p><strong>4.1 Prices:</strong> All prices are quoted in Kenyan Shillings (KES) unless otherwise stated. Prices include all applicable taxes unless specified. We reserve the right to change prices at any time, but changes will not affect confirmed bookings.</p>
    <p><strong>4.2 Deposit:</strong> A 50% deposit is required to confirm your booking. The deposit is non-refundable except as provided in our cancellation policy.</p>
    <p><strong>4.3 Balance Payment:</strong> The remaining balance must be paid at least 30 days before your scheduled departure. For bookings made within 30 days of travel, full payment is required at the time of booking.</p>
    <p><strong>4.4 Payment Methods:</strong> We accept the following payment methods:</p>
    <ul>
        <li>M-Pesa (for Kenyan residents)</li>
        <li>Bank transfer (local and international)</li>
        <li>Credit/debit cards (Visa, Mastercard) via secure payment gateway</li>
        <li>PayPal</li>
    </ul>
    <p><strong>4.5 Late Payment:</strong> If full payment is not received by the due date, we reserve the right to cancel your booking and retain your deposit.</p>

    <h2>5. Cancellation and Refund Policy</h2>
    <p>Cancellations must be received in writing via email. Refunds, if applicable, will be processed within 14 business days.</p>
    <p><strong>5.1 Cancellation by Client:</strong></p>
    <ul>
        <li><strong>More than 30 days before departure:</strong> Full refund of deposit minus administrative fee of KES 2,000</li>
        <li><strong>14-30 days before departure:</strong> 50% refund of deposit</li>
        <li><strong>Less than 14 days before departure:</strong> No refund</li>
        <li><strong>No-show:</strong> No refund</li>
    </ul>
    <p><strong>5.2 Cancellation by Us:</strong> In the unlikely event that we need to cancel your safari due to unforeseen circumstances (e.g., natural disasters, political instability, or insufficient bookings), we will offer you:</p>
    <ul>
        <li>A full refund of all payments made, or</li>
        <li>An alternative safari of equal or greater value (you pay the difference), or</li>
        <li>Re-booking for future dates</li>
    </ul>
    <p><strong>5.3 Force Majeure:</strong> We are not liable for failure to perform our obligations due to events beyond our control, including but not limited to: acts of God, war, terrorism, civil unrest, strikes, natural disasters, government restrictions, or pandemics.</p>

    <h2>6. Changes to Bookings</h2>
    <p><strong>6.1 Changes by Client:</strong> If you wish to change your booking (dates, accommodation, or itinerary), we will make every effort to accommodate your request. Changes may incur additional charges and are subject to availability.</p>
    <p><strong>6.2 Changes by Us:</strong> Occasionally, we may need to make changes to your itinerary due to circumstances beyond our control. We will notify you as soon as possible and offer suitable alternatives.</p>

    <h2>7. Travel Insurance</h2>
    <p><strong>7.1 Requirement:</strong> We strongly recommend that all clients purchase comprehensive travel insurance that covers:</p>
    <ul>
        <li>Medical expenses and emergency evacuation</li>
        <li>Trip cancellation and interruption</li>
        <li>Lost or stolen luggage and personal belongings</li>
        <li>Personal liability</li>
    </ul>
    <p><strong>7.2 Responsibility:</strong> It is your responsibility to ensure your insurance is adequate for your needs. We are not liable for any losses that could have been covered by insurance.</p>

    <h2>8. Client Responsibilities</h2>
    <p><strong>8.1 Travel Documents:</strong> You are responsible for ensuring you have valid passports, visas, and any required vaccinations or health certificates. We provide guidance but final responsibility rests with you.</p>
    <p><strong>8.2 Health and Fitness:</strong> You must be in adequate health to participate in safari activities. Inform us of any medical conditions, allergies, or dietary requirements at the time of booking.</p>
    <p><strong>8.3 Behavior:</strong> You agree to behave respectfully toward wildlife, local communities, and fellow travelers. We reserve the right to terminate your safari without refund for inappropriate behavior that endangers others or damages property.</p>
    <p><strong>8.4 Compliance with Laws:</strong> You must comply with all Kenyan laws and regulations, including wildlife protection laws, immigration requirements, and COVID-19 protocols.</p>

    <h2>9. Safari Activities and Risks</h2>
    <p><strong>9.1 Nature of Activities:</strong> Safari activities involve inherent risks, including encounters with wild animals, travel on rough terrain, and outdoor activities. You participate at your own risk.</p>
    <p><strong>9.2 Safety Instructions:</strong> You must follow all safety instructions from your guide, safari driver, and lodge staff. Failure to do so may result in removal from activities without refund.</p>
    <p><strong>9.3 Wildlife Viewing:</strong> Wildlife sightings are not guaranteed. We do not control animal behavior or weather conditions that may affect viewing.</p>
    <p><strong>9.4 Age Restrictions:</strong> Some activities may have minimum age requirements. Please check with us before booking if traveling with children.</p>

    <h2>10. Accommodation and Transport</h2>
    <p><strong>10.1 Accommodation:</strong> We select accommodations based on quality, location, and guest reviews. However, standards may vary between properties. We are not responsible for issues caused by third-party accommodation providers.</p>
    <p><strong>10.2 Transport:</strong> Safari vehicles are maintained to high safety standards. In the rare event of mechanical breakdown, we will arrange alternative transport as quickly as possible.</p>
    <p><strong>10.3 Upgrades:</strong> Subject to availability, you may upgrade your accommodation or transport by paying the difference in price.</p>

    <h2>11. Liability and Indemnification</h2>
    <p><strong>11.1 Our Liability:</strong> To the maximum extent permitted by law, {$company_name}'s liability is limited to the total amount paid for your booking. We are not liable for:</p>
    <ul>
        <li>Death, injury, or illness (except where caused by our negligence)</li>
        <li>Loss or damage to personal property</li>
        <li>Delays, cancellations, or changes caused by third parties</li>
        <li>Events of force majeure</li>
    </ul>
    <p><strong>11.2 Indemnification:</strong> You agree to indemnify and hold {$company_name} harmless from any claims, damages, or expenses arising from your breach of these Terms or violation of any law.</p>

    <h2>12. Intellectual Property</h2>
    <p><strong>12.1 Website Content:</strong> All content on our website, including text, graphics, logos, images, and software, is the property of {$company_name} and protected by copyright laws.</p>
    <p><strong>12.2 Use of Content:</strong> You may not reproduce, distribute, modify, or commercially exploit any content without our written permission.</p>
    <p><strong>12.3 User Content:</strong> By submitting reviews, photos, or comments, you grant us a non-exclusive, royalty-free license to use, reproduce, and publish such content for marketing purposes.</p>

    <h2>13. Privacy and Data Protection</h2>
    <p>Our collection and use of your personal information is governed by our <a href=\"privacy.php\">Privacy Policy</a>. By using our services, you consent to our data practices as described in that policy.</p>

    <h2>14. Dispute Resolution</h2>
    <p><strong>14.1 Governing Law:</strong> These Terms are governed by the laws of the Republic of Kenya.</p>
    <p><strong>14.2 Negotiation:</strong> If a dispute arises, we will first attempt to resolve it through good-faith negotiations.</p>
    <p><strong>14.3 Mediation:</strong> If negotiation fails, both parties agree to mediate the dispute through a mutually agreed mediator in Kenya.</p>
    <p><strong>14.4 Jurisdiction:</strong> Any legal disputes not resolved through mediation shall be subject to the exclusive jurisdiction of the courts of Kenya.</p>

    <h2>15. Complaints Procedure</h2>
    <p>If you have a complaint during your safari, please inform your guide or contact our office immediately so we can resolve it in real-time. If the issue cannot be resolved, please submit a written complaint within 14 days of your return to: <a href=\"mailto:complaints@jambosafaris.co.ke\">complaints@jambosafaris.co.ke</a>. We will investigate and respond within 14 business days.</p>

    <h2>16. Photography and Marketing</h2>
    <p>We may take photos or videos during safaris for marketing purposes. If you do not wish to be photographed, please inform your guide. By booking with us, you consent to our use of images that do not specifically identify you.</p>

    <h2>17. Accessibility</h2>
    <p>We strive to make our safaris accessible to all. Please inform us of any accessibility requirements at the time of booking, and we will do our best to accommodate you.</p>

    <h2>18. Severability</h2>
    <p>If any provision of these Terms is found to be unenforceable or invalid, that provision shall be limited or eliminated to the minimum extent necessary, and the remaining provisions shall remain in full force and effect.</p>

    <h2>19. Entire Agreement</h2>
    <p>These Terms, together with our Privacy Policy and any booking confirmation, constitute the entire agreement between you and {$company_name} regarding your safari booking.</p>

    <h2>20. Contact Information</h2>
    <p>If you have any questions about these Terms, please contact us:</p>
    <address>
        <strong>{$company_name}</strong><br>
        {$contact_address}<br>
        Email: <a href=\"mailto:{$contact_email}\">{$contact_email}</a><br>
        Phone: {$contact_phone}<br>
        WhatsApp: <a href=\"https://wa.me/254727037374\" target=\"_blank\">0727 037374</a>
    </address>

    <h2>21. Specific Provisions for Kenyan Residents</h2>
    <p><strong>21.1 Consumer Protection:</strong> Kenyan residents are protected by the Consumer Protection Act. Nothing in these Terms limits your statutory rights.</p>
    <p><strong>21.2 M-Pesa Terms:</strong> When paying via M-Pesa, you agree to Safaricom's M-Pesa terms and conditions. Transaction charges apply as per Safaricom tariff.</p>
    <p><strong>21.3 KRA Compliance:</strong> All payments may be subject to tax reporting requirements under Kenyan law.</p>

    <h2>22. Updates to Terms</h2>
    <p>We may update these Terms from time to time. The latest version will always be posted on our website with the \"Last Updated\" date. Continued use of our services after changes constitutes acceptance of the new Terms.</p>
    ";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Terms and Conditions - JamboSafaris</title>
    <meta name="description" content="Read JamboSafaris' terms and conditions for booking safaris. Learn about our cancellation policy, payment terms, and client responsibilities.">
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

        /* ===== TERMS CONTENT ===== */
        .terms-content {
            background: white;
            border-radius: 20px;
            padding: 50px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 50px;
        }

        .last-updated {
            color: #718096;
            font-size: 14px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            font-style: italic;
        }

        .terms-content h2 {
            font-size: 24px;
            color: #1e3c3f;
            margin: 30px 0 15px;
            font-family: 'Playfair Display', serif;
        }

        .terms-content h2:first-of-type {
            margin-top: 0;
        }

        .terms-content h3 {
            font-size: 20px;
            color: #2d5a5f;
            margin: 25px 0 10px;
        }

        .terms-content p {
            color: #4a5568;
            margin-bottom: 15px;
            line-height: 1.8;
        }

        .terms-content ul, 
        .terms-content ol {
            margin: 15px 0 20px 25px;
            color: #4a5568;
        }

        .terms-content li {
            margin-bottom: 8px;
            line-height: 1.7;
        }

        .terms-content strong {
            color: #1e3c3f;
        }

        .terms-content a {
            color: #d98c2e;
            text-decoration: none;
            transition: color 0.3s;
        }

        .terms-content a:hover {
            color: #b37326;
            text-decoration: underline;
        }

        .terms-content address {
            font-style: normal;
            background: #f8fafc;
            padding: 15px 20px;
            border-radius: 10px;
            margin: 15px 0;
            border-left: 4px solid #d98c2e;
        }

        .terms-content .highlight-box {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .terms-content .highlight-box p:last-child {
            margin-bottom: 0;
        }

        .terms-content .important-note {
            background: #fee2e2;
            border: 1px solid #f87171;
            padding: 15px;
            border-radius: 8px;
            color: #991b1b;
            margin: 20px 0;
        }

        /* ===== TABLE OF CONTENTS ===== */
        .toc {
            background: #f8fafc;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 1px solid #e2e8f0;
        }

        .toc h3 {
            font-size: 18px;
            color: #1e3c3f;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .toc h3 i {
            color: #d98c2e;
        }

        .toc-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px 20px;
        }

        .toc-item {
            color: #4a5568;
            text-decoration: none;
            font-size: 14px;
            padding: 5px 0;
            transition: color 0.3s;
            display: inline-block;
        }

        .toc-item:hover {
            color: #d98c2e;
        }

        /* ===== QUICK LINKS ===== */
        .quick-links {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin: 30px 0;
            justify-content: center;
        }

        .quick-link {
            padding: 10px 20px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 50px;
            color: #4a5568;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .quick-link:hover {
            background: #d98c2e;
            border-color: #d98c2e;
            color: white;
        }

        .quick-link i {
            margin-right: 6px;
        }

        /* ===== CONTACT CARD ===== */
        .contact-card {
            background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            padding: 30px;
            margin-top: 40px;
            text-align: center;
        }

        .contact-card h3 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 15px;
        }

        .contact-card p {
            color: #4a5568;
            margin-bottom: 20px;
        }

        .contact-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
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

            .toc-grid {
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
                font-size: 32px;
            }
            
            .page-header p {
                font-size: 16px;
            }

            .terms-content {
                padding: 30px 20px;
            }

            .terms-content h2 {
                font-size: 22px;
            }

            .terms-content h3 {
                font-size: 18px;
            }

            .terms-content p,
            .terms-content li {
                font-size: 14px;
            }

            .toc-grid {
                grid-template-columns: 1fr;
            }

            .quick-links {
                flex-direction: column;
            }

            .quick-link {
                text-align: center;
            }

            .contact-buttons {
                flex-direction: column;
            }

            .contact-buttons .btn {
                width: 100%;
                justify-content: center;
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

            .terms-content h2 {
                font-size: 20px;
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

        /* Print styles */
        @media print {
            .navbar,
            .whatsapp-float,
            .footer,
            .quick-links,
            .contact-buttons,
            .mobile-menu-btn {
                display: none;
            }

            .terms-content {
                box-shadow: none;
                padding: 20px;
            }

            .page-header {
                background: none;
                color: black;
                padding: 20px 0;
                margin: 0;
            }

            .page-header h1 {
                color: black;
                text-shadow: none;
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
    <a href="https://wa.me/254727037374?text=Hello%20JamboSafaris!%20I%20have%20a%20question%20about%20your%20terms%20and%20conditions%20or%20booking%20policies." 
       class="whatsapp-float" 
       target="_blank" 
       rel="noopener noreferrer">
        <i class="fab fa-whatsapp"></i>
        <span class="tooltip">Questions about terms? Chat with us</span>
    </a>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Terms and Conditions</h1>
            <p>Please read these terms carefully before booking your safari</p>
        </div>
    </section>

    <div class="container">
        <!-- Quick Links -->
        <div class="quick-links">
            <a href="#acceptance" class="quick-link"><i class="fas fa-check-circle"></i> Acceptance</a>
            <a href="#booking" class="quick-link"><i class="fas fa-calendar-check"></i> Booking</a>
            <a href="#pricing" class="quick-link"><i class="fas fa-tag"></i> Pricing</a>
            <a href="#cancellation" class="quick-link"><i class="fas fa-times-circle"></i> Cancellation</a>
            <a href="#liability" class="quick-link"><i class="fas fa-shield-alt"></i> Liability</a>
            <a href="#contact" class="quick-link"><i class="fas fa-envelope"></i> Contact</a>
        </div>

        <!-- Main Content -->
        <div class="terms-content">
            <div class="last-updated">
                <i class="fas fa-calendar-alt"></i> Last Updated: <?php echo $last_updated; ?>
            </div>

            <!-- Table of Contents -->
            <div class="toc">
                <h3><i class="fas fa-list"></i> Table of Contents</h3>
                <div class="toc-grid">
                    <a href="#acceptance" class="toc-item">1. Acceptance of Terms</a>
                    <a href="#company-info" class="toc-item">2. Company Information</a>
                    <a href="#booking" class="toc-item">3. Booking and Contract</a>
                    <a href="#pricing" class="toc-item">4. Pricing and Payments</a>
                    <a href="#cancellation" class="toc-item">5. Cancellation Policy</a>
                    <a href="#changes" class="toc-item">6. Changes to Bookings</a>
                    <a href="#insurance" class="toc-item">7. Travel Insurance</a>
                    <a href="#responsibilities" class="toc-item">8. Client Responsibilities</a>
                    <a href="#activities" class="toc-item">9. Safari Activities</a>
                    <a href="#accommodation" class="toc-item">10. Accommodation</a>
                    <a href="#liability" class="toc-item">11. Liability</a>
                    <a href="#intellectual-property" class="toc-item">12. Intellectual Property</a>
                    <a href="#privacy" class="toc-item">13. Privacy</a>
                    <a href="#dispute-resolution" class="toc-item">14. Dispute Resolution</a>
                    <a href="#complaints" class="toc-item">15. Complaints</a>
                    <a href="#photography" class="toc-item">16. Photography</a>
                    <a href="#accessibility" class="toc-item">17. Accessibility</a>
                    <a href="#severability" class="toc-item">18. Severability</a>
                    <a href="#entire-agreement" class="toc-item">19. Entire Agreement</a>
                    <a href="#contact" class="toc-item">20. Contact Information</a>
                    <a href="#kenyan-residents" class="toc-item">21. Kenyan Residents</a>
                    <a href="#updates" class="toc-item">22. Updates to Terms</a>
                </div>
            </div>

            <!-- Dynamic Content from Database or Default -->
            <?php echo $terms_content; ?>

            <!-- Important Note -->
            <div class="important-note">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Important:</strong> By proceeding with a booking, you acknowledge that you have read, understood, and agree to be bound by these Terms and Conditions.
            </div>

            <!-- Contact Card -->
            <div class="contact-card">
                <h3><i class="fas fa-file-contract"></i> Questions About Our Terms?</h3>
                <p>If you have any questions about these Terms and Conditions, please contact our customer service team:</p>
                <div class="contact-buttons">
                    <a href="mailto:<?php echo $contact_email; ?>" class="btn btn-primary">
                        <i class="fas fa-envelope"></i> Email Us
                    </a>
                    <a href="https://wa.me/254727037374" class="btn btn-outline" target="_blank">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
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
                        <li><a href="terms.php" class="active">Terms & Conditions</a></li>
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
            const target = document.querySelector(window.location.hash);
            if (target) {
                setTimeout(() => {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }, 100);
            }
        }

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