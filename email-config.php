<?php
// email-config.php - Email configuration for JamboSafaris

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require 'vendor/autoload.php'; // Make sure PHPMailer is installed

class JamboMailer {
    private $mail;
    private $conn;
    
    public function __construct($db_connection) {
        $this->mail = new PHPMailer(true);
        $this->conn = $db_connection;
        
        // Get email settings from database
        $settings = [];
        $result = $this->conn->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'email_%'");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
        
        // Server settings - using settings from DB or defaults
        $this->mail->isSMTP();
        $this->mail->Host       = $settings['email_host'] ?? 'smtp.gmail.com';
        $this->mail->SMTPAuth   = true;
        $this->mail->Username   = $settings['email_username'] ?? 'ianbidii7@gmail.com';
        $this->mail->Password   = $settings['email_password'] ?? 'your-app-password';
        $this->mail->SMTPSecure = $settings['email_encryption'] ?? PHPMailer::ENCRYPTION_STARTTLS;
        $this->mail->Port       = $settings['email_port'] ?? 587;
        $this->mail->CharSet    = 'UTF-8';
        
        // Default sender (what customers see)
        $from_email = $settings['email_from'] ?? 'info@jambosafaris.co.ke';
        $from_name = $settings['email_from_name'] ?? 'JamboSafaris';
        $this->mail->setFrom($from_email, $from_name);
    }
    
    /**
     * Send booking confirmation email to customer
     */
    public function sendBookingConfirmation($booking_id) {
        try {
            $booking = $this->getBookingDetails($booking_id);
            if (!$booking) return false;
            
            // Email to customer
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();
            $this->mail->addAddress($booking['email'], $booking['full_name']);
            $this->mail->addReplyTo('info@jambosafaris.co.ke', 'JamboSafaris');
            
            $this->mail->isHTML(true);
            $this->mail->Subject = "Booking Confirmation - JamboSafaris";
            $this->mail->Body = $this->getBookingConfirmationHTML($booking);
            $this->mail->AltBody = $this->getBookingConfirmationText($booking);
            
            $this->mail->send();
            
            // Send copy to admin
            $this->sendAdminAlert("New Booking #{$booking['id']}", $this->getAdminBookingAlertHTML($booking));
            
            // Log email
            $this->logEmail($booking_id, 'booking_confirmation', $booking['email']);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Email Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send payment confirmation email after admin approval
     */
    public function sendPaymentConfirmation($booking_id, $payment_details = []) {
        try {
            $booking = $this->getBookingDetails($booking_id);
            if (!$booking) return false;
            
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();
            $this->mail->addAddress($booking['email'], $booking['full_name']);
            $this->mail->addReplyTo('info@jambosafaris.co.ke', 'JamboSafaris');
            
            $this->mail->isHTML(true);
            
            // Check payment type and send appropriate email
            $payment_type = isset($payment_details['type']) ? $payment_details['type'] : 'deposit';
            
            if($payment_type == 'deposit') {
                $this->mail->Subject = "Deposit Payment Confirmed - Your Safari is Confirmed! - JamboSafaris";
                $this->mail->Body = $this->getDepositConfirmationHTML($booking);
                $this->mail->AltBody = $this->getDepositConfirmationText($booking);
            } else {
                $this->mail->Subject = "Balance Payment Confirmed - Your Safari is Fully Paid! - JamboSafaris";
                $this->mail->Body = $this->getBalanceConfirmationHTML($booking);
                $this->mail->AltBody = $this->getBalanceConfirmationText($booking);
            }
            
            $this->mail->send();
            
            $this->logEmail($booking_id, $payment_type . '_confirmation', $booking['email']);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Email Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send booking status update email
     */
    public function sendBookingStatusUpdate($booking_id, $old_status, $new_status) {
        try {
            $booking = $this->getBookingDetails($booking_id);
            if (!$booking) return false;
            
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();
            $this->mail->addAddress($booking['email'], $booking['full_name']);
            $this->mail->addReplyTo('info@jambosafaris.co.ke', 'JamboSafaris');
            
            $this->mail->isHTML(true);
            $this->mail->Subject = "Booking Status Update - JamboSafaris";
            $this->mail->Body = $this->getStatusUpdateHTML($booking, $old_status, $new_status);
            $this->mail->AltBody = $this->getStatusUpdateText($booking, $old_status, $new_status);
            
            $this->mail->send();
            
            $this->logEmail($booking_id, 'status_update', $booking['email']);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Email Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send cancellation confirmation email
     */
    public function sendCancellationConfirmation($booking_id, $reason = '') {
        try {
            $booking = $this->getBookingDetails($booking_id);
            if (!$booking) return false;
            
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();
            $this->mail->addAddress($booking['email'], $booking['full_name']);
            $this->mail->addReplyTo('info@jambosafaris.co.ke', 'JamboSafaris');
            
            $this->mail->isHTML(true);
            $this->mail->Subject = "Booking Cancellation - JamboSafaris";
            $this->mail->Body = $this->getCancellationHTML($booking, $reason);
            $this->mail->AltBody = $this->getCancellationText($booking, $reason);
            
            $this->mail->send();
            
            $this->logEmail($booking_id, 'cancellation', $booking['email']);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Email Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send payment verification request to admin
     */
    public function sendPaymentVerificationAlert($payment_request_id) {
        try {
            $stmt = $this->conn->prepare("
                SELECT pr.*, b.booking_reference, b.id as booking_id, 
                       u.full_name as user_name, u.email as user_email,
                       p.title as package_title
                FROM payment_requests pr
                JOIN bookings b ON pr.booking_id = b.id
                JOIN users u ON pr.user_id = u.id
                JOIN packages p ON b.package_id = p.id
                WHERE pr.id = ?
            ");
            $stmt->bind_param("i", $payment_request_id);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            
            if (!$request) return false;
            
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();
            $this->mail->addAddress('ianbidii7@gmail.com', 'Admin');
            $this->mail->addReplyTo('info@jambosafaris.co.ke', 'JamboSafaris');
            
            $this->mail->isHTML(true);
            $this->mail->Subject = "Payment Verification Required - Booking #{$request['booking_id']}";
            $this->mail->Body = $this->getPaymentVerificationHTML($request);
            
            $this->mail->send();
            
            return true;
            
        } catch (Exception $e) {
            error_log("Email Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Helper: Get booking details
     */
    private function getBookingDetails($booking_id) {
        $stmt = $this->conn->prepare("
            SELECT b.*, p.title as package_title, p.duration, p.price,
                   u.full_name, u.email, u.phone
            FROM bookings b
            JOIN packages p ON b.package_id = p.id
            JOIN users u ON b.user_id = u.id
            WHERE b.id = ?
        ");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Get the PHPMailer instance (for custom email sending)
     */
    public function getMailer() {
        return $this->mail;
    }
    
    /**
     * Public method to log emails (for external use)
     */
    public function addEmailLog($booking_id, $type, $recipient) {
        $this->logEmail($booking_id, $type, $recipient);
    }
    
    /**
     * Helper: Send admin alert
     */
    private function sendAdminAlert($subject, $body) {
        try {
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();
            $this->mail->addAddress('ianbidii7@gmail.com', 'Admin');
            $this->mail->addReplyTo('info@jambosafaris.co.ke', 'JamboSafaris');
            $this->mail->isHTML(true);
            $this->mail->Subject = $subject;
            $this->mail->Body = $body;
            $this->mail->send();
        } catch (Exception $e) {
            error_log("Admin Alert Error: " . $e->getMessage());
        }
    }
    
    /**
     * Helper: Log email in database
     */
    private function logEmail($booking_id, $type, $recipient) {
        // Create table if it doesn't exist
        $this->conn->query("
            CREATE TABLE IF NOT EXISTS email_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                booking_id INT NOT NULL,
                email_type VARCHAR(50) NOT NULL,
                recipient VARCHAR(100) NOT NULL,
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_booking (booking_id),
                INDEX idx_type (email_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        $stmt = $this->conn->prepare("
            INSERT INTO email_logs (booking_id, email_type, recipient, sent_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->bind_param("iss", $booking_id, $type, $recipient);
        $stmt->execute();
    }
    
    /**
     * Email Templates
     */
    private function getBookingConfirmationHTML($booking) {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1e3c3f; color: white; padding: 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 30px; background: #f9f9f9; }
                .booking-details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .detail-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                .label { font-weight: bold; color: #666; }
                .value { color: #333; }
                .package-info { background: #f0f9ff; padding: 15px; border-radius: 8px; margin: 20px 0; }
                .payment-info { background: #fef9f0; padding: 15px; border-radius: 8px; margin: 20px 0; }
                .button { display: inline-block; padding: 12px 30px; background: #d98c2e; color: white; 
                         text-decoration: none; border-radius: 50px; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Jambo<span style="color: #d98c2e;">Safaris</span></h1>
                    <p>Booking Confirmation</p>
                </div>
                
                <div class="content">
                    <h2>Hello ' . htmlspecialchars($booking['full_name']) . ',</h2>
                    <p>Thank you for booking with JamboSafaris! Your safari adventure is almost ready.</p>
                    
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
                            <span class="label">Number of People:</span>
                            <span class="value">' . $booking['num_people'] . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Duration:</span>
                            <span class="value">' . $booking['duration'] . '</span>
                        </div>
                    </div>
                    
                    <div class="package-info">
                        <h3>Package Details</h3>
                        <p><strong>' . htmlspecialchars($booking['package_title']) . '</strong></p>
                        <p>Price per person: KES ' . number_format($booking['price']) . '</p>
                    </div>
                    
                    <div class="payment-info">
                        <h3>Payment Summary</h3>
                        <div class="detail-row">
                            <span class="label">Total Amount:</span>
                            <span class="value">KES ' . number_format($booking['total_amount']) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Deposit Required (50%):</span>
                            <span class="value"><strong>KES ' . number_format($booking['deposit_amount']) . '</strong></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Balance Due Later:</span>
                            <span class="value">KES ' . number_format($booking['total_amount'] - $booking['deposit_amount']) . '</span>
                        </div>
                    </div>
                    
                    <p style="text-align: center;">
                        <a href="http://localhost/JamboSafari/booking-confirmation.php?id=' . $booking['id'] . '" class="button">
                            Complete Your Payment
                        </a>
                    </p>
                    
                    <p><strong>Next Steps:</strong></p>
                    <ol>
                        <li>Pay the 50% deposit to confirm your booking</li>
                        <li>Our team will verify your payment within 24 hours</li>
                        <li>You\'ll receive a confirmation email once payment is verified</li>
                        <li>We\'ll send you detailed safari information before your trip</li>
                    </ol>
                    
                    <p>If you have any questions, please contact us:</p>
                    <p>
                        📞 Phone: +254 700 123 456<br>
                        📧 Email: info@jambosafaris.co.ke<br>
                        💬 WhatsApp: 0727 037374
                    </p>
                </div>
                
                <div class="footer">
                    <p>© ' . date('Y') . ' JamboSafaris. All rights reserved.</p>
                    <p>Diani Beach, Kwale County, Kenya</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    private function getBookingConfirmationText($booking) {
        return "Hello " . $booking['full_name'] . ",\n\n" .
               "Thank you for booking with JamboSafaris!\n\n" .
               "Booking Reference: " . $booking['booking_reference'] . "\n" .
               "Package: " . $booking['package_title'] . "\n" .
               "Travel Date: " . date('F j, Y', strtotime($booking['booking_date'])) . "\n" .
               "Number of People: " . $booking['num_people'] . "\n\n" .
               "Payment Summary:\n" .
               "Total Amount: KES " . number_format($booking['total_amount']) . "\n" .
               "Deposit Required (50%): KES " . number_format($booking['deposit_amount']) . "\n" .
               "Balance Due Later: KES " . number_format($booking['total_amount'] - $booking['deposit_amount']) . "\n\n" .
               "Complete your payment at: http://localhost/JamboSafari/booking-confirmation.php?id=" . $booking['id'] . "\n\n" .
               "Next Steps:\n" .
               "1. Pay the 50% deposit to confirm your booking\n" .
               "2. Our team will verify your payment within 24 hours\n" .
               "3. You'll receive a confirmation email once payment is verified\n\n" .
               "Contact us:\n" .
               "Phone: +254 700 123 456\n" .
               "Email: info@jambosafaris.co.ke\n" .
               "WhatsApp: 0727 037374";
    }
    
    /**
     * Deposit Confirmation HTML Template
     */
    private function getDepositConfirmationHTML($booking) {
        $balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
        
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1e3c3f; color: white; padding: 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .success-badge { background: #d98c2e; color: white; padding: 15px; text-align: center; 
                                border-radius: 8px; margin: 20px 0; font-size: 18px; }
                .content { padding: 30px; background: #f9f9f9; }
                .booking-details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .detail-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                .label { font-weight: bold; color: #666; }
                .value { color: #333; }
                .amount { font-size: 24px; color: #d98c2e; font-weight: bold; }
                .balance-info { background: #fef9f0; padding: 15px; border-radius: 8px; margin: 20px 0; }
                .button { background: #d98c2e; color: white; padding: 12px 25px; text-decoration: none; 
                         border-radius: 5px; display: inline-block; }
                .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Jambo<span style="color: #d98c2e;">Safaris</span></h1>
                    <p>Deposit Payment Confirmed!</p>
                </div>
                
                <div class="success-badge">
                    ✓ Your deposit payment has been confirmed
                </div>
                
                <div class="content">
                    <h2>Hello ' . htmlspecialchars($booking['full_name']) . ',</h2>
                    <p>Great news! Your deposit payment has been verified and your safari booking is now <strong>CONFIRMED</strong>.</p>
                    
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
                            <span class="label">Number of People:</span>
                            <span class="value">' . $booking['num_people'] . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Deposit Paid:</span>
                            <span class="value amount">KES ' . number_format($booking['deposit_amount']) . '</span>
                        </div>
                    </div>
                    
                    <div class="balance-info">
                        <h4>Remaining Balance</h4>
                        <p>Your remaining balance of <strong>KES ' . number_format($balance_amount) . '</strong> is due 30 days before your travel date.</p>
                        <p>We\'ll send you a reminder when it\'s time to pay the balance.</p>
                    </div>
                    
                    <p><strong>What happens next?</strong></p>
                    <ul>
                        <li>Your spot is now guaranteed</li>
                        <li>We\'ll send you detailed safari information 1 week before your trip</li>
                        <li>Our team will contact you to confirm pickup details</li>
                        <li>The remaining balance can be paid later</li>
                    </ul>
                    
                    <p style="text-align: center;">
                        <a href="https://wa.me/254727037374" class="button">
                            Chat with us on WhatsApp
                        </a>
                    </p>
                    
                    <p>We can\'t wait to show you the magic of Kenya!</p>
                    
                    <p>Warm regards,<br>The JamboSafaris Team</p>
                </div>
                
                <div class="footer">
                    <p>© ' . date('Y') . ' JamboSafaris. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Deposit Confirmation Text Template
     */
    private function getDepositConfirmationText($booking) {
        $balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
        
        return "Hello " . $booking['full_name'] . ",\n\n" .
               "Great news! Your deposit payment has been verified and your safari booking is now CONFIRMED.\n\n" .
               "Booking Reference: " . $booking['booking_reference'] . "\n" .
               "Package: " . $booking['package_title'] . "\n" .
               "Travel Date: " . date('F j, Y', strtotime($booking['booking_date'])) . "\n" .
               "Number of People: " . $booking['num_people'] . "\n" .
               "Deposit Paid: KES " . number_format($booking['deposit_amount']) . "\n\n" .
               "Remaining Balance: KES " . number_format($balance_amount) . " (due 30 days before travel)\n\n" .
               "What happens next?\n" .
               "- Your spot is now guaranteed\n" .
               "- We'll send you detailed safari information 1 week before your trip\n" .
               "- Our team will contact you to confirm pickup details\n" .
               "- The remaining balance can be paid later\n\n" .
               "Chat with us on WhatsApp: https://wa.me/254727037374\n\n" .
               "We can't wait to show you the magic of Kenya!\n\n" .
               "Warm regards,\nThe JamboSafaris Team";
    }
    
    /**
     * Balance Confirmation HTML Template
     */
    private function getBalanceConfirmationHTML($booking) {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1e3c3f; color: white; padding: 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .success-badge { background: #38a169; color: white; padding: 15px; text-align: center; 
                                border-radius: 8px; margin: 20px 0; font-size: 18px; }
                .content { padding: 30px; background: #f9f9f9; }
                .booking-details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .detail-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                .label { font-weight: bold; color: #666; }
                .value { color: #333; }
                .amount { font-size: 24px; color: #38a169; font-weight: bold; }
                .fully-paid { background: #dcfce7; padding: 15px; border-radius: 8px; margin: 20px 0; 
                             text-align: center; border: 2px solid #38a169; }
                .button { background: #d98c2e; color: white; padding: 12px 25px; text-decoration: none; 
                         border-radius: 5px; display: inline-block; }
                .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Jambo<span style="color: #d98c2e;">Safaris</span></h1>
                    <p>Balance Payment Confirmed!</p>
                </div>
                
                <div class="success-badge">
                    ✓ Your balance payment has been confirmed
                </div>
                
                <div class="content">
                    <h2>Hello ' . htmlspecialchars($booking['full_name']) . ',</h2>
                    <p>Excellent news! Your balance payment has been verified and your safari booking is now <strong>FULLY PAID</strong>.</p>
                    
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
                            <span class="label">Number of People:</span>
                            <span class="value">' . $booking['num_people'] . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Balance Paid:</span>
                            <span class="value amount">KES ' . number_format($booking['total_amount'] - $booking['deposit_amount']) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Total Paid:</span>
                            <span class="value amount">KES ' . number_format($booking['total_amount']) . '</span>
                        </div>
                    </div>
                    
                    <div class="fully-paid">
                        <h3 style="color: #166534;">✓ FULLY PAID</h3>
                        <p>Your booking is now completely paid. You\'re all set for your safari adventure!</p>
                    </div>
                    
                    <p><strong>What happens next?</strong></p>
                    <ul>
                        <li>Your booking is fully confirmed and paid</li>
                        <li>We\'ll send you detailed safari information 1 week before your trip</li>
                        <li>Our team will contact you to confirm pickup details</li>
                        <li>No further payments are required</li>
                    </ul>
                    
                    <p style="text-align: center;">
                        <a href="https://wa.me/254727037374" class="button">
                            Chat with us on WhatsApp
                        </a>
                    </p>
                    
                    <p>Thank you for choosing JamboSafaris. We can\'t wait to host you!</p>
                    
                    <p>Warm regards,<br>The JamboSafaris Team</p>
                </div>
                
                <div class="footer">
                    <p>© ' . date('Y') . ' JamboSafaris. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Balance Confirmation Text Template
     */
    private function getBalanceConfirmationText($booking) {
        $balance_amount = $booking['total_amount'] - $booking['deposit_amount'];
        
        return "Hello " . $booking['full_name'] . ",\n\n" .
               "Excellent news! Your balance payment has been verified and your safari booking is now FULLY PAID.\n\n" .
               "Booking Reference: " . $booking['booking_reference'] . "\n" .
               "Package: " . $booking['package_title'] . "\n" .
               "Travel Date: " . date('F j, Y', strtotime($booking['booking_date'])) . "\n" .
               "Number of People: " . $booking['num_people'] . "\n" .
               "Balance Paid: KES " . number_format($balance_amount) . "\n" .
               "Total Paid: KES " . number_format($booking['total_amount']) . "\n\n" .
               "✓ FULLY PAID - Your booking is now completely paid. You're all set for your safari adventure!\n\n" .
               "What happens next?\n" .
               "- Your booking is fully confirmed and paid\n" .
               "- We'll send you detailed safari information 1 week before your trip\n" .
               "- Our team will contact you to confirm pickup details\n" .
               "- No further payments are required\n\n" .
               "Chat with us on WhatsApp: https://wa.me/254727037374\n\n" .
               "Thank you for choosing JamboSafaris. We can't wait to host you!\n\n" .
               "Warm regards,\nThe JamboSafaris Team";
    }
    
    private function getAdminBookingAlertHTML($booking) {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .alert { background: #fef3c7; padding: 20px; border-left: 4px solid #d98c2e; }
            </style>
        </head>
        <body>
            <div class="alert">
                <h2>New Booking Alert</h2>
                <p><strong>Booking ID:</strong> #' . $booking['id'] . '</p>
                <p><strong>Customer:</strong> ' . $booking['full_name'] . '</p>
                <p><strong>Email:</strong> ' . $booking['email'] . '</p>
                <p><strong>Phone:</strong> ' . $booking['phone'] . '</p>
                <p><strong>Package:</strong> ' . $booking['package_title'] . '</p>
                <p><strong>Travel Date:</strong> ' . date('Y-m-d', strtotime($booking['booking_date'])) . '</p>
                <p><strong>Deposit Amount:</strong> KES ' . number_format($booking['deposit_amount']) . '</p>
                <p><a href="http://localhost/JamboSafari/admin_view_booking.php?id=' . $booking['id'] . '">View Booking</a></p>
            </div>
        </body>
        </html>';
    }
    
    private function getPaymentVerificationHTML($request) {
        $payment_type = isset($request['payment_type']) ? $request['payment_type'] : 'deposit';
        
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .alert { background: #fef3c7; padding: 20px; border-left: 4px solid #d98c2e; }
                .type-badge { background: #d98c2e; color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="alert">
                <h2>Payment Verification Required <span class="type-badge">' . strtoupper($payment_type) . '</span></h2>
                <p><strong>Booking #:</strong> ' . $request['booking_id'] . '</p>
                <p><strong>Customer:</strong> ' . $request['user_name'] . '</p>
                <p><strong>Amount:</strong> KES ' . number_format($request['amount']) . '</p>
                <p><strong>Payment Type:</strong> ' . ucfirst($payment_type) . '</p>
                <p><strong>Payment Method:</strong> ' . strtoupper($request['payment_method']) . '</p>
                ' . ($request['mpesa_code'] ? '<p><strong>M-PESA Code:</strong> ' . $request['mpesa_code'] . '</p>' : '') . '
                ' . ($request['bank_reference'] ? '<p><strong>Bank Ref:</strong> ' . $request['bank_reference'] . '</p>' : '') . '
                <p><a href="http://localhost/JamboSafari/admin_view_booking.php?id=' . $request['booking_id'] . '">Verify Payment</a></p>
            </div>
        </body>
        </html>';
    }
    
    private function getStatusUpdateHTML($booking, $old_status, $new_status) {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1e3c3f; color: white; padding: 20px; text-align: center; }
                .content { padding: 30px; background: #f9f9f9; }
                .status-change { background: white; padding: 20px; border-radius: 8px; text-align: center; }
                .old-status { color: #999; text-decoration: line-through; }
                .new-status { color: #d98c2e; font-size: 24px; font-weight: bold; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Jambo<span style="color: #d98c2e;">Safaris</span></h1>
                </div>
                <div class="content">
                    <h2>Booking Status Update</h2>
                    <p>Your booking status has been updated:</p>
                    <div class="status-change">
                        <p class="old-status">' . ucfirst($old_status) . '</p>
                        <p>→</p>
                        <p class="new-status">' . ucfirst($new_status) . '</p>
                    </div>
                    <p><a href="http://localhost/JamboSafari/dashboard.php">View in Dashboard</a></p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    private function getStatusUpdateText($booking, $old_status, $new_status) {
        return "Your booking status has been updated from " . $old_status . " to " . $new_status . 
               "\n\nView your dashboard: http://localhost/JamboSafari/dashboard.php";
    }
    
    private function getCancellationHTML($booking, $reason) {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1e3c3f; color: white; padding: 20px; text-align: center; }
                .content { padding: 30px; background: #f9f9f9; }
                .cancellation { background: #fee2e2; padding: 20px; border-radius: 8px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Jambo<span style="color: #d98c2e;">Safaris</span></h1>
                </div>
                <div class="content">
                    <div class="cancellation">
                        <h2>Booking Cancelled</h2>
                        <p>Your booking has been cancelled.</p>
                        ' . ($reason ? '<p><strong>Reason:</strong> ' . $reason . '</p>' : '') . '
                        <p>If you have any questions, please contact us.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>';
    }
    
    private function getCancellationText($booking, $reason) {
        return "Your booking has been cancelled.\n" .
               ($reason ? "Reason: " . $reason . "\n" : "") .
               "\nContact us: info@jambosafaris.co.ke";
    }
}

// Create email_logs table if it doesn't exist
function createEmailLogsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS email_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NOT NULL,
        email_type VARCHAR(50) NOT NULL,
        recipient VARCHAR(100) NOT NULL,
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_booking (booking_id),
        INDEX idx_type (email_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $conn->query($sql);
}

// Initialize email settings table
function initEmailSettings($conn) {
    $settings = [
        ['email_host', 'smtp.gmail.com'],
        ['email_port', '587'],
        ['email_encryption', 'tls'],
        ['email_username', 'ianbidii7@gmail.com'],
        ['email_password', 'yocm fbcr nlfw oziw'],
        ['email_from', 'info@jambosafaris.co.ke'],
        ['email_from_name', 'JamboSafaris']
    ];
    
    foreach ($settings as $setting) {
        $stmt = $conn->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->bind_param("ss", $setting[0], $setting[1]);
        $stmt->execute();
    }
}

// Call this after database connection
createEmailLogsTable($conn);
initEmailSettings($conn);
?>