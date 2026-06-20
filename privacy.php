<?php
// privacy.php - JamboSafaris Privacy Policy Page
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

// Get privacy policy content from database if available
$privacy_content = '';
$last_updated = 'January 1, 2025';

$content_check = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'privacy_policy_content'");
if($content_check && $content_check->num_rows > 0) {
    $privacy_content = $content_check->fetch_assoc()['setting_value'];
}

$updated_check = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'privacy_policy_updated'");
if($updated_check && $updated_check->num_rows > 0) {
    $last_updated = $updated_check->fetch_assoc()['setting_value'];
}

// If no content in database, use default
if(empty($privacy_content)) {
    $privacy_content = "
    <h2>1. Introduction</h2>
    <p>Welcome to {$company_name} (\"we,\" \"our,\" or \"us\"). We are committed to protecting your personal information and your right to privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website {$website_url} and use our safari booking services.</p>
    <p>Please read this privacy policy carefully. If you do not agree with the terms of this privacy policy, please do not access the site.</p>

    <h2>2. Information We Collect</h2>
    <p>We collect personal information that you voluntarily provide to us when you register on the Services, express an interest in obtaining information about us or our products and services, when you participate in activities on the Services, or otherwise when you contact us.</p>
    <p>The personal information we collect may include:</p>
    <ul>
        <li><strong>Name and Contact Data:</strong> First and last name, email address, postal address, phone number, and similar contact data.</li>
        <li><strong>Credentials:</strong> Passwords, password hints, and similar security information used for authentication and account access.</li>
        <li><strong>Payment Data:</strong> We collect data necessary to process your payment if you make bookings, such as your payment instrument number (e.g., credit card number), and the security code associated with your payment instrument. All payment data is stored by our payment processor and you should review its privacy policies.</li>
        <li><strong>Travel Information:</strong> Passport details, visa information, dietary requirements, health information relevant to your safari, and emergency contact details.</li>
    </ul>

    <h2>3. How We Use Your Information</h2>
    <p>We use personal information collected via our Services for a variety of business purposes described below:</p>
    <ul>
        <li>To facilitate account creation and login process.</li>
        <li>To send administrative information to you, such as changes to our terms, conditions, and policies.</li>
        <li>To fulfill and manage your bookings, including processing payments and sending confirmations.</li>
        <li>To post testimonials with your consent.</li>
        <li>To request feedback and contact you about your use of our Services.</li>
        <li>To manage user accounts and keep them working.</li>
        <li>To deliver targeted advertising to you.</li>
        <li>To protect our Services and keep you safe.</li>
        <li>To enforce our terms, conditions, and policies.</li>
        <li>To respond to legal requests and prevent harm.</li>
        <li>For other business purposes such as data analysis, identifying usage trends, determining the effectiveness of our promotional campaigns, and operating and expanding our business activities.</li>
    </ul>

    <h2>4. Will Your Information Be Shared With Anyone?</h2>
    <p>We only share information with your consent, to comply with laws, to provide you with services, to protect your rights, or to fulfill business obligations. We may process or share your data based on the following legal basis:</p>
    <ul>
        <li><strong>Consent:</strong> We may process your data if you have given us specific consent to use your personal information for a specific purpose.</li>
        <li><strong>Legitimate Interests:</strong> We may process your data when it is reasonably necessary to achieve our legitimate business interests.</li>
        <li><strong>Performance of a Contract:</strong> Where we have entered into a contract with you, we may process your personal information to fulfill the terms of our contract.</li>
        <li><strong>Legal Obligations:</strong> We may disclose your information where we are legally required to do so in order to comply with applicable law, governmental requests, a judicial proceeding, court order, or legal process.</li>
        <li><strong>Vital Interests:</strong> We may disclose your information where we believe it is necessary to investigate, prevent, or take action regarding potential violations of our policies, suspected fraud, situations involving potential threats to the safety of any person and illegal activities, or as evidence in litigation in which we are involved.</li>
    </ul>
    <p>Specifically, we may share data with:</p>
    <ul>
        <li><strong>Service Providers:</strong> We may share your information with third party vendors, service providers, contractors, or agents who perform services for us or on your behalf and require access to such information to do that work. Examples include: payment processing, data analysis, email delivery, hosting services, customer service, and marketing efforts.</li>
        <li><strong>Business Partners:</strong> We may share your information with our business partners to offer you certain products, services or promotions.</li>
        <li><strong>Lodges and Safari Operators:</strong> To fulfill your bookings, we share necessary information with lodges, camps, and safari operators.</li>
    </ul>

    <h2>5. How Long Do We Keep Your Information?</h2>
    <p>We will only keep your personal information for as long as it is necessary for the purposes set out in this privacy policy, unless a longer retention period is required or permitted by law (such as tax, accounting, or other legal requirements). No purpose in this policy will require us keeping your personal information for longer than the period of time in which users have an account with us.</p>
    <p>When we have no ongoing legitimate business need to process your personal information, we will either delete or anonymize it, or, if this is not possible (for example, because your personal information has been stored in backup archives), then we will securely store your personal information and isolate it from any further processing until deletion is possible.</p>

    <h2>6. How Do We Keep Your Information Safe?</h2>
    <p>We have implemented appropriate technical and organizational security measures designed to protect the security of any personal information we process. However, despite our safeguards and efforts to secure your information, no electronic transmission over the Internet or information storage technology can be guaranteed to be 100% secure, so we cannot promise or guarantee that hackers, cybercriminals, or other unauthorized third parties will not be able to defeat our security and improperly collect, access, steal, or modify your information.</p>

    <h2>7. Do We Collect Information From Minors?</h2>
    <p>We do not knowingly solicit data from or market to children under 18 years of age. By using the Services, you represent that you are at least 18 or that you are the parent or guardian of such a minor and consent to such minor dependent's use of the Services. If we learn that personal information from users less than 18 years of age has been collected, we will deactivate the account and take reasonable measures to promptly delete such data from our records.</p>

    <h2>8. Your Privacy Rights</h2>
    <p>You may review, change, or terminate your account at any time, subject to any outstanding bookings.</p>
    <p>If you are a resident in the European Economic Area (EEA) or United Kingdom (UK), you have certain data protection rights. We aim to take reasonable steps to allow you to correct, amend, delete, or limit the use of your personal information.</p>
    <p>If you are a resident of Kenya, you have the right to access, correct, or delete your personal information under the Data Protection Act, 2019.</p>
    <p>In certain circumstances, you have the following data protection rights:</p>
    <ul>
        <li>The right to access, update or delete the information we have on you.</li>
        <li>The right of rectification - the right to have your information corrected if it is inaccurate or incomplete.</li>
        <li>The right to object - to object to our processing of your personal information.</li>
        <li>The right of restriction - the right to request that we restrict the processing of your personal information.</li>
        <li>The right to data portability - the right to be provided with a copy of your personal information in a structured, machine-readable and commonly used format.</li>
        <li>The right to withdraw consent - the right to withdraw your consent at any time.</li>
    </ul>

    <h2>9. Cookies and Tracking Technologies</h2>
    <p>We may use cookies and similar tracking technologies (like web beacons and pixels) to access or store information. Specific information about how we use such technologies and how you can refuse certain cookies is set out in our Cookie Policy.</p>

    <h2>10. Third-Party Websites</h2>
    <p>The Services may contain links to other websites that are not operated by us. If you click on a third party link, you will be directed to that third party's site. We strongly advise you to review the Privacy Policy of every site you visit. We have no control over and assume no responsibility for the content, privacy policies, or practices of any third party sites or services.</p>

    <h2>11. Data Breach</h2>
    <p>A privacy breach occurs when there is unauthorized access to or collection, use, disclosure or disposal of personal information. You will be notified about any data breach when we believe you are at risk of serious harm. In the event of a data breach, we will immediately investigate and notify the relevant authorities within 72 hours of becoming aware of the breach, in accordance with Kenyan data protection laws.</p>

    <h2>12. Changes to This Privacy Policy</h2>
    <p>We may update this privacy policy from time to time in order to reflect, for example, changes to our practices or for other operational, legal, or regulatory reasons. We will notify you of any changes by posting the new privacy policy on this page and updating the \"Last Updated\" date. You are advised to review this privacy policy periodically for any changes. Changes to this privacy policy are effective when they are posted on this page.</p>

    <h2>13. Contact Us</h2>
    <p>If you have questions or comments about this policy, you may contact our Data Protection Officer (DPO) by email at <a href=\"mailto:privacy@jambosafaris.co.ke\">privacy@jambosafaris.co.ke</a>, by phone at {$contact_phone}, or by post to:</p>
    <address>
        {$company_name}<br>
        Data Protection Officer<br>
        {$contact_address}
    </address>

    <h2>14. Specific Provisions for Kenyan Residents</h2>
    <p>Under the Kenyan Data Protection Act, 2019, you have the following specific rights:</p>
    <ul>
        <li>The right to be informed of the use to which their personal data is to be put.</li>
        <li>The right to access their personal data in our custody.</li>
        <li>The right to object to the processing of all or part of their personal data.</li>
        <li>The right to correction of false or misleading personal data.</li>
        <li>The right to deletion of false or misleading personal data.</li>
    </ul>
    <p>You can lodge a complaint with the Office of the Data Protection Commissioner (ODPC) if you are dissatisfied with our response.</p>

    <h2>15. M-Pesa and Mobile Money Information</h2>
    <p>If you use M-Pesa or other mobile money services to pay for bookings, we collect transaction details but do not store your M-Pesa PIN or password. All mobile money transactions are processed securely through Safaricom's M-Pesa API or other licensed mobile money providers. We comply with all applicable regulations from the Central Bank of Kenya regarding mobile money transactions.</p>
    ";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Privacy Policy - JamboSafaris</title>
    <meta name="description" content="Read JamboSafaris' privacy policy to understand how we collect, use, and protect your personal information when you book safaris with us.">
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

        /* ===== PRIVACY CONTENT ===== */
        .privacy-content {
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

        .privacy-content h2 {
            font-size: 24px;
            color: #1e3c3f;
            margin: 30px 0 15px;
            font-family: 'Playfair Display', serif;
        }

        .privacy-content h2:first-of-type {
            margin-top: 0;
        }

        .privacy-content h3 {
            font-size: 20px;
            color: #2d5a5f;
            margin: 25px 0 10px;
        }

        .privacy-content p {
            color: #4a5568;
            margin-bottom: 15px;
            line-height: 1.8;
        }

        .privacy-content ul, 
        .privacy-content ol {
            margin: 15px 0 20px 25px;
            color: #4a5568;
        }

        .privacy-content li {
            margin-bottom: 8px;
            line-height: 1.7;
        }

        .privacy-content strong {
            color: #1e3c3f;
        }

        .privacy-content a {
            color: #d98c2e;
            text-decoration: none;
            transition: color 0.3s;
        }

        .privacy-content a:hover {
            color: #b37326;
            text-decoration: underline;
        }

        .privacy-content address {
            font-style: normal;
            background: #f8fafc;
            padding: 15px 20px;
            border-radius: 10px;
            margin: 15px 0;
            border-left: 4px solid #d98c2e;
        }

        .privacy-content .highlight-box {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .privacy-content .highlight-box p:last-child {
            margin-bottom: 0;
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

            .privacy-content {
                padding: 30px 20px;
            }

            .privacy-content h2 {
                font-size: 22px;
            }

            .privacy-content h3 {
                font-size: 18px;
            }

            .privacy-content p,
            .privacy-content li {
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

            .privacy-content h2 {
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

            .privacy-content {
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
    <a href="https://wa.me/254727037374?text=Hello%20JamboSafaris!%20I%20have%20a%20question%20about%20your%20privacy%20policy%20or%20how%20you%20handle%20personal%20data." 
       class="whatsapp-float" 
       target="_blank" 
       rel="noopener noreferrer">
        <i class="fab fa-whatsapp"></i>
        <span class="tooltip">Questions about privacy? Chat with us</span>
    </a>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Privacy Policy</h1>
            <p>How we collect, use, and protect your personal information</p>
        </div>
    </section>

    <div class="container">
        <!-- Quick Links -->
        <div class="quick-links">
            <a href="#introduction" class="quick-link"><i class="fas fa-info-circle"></i> Introduction</a>
            <a href="#information-we-collect" class="quick-link"><i class="fas fa-database"></i> Information We Collect</a>
            <a href="#how-we-use" class="quick-link"><i class="fas fa-cogs"></i> How We Use</a>
            <a href="#your-rights" class="quick-link"><i class="fas fa-gavel"></i> Your Rights</a>
            <a href="#contact-us" class="quick-link"><i class="fas fa-envelope"></i> Contact Us</a>
        </div>

        <!-- Main Content -->
        <div class="privacy-content">
            <div class="last-updated">
                <i class="fas fa-calendar-alt"></i> Last Updated: <?php echo $last_updated; ?>
            </div>

            <!-- Table of Contents -->
            <div class="toc">
                <h3><i class="fas fa-list"></i> Table of Contents</h3>
                <div class="toc-grid">
                    <a href="#introduction" class="toc-item">1. Introduction</a>
                    <a href="#information-we-collect" class="toc-item">2. Information We Collect</a>
                    <a href="#how-we-use" class="toc-item">3. How We Use Your Information</a>
                    <a href="#sharing" class="toc-item">4. Will Your Information Be Shared?</a>
                    <a href="#data-retention" class="toc-item">5. How Long We Keep Information</a>
                    <a href="#data-security" class="toc-item">6. How We Keep Information Safe</a>
                    <a href="#minors" class="toc-item">7. Information From Minors</a>
                    <a href="#your-rights" class="toc-item">8. Your Privacy Rights</a>
                    <a href="#cookies" class="toc-item">9. Cookies and Tracking</a>
                    <a href="#third-party" class="toc-item">10. Third-Party Websites</a>
                    <a href="#data-breach" class="toc-item">11. Data Breach</a>
                    <a href="#policy-changes" class="toc-item">12. Changes to This Policy</a>
                    <a href="#contact-us" class="toc-item">13. Contact Us</a>
                    <a href="#kenyan-residents" class="toc-item">14. Kenyan Residents</a>
                    <a href="#mpesa" class="toc-item">15. M-Pesa Information</a>
                </div>
            </div>

            <!-- Dynamic Content from Database or Default -->
            <?php echo $privacy_content; ?>

            <!-- Contact Card -->
            <div class="contact-card">
                <h3><i class="fas fa-shield-alt"></i> Data Protection Inquiries</h3>
                <p>If you have any questions about how we handle your personal data or wish to exercise your privacy rights, please contact our Data Protection Officer:</p>
                <div class="contact-buttons">
                    <a href="mailto:privacy@jambosafaris.co.ke" class="btn btn-primary">
                        <i class="fas fa-envelope"></i> Email DPO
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
                        <li><a href="privacy.php" class="active">Privacy Policy</a></li>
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