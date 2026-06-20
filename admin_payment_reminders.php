<?php
// admin_payment_reminders.php - JamboSafaris Payment Reminders & Upcoming Tours
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
require_once 'email-config.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['admin_id']) && !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$message = '';
$message_type = '';

// Handle sending balance reminders
if(isset($_POST['send_balance_reminders'])) {
    $days_before = intval($_POST['days_before'] ?? 30);
    $test_mode = isset($_POST['test_mode']);
    
    // Find bookings with balance due within specified days
    $query = "SELECT b.*, u.full_name, u.email, u.phone, p.title as package_title, p.duration 
              FROM bookings b
              JOIN users u ON b.user_id = u.id
              JOIN packages p ON b.package_id = p.id
              WHERE b.status = 'confirmed' 
              AND b.deposit_paid = 1 
              AND b.balance_paid = 0
              AND b.booking_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $days_before);
    $stmt->execute();
    $bookings = $stmt->get_result();
    
    $sent_count = 0;
    $errors = [];
    
    while($booking = $bookings->fetch_assoc()) {
        try {
            $mailer = new JamboMailer($conn);
            
            // Calculate balance amount
            $balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
            $days_until = (strtotime($booking['booking_date']) - time()) / 86400;
            
            // Create email content
            $subject = "Reminder: Balance Payment Due for Your Safari - JamboSafaris";
            
            $email_body = '
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #1e3c3f; color: white; padding: 20px; text-align: center; }
                    .header h1 { margin: 0; font-size: 24px; }
                    .content { padding: 30px; background: #f9f9f9; }
                    .reminder-box { background: #fef9f0; padding: 20px; border-radius: 8px; 
                                    border-left: 4px solid #d98c2e; margin: 20px 0; }
                    .booking-details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
                    .detail-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                    .label { font-weight: bold; color: #666; }
                    .value { color: #333; }
                    .amount { font-size: 24px; color: #d98c2e; font-weight: bold; }
                    .button { background: #d98c2e; color: white; padding: 12px 25px; text-decoration: none; 
                             border-radius: 5px; display: inline-block; }
                    .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1>Jambo<span style="color: #d98c2e;">Safaris</span></h1>
                        <p>Balance Payment Reminder</p>
                    </div>
                    
                    <div class="content">
                        <h2>Hello ' . htmlspecialchars($booking['full_name']) . ',</h2>
                        <p>This is a friendly reminder that your safari is coming up soon!</p>
                        
                        <div class="reminder-box">
                            <h3 style="color: #d98c2e; margin-bottom: 10px;">⏰ Balance Payment Due</h3>
                            <p>Your balance payment of <strong>KES ' . number_format($balance_amount) . '</strong> is due.</p>
                            <p><strong>Days until your safari:</strong> ' . round($days_until) . ' days</p>
                        </div>
                        
                        <div class="booking-details">
                            <h3>Booking Reference: ' . $booking['booking_reference'] . '</h3>
                            
                            <div class="detail-row">
                                <span class="label">Package:</span>
                                <span class="value">' . htmlspecialchars($booking['package_title']) . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Travel Date:</span>
                                <span class="value">' . date('F j, Y', strtotime($booking['booking_date'])) . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Duration:</span>
                                <span class="value">' . $booking['duration'] . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Number of People:</span>
                                <span class="value">' . $booking['num_people'] . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Deposit Paid:</span>
                                <span class="value">KES ' . number_format($booking['deposit_amount']) . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Balance Due:</span>
                                <span class="value amount">KES ' . number_format($balance_amount) . '</span>
                            </div>
                        </div>
                        
                        <p style="text-align: center; margin: 30px 0;">
                            <a href="http://localhost/JamboSafari/pay-balance.php?id=' . $booking['id'] . '" class="button">
                                Pay Balance Now
                            </a>
                        </p>
                        
                        <p><strong>Payment Instructions:</strong></p>
                        <ul>
                            <li>Pay via M-PESA PayBill: 123456, Account: ' . $booking['booking_reference'] . '</li>
                            <li>Or bank transfer to Equity Bank, Account: 1234567890, Reference: ' . $booking['booking_reference'] . '</li>
                            <li>After payment, submit the details on our website</li>
                        </ul>
                        
                        <p>If you have already made the payment, please ignore this reminder.</p>
                        
                        <p>Need help? Contact us:<br>
                        📞 Phone: +254 700 123 456<br>
                        📧 Email: info@jambosafaris.co.ke<br>
                        💬 WhatsApp: 0727 037374</p>
                        
                        <p>We look forward to hosting you!</p>
                        
                        <p>Warm regards,<br>The JamboSafaris Team</p>
                    </div>
                    
                    <div class="footer">
                        <p>© ' . date('Y') . ' JamboSafaris. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>';
            
            if(!$test_mode) {
                // Get the PHPMailer instance using the getter method
                $mail = $mailer->getMailer();
                $mail->clearAddresses();
                $mail->addAddress($booking['email'], $booking['full_name']);
                $mail->Subject = $subject;
                $mail->Body = $email_body;
                $mail->AltBody = strip_tags($email_body);
                $mail->send();
                
                // Log the email using the public addEmailLog method
                $mailer->addEmailLog($booking['id'], 'balance_reminder', $booking['email']);
            }
            
            $sent_count++;
            
        } catch (Exception $e) {
            $errors[] = "Error sending to {$booking['email']}: " . $e->getMessage();
        }
    }
    
    if($test_mode) {
        $message = "TEST MODE: Found $sent_count booking(s) that would receive reminders.";
        $message_type = 'info';
    } else {
        $message = "Successfully sent $sent_count balance reminder(s).";
        if(!empty($errors)) {
            $message .= " Errors: " . implode(", ", $errors);
            $message_type = 'warning';
        } else {
            $message_type = 'success';
        }
    }
}

// Handle sending upcoming tour reminders
if(isset($_POST['send_upcoming_reminders'])) {
    $days_before = intval($_POST['upcoming_days'] ?? 7);
    $test_mode = isset($_POST['test_mode_upcoming']);
    
    // Find upcoming confirmed bookings
    $query = "SELECT b.*, u.full_name, u.email, u.phone, p.title as package_title, p.duration 
              FROM bookings b
              JOIN users u ON b.user_id = u.id
              JOIN packages p ON b.package_id = p.id
              WHERE b.status IN ('confirmed', 'pending')
              AND b.booking_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
              ORDER BY b.booking_date ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $days_before);
    $stmt->execute();
    $bookings = $stmt->get_result();
    
    $sent_count = 0;
    $errors = [];
    
    while($booking = $bookings->fetch_assoc()) {
        try {
            $mailer = new JamboMailer($conn);
            
            $days_until = (strtotime($booking['booking_date']) - time()) / 86400;
            $payment_status = $booking['balance_paid'] ? 'Fully Paid' : ($booking['deposit_paid'] ? 'Deposit Paid' : 'No Payment');
            
            // Create email content
            $subject = "Your Safari is Coming Up Soon! - JamboSafaris";
            
            $email_body = '
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #1e3c3f; color: white; padding: 20px; text-align: center; }
                    .header h1 { margin: 0; font-size: 24px; }
                    .content { padding: 30px; background: #f9f9f9; }
                    .upcoming-box { background: #dbeafe; padding: 20px; border-radius: 8px; 
                                   border-left: 4px solid #0ea5e9; margin: 20px 0; }
                    .booking-details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
                    .detail-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                    .label { font-weight: bold; color: #666; }
                    .value { color: #333; }
                    .what-to-bring { background: #f0f9f0; padding: 20px; border-radius: 8px; margin: 20px 0; }
                    .button { background: #d98c2e; color: white; padding: 12px 25px; text-decoration: none; 
                             border-radius: 5px; display: inline-block; }
                    .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1>Jambo<span style="color: #d98c2e;">Safaris</span></h1>
                        <p>Your Safari is Almost Here!</p>
                    </div>
                    
                    <div class="content">
                        <h2>Hello ' . htmlspecialchars($booking['full_name']) . ',</h2>
                        
                        <div class="upcoming-box">
                            <h3 style="color: #0ea5e9;">🎉 Your Safari Starts in ' . round($days_until) . ' Days!</h3>
                            <p>We\'re getting ready to host you on an unforgettable adventure.</p>
                        </div>
                        
                        <div class="booking-details">
                            <h3>Booking Reference: ' . $booking['booking_reference'] . '</h3>
                            
                            <div class="detail-row">
                                <span class="label">Package:</span>
                                <span class="value">' . htmlspecialchars($booking['package_title']) . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Travel Date:</span>
                                <span class="value">' . date('F j, Y', strtotime($booking['booking_date'])) . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Duration:</span>
                                <span class="value">' . $booking['duration'] . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Number of People:</span>
                                <span class="value">' . $booking['num_people'] . '</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Payment Status:</span>
                                <span class="value">' . $payment_status . '</span>
                            </div>
                        </div>
                        
                        <div class="what-to-bring">
                            <h3 style="color: #166534;">What to Bring:</h3>
                            <ul>
                                <li>Comfortable clothing (light layers)</li>
                                <li>Sun hat and sunscreen</li>
                                <li>Camera/binoculars</li>
                                <li>Insect repellent</li>
                                <li>Any personal medications</li>
                                <li>Valid ID/Passport</li>
                            </ul>
                        </div>
                        
                        <p><strong>Pickup Information:</strong></p>
                        <p>Our driver will contact you 24 hours before your safari to confirm pickup details.</p>
                        
                        <p style="text-align: center; margin: 30px 0;">
                            <a href="http://localhost/JamboSafari/booking-details.php?id=' . $booking['id'] . '" class="button">
                                View Booking Details
                            </a>
                        </p>
                        
                        <p>Need help? Contact us:<br>
                        📞 Phone: +254 700 123 456<br>
                        📧 Email: info@jambosafaris.co.ke<br>
                        💬 WhatsApp: 0727 037374</p>
                        
                        <p>We can\'t wait to see you!</p>
                        
                        <p>Warm regards,<br>The JamboSafaris Team</p>
                    </div>
                    
                    <div class="footer">
                        <p>© ' . date('Y') . ' JamboSafaris. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>';
            
            if(!$test_mode) {
                // Get the PHPMailer instance using the getter method
                $mail = $mailer->getMailer();
                $mail->clearAddresses();
                $mail->addAddress($booking['email'], $booking['full_name']);
                $mail->Subject = $subject;
                $mail->Body = $email_body;
                $mail->AltBody = strip_tags($email_body);
                $mail->send();
                
                // Log the email using the public addEmailLog method
                $mailer->addEmailLog($booking['id'], 'upcoming_reminder', $booking['email']);
            }
            
            $sent_count++;
            
        } catch (Exception $e) {
            $errors[] = "Error sending to {$booking['email']}: " . $e->getMessage();
        }
    }
    
    if($test_mode) {
        $message = "TEST MODE: Found $sent_count booking(s) that would receive upcoming reminders.";
        $message_type = 'info';
    } else {
        $message = "Successfully sent $sent_count upcoming reminder(s).";
        if(!empty($errors)) {
            $message .= " Errors: " . implode(", ", $errors);
            $message_type = 'warning';
        } else {
            $message_type = 'success';
        }
    }
}

// Get statistics for dashboard
$stats = [];

// Count bookings needing balance reminders (30 days before)
$balance_needed = $conn->query("
    SELECT COUNT(*) as count 
    FROM bookings 
    WHERE status = 'confirmed' 
    AND deposit_paid = 1 
    AND balance_paid = 0
    AND booking_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
")->fetch_assoc()['count'];

// Count upcoming bookings (7 days)
$upcoming_count = $conn->query("
    SELECT COUNT(*) as count 
    FROM bookings 
    WHERE status IN ('confirmed', 'pending')
    AND booking_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
")->fetch_assoc()['count'];

// Get unread notifications count
$unread_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Payment Reminders - JamboSafaris</title>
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
            border-radius: 5px;
            font-size: 13px;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: #4a5568;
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

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .alert-warning {
            background: #fed7aa;
            color: #9a3412;
            border: 1px solid #fed7aa;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            font-size: 14px;
            color: #718096;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .stat-card .sub-text {
            font-size: 13px;
            color: #d98c2e;
            margin-top: 5px;
        }

        /* Reminder Cards */
        .reminder-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }

        .reminder-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .reminder-card h2 {
            font-size: 20px;
            color: #1e3c3f;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .reminder-card h2 i {
            color: #d98c2e;
        }

        .reminder-card p {
            color: #4a5568;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .reminder-form {
            margin-top: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            color: #4a5568;
            font-weight: 500;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
        }

        .form-group input:focus,
        .form-group select:focus {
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

        .btn {
            padding: 12px 20px;
            border-radius: 6px;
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
            width: 100%;
            justify-content: center;
        }

        .btn-primary:hover {
            background: #b37326;
        }

        .btn-info {
            background: #0ea5e9;
            color: white;
            width: 100%;
            justify-content: center;
        }

        .btn-info:hover {
            background: #0284c7;
        }

        .info-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 13px;
        }

        .info-box h4 {
            color: #1e3c3f;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .info-box ul {
            margin-left: 20px;
            color: #4a5568;
        }

        .info-box li {
            margin-bottom: 5px;
        }

        /* Mobile Responsive */
        @media (min-width: 768px) {
            .admin-name {
                display: inline;
            }
            
            .mobile-menu-btn {
                display: none;
            }
        }

        @media (max-width: 1024px) {
            .reminder-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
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
                <li><a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="admin_packages.php"><i class="fas fa-box"></i> Packages</a></li>
                <li><a href="admin_destinations.php"><i class="fas fa-map-marker-alt"></i> Destinations</a></li>
                <li><a href="admin_bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a></li>
                <li><a href="admin_payment_codes.php"><i class="fas fa-receipt"></i> Payment Codes</a></li>
                <li><a href="admin_payment_reminders.php" class="active"><i class="fas fa-bell"></i> Payment Reminders</a></li>
                <li><a href="admin_users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="admin_notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
                <li><a href="admin_settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="page-header">
                <h1 class="page-title">Payment Reminders & Upcoming Tours</h1>
                <a href="admin_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : ($message_type == 'info' ? 'fa-info-circle' : 'fa-exclamation-triangle'); ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Balance Reminders Needed</h3>
                    <div class="number"><?php echo $balance_needed; ?></div>
                    <div class="sub-text">Bookings due in 30 days</div>
                </div>
                <div class="stat-card">
                    <h3>Upcoming Tours</h3>
                    <div class="number"><?php echo $upcoming_count; ?></div>
                    <div class="sub-text">Starting in 7 days</div>
                </div>
                <div class="stat-card">
                    <h3>Total Reminders</h3>
                    <div class="number"><?php echo $balance_needed + $upcoming_count; ?></div>
                    <div class="sub-text">Awaiting notification</div>
                </div>
            </div>

            <!-- Reminder Grid -->
            <div class="reminder-grid">
                <!-- Balance Payment Reminders -->
                <div class="reminder-card">
                    <h2><i class="fas fa-credit-card"></i> Balance Payment Reminders</h2>
                    <p>Send reminders to customers who haven't paid their balance before their safari.</p>
                    
                    <form method="POST" class="reminder-form">
                        <div class="form-group">
                            <label>Send reminders for bookings within</label>
                            <select name="days_before">
                                <option value="7">7 days before travel</option>
                                <option value="14">14 days before travel</option>
                                <option value="30" selected>30 days before travel</option>
                                <option value="45">45 days before travel</option>
                                <option value="60">60 days before travel</option>
                            </select>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" name="test_mode" id="test_mode">
                            <label for="test_mode">Test mode (count only, no emails sent)</label>
                        </div>
                        
                        <button type="submit" name="send_balance_reminders" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send Balance Reminders
                        </button>
                    </form>

                    <div class="info-box">
                        <h4><i class="fas fa-info-circle" style="color: #d98c2e;"></i> What this does:</h4>
                        <ul>
                            <li>Sends email reminders to customers with unpaid balance</li>
                            <li>Includes payment instructions and booking details</li>
                            <li>Only sends to confirmed bookings with deposit paid</li>
                            <li>Customers can click link to pay immediately</li>
                        </ul>
                    </div>
                </div>

                <!-- Upcoming Tour Reminders -->
                <div class="reminder-card">
                    <h2><i class="fas fa-calendar-check"></i> Upcoming Tour Reminders</h2>
                    <p>Send preparation information to customers with upcoming safaris.</p>
                    
                    <form method="POST" class="reminder-form">
                        <div class="form-group">
                            <label>Send reminders for bookings within</label>
                            <select name="upcoming_days">
                                <option value="3">3 days before travel</option>
                                <option value="7" selected>7 days before travel</option>
                                <option value="14">14 days before travel</option>
                                <option value="21">21 days before travel</option>
                            </select>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" name="test_mode_upcoming" id="test_mode_upcoming">
                            <label for="test_mode_upcoming">Test mode (count only, no emails sent)</label>
                        </div>
                        
                        <button type="submit" name="send_upcoming_reminders" class="btn btn-info">
                            <i class="fas fa-paper-plane"></i> Send Upcoming Reminders
                        </button>
                    </form>

                    <div class="info-box">
                        <h4><i class="fas fa-info-circle" style="color: #0ea5e9;"></i> What this does:</h4>
                        <ul>
                            <li>Sends preparation information to customers</li>
                            <li>Includes what to bring and pickup details</li>
                            <li>Works for both confirmed and pending bookings</li>
                            <li>Builds excitement before their safari</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Email Logs Preview -->
            <div class="reminder-card" style="grid-column: 1 / -1;">
                <h2><i class="fas fa-history"></i> Recent Email Logs</h2>
                
                <?php
                // Fetch recent email logs
                $logs = $conn->query("
                    SELECT el.*, b.booking_reference, u.full_name 
                    FROM email_logs el
                    JOIN bookings b ON el.booking_id = b.id
                    JOIN users u ON b.user_id = u.id
                    ORDER BY el.sent_at DESC
                    LIMIT 10
                ");
                ?>
                
                <?php if($logs && $logs->num_rows > 0): ?>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                        <thead>
                            <tr>
                                <th style="text-align: left; padding: 10px; border-bottom: 2px solid #e2e8f0;">Date</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 2px solid #e2e8f0;">Booking</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 2px solid #e2e8f0;">Customer</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 2px solid #e2e8f0;">Email Type</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 2px solid #e2e8f0;">Recipient</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($log = $logs->fetch_assoc()): ?>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #e2e8f0;"><?php echo date('M j, Y H:i', strtotime($log['sent_at'])); ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #e2e8f0;"><?php echo $log['booking_reference']; ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #e2e8f0;"><?php echo htmlspecialchars($log['full_name']); ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #e2e8f0;">
                                        <span style="background: <?php echo $log['email_type'] == 'balance_reminder' ? '#fef9f0' : '#dbeafe'; ?>; 
                                                     color: <?php echo $log['email_type'] == 'balance_reminder' ? '#9a3412' : '#1e40af'; ?>;
                                                     padding: 3px 8px; border-radius: 12px; font-size: 11px;">
                                            <?php echo str_replace('_', ' ', ucfirst($log['email_type'])); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #e2e8f0;"><?php echo $log['recipient']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; padding: 30px; color: #718096;">No email logs found.</p>
                <?php endif; ?>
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
    </script>
</body>
</html>