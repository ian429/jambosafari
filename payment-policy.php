<?php
// payment-policy.php - JamboSafaris Payment Policy Page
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

// Get payment policy content from database if available
$payment_content = '';
$last_updated = 'January 1, 2025';

$content_check = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'payment_policy_content'");
if($content_check && $content_check->num_rows > 0) {
    $payment_content = $content_check->fetch_assoc()['setting_value'];
}

$updated_check = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'payment_policy_updated'");
if($updated_check && $updated_check->num_rows > 0) {
    $last_updated = $updated_check->fetch_assoc()['setting_value'];
}

// If no content in database, use default
if(empty($payment_content)) {
    $payment_content = "
    <h2>1. Introduction</h2>
    <p>This Payment Policy outlines the terms and conditions for payments made to {$company_name} (\"we,\" \"us,\" or \"our\") for safari packages and related services. By making a payment to us, you agree to the terms outlined in this policy.</p>

    <h2>2. Accepted Payment Methods</h2>
    <p>We accept the following payment methods to provide flexibility and convenience for our clients:</p>
    
    <h3>2.1 M-Pesa (For Kenyan Residents)</h3>
    <p>M-Pesa is our preferred payment method for Kenyan residents. To pay via M-Pesa:</p>
    <ul>
        <li><strong>PayBill Number:</strong> 123456</li>
        <li><strong>Account Number:</strong> Your Booking ID (provided in your booking confirmation)</li>
        <li><strong>Business Name:</strong> {$company_name}</li>
    </ul>
    <p>After making the payment, please send the confirmation message to <a href=\"mailto:payments@jambosafaris.co.ke\">payments@jambosafaris.co.ke</a> or forward via WhatsApp to <a href=\"https://wa.me/254727037374\">0727 037374</a>.</p>

    <h3>2.2 Bank Transfer (Local & International)</h3>
    <p><strong>Local Bank Transfer (Kenya):</strong></p>
    <ul>
        <li><strong>Bank:</strong> Equity Bank Kenya</li>
        <li><strong>Account Name:</strong> {$company_name}</li>
        <li><strong>Account Number:</strong> 1234567890</li>
        <li><strong>Branch:</strong> Diani Beach</li>
        <li><strong>SWIFT Code:</strong> EQBLKENA</li>
    </ul>
    
    <p><strong>International Bank Transfer:</strong></p>
    <ul>
        <li><strong>Bank:</strong> Equity Bank Kenya</li>
        <li><strong>Account Name:</strong> {$company_name}</li>
        <li><strong>Account Number:</strong> 1234567890</li>
        <li><strong>SWIFT Code:</strong> EQBLKENA</li>
        <li><strong>Currency:</strong> USD, EUR, GBP, or KES</li>
    </ul>
    <p>Please include your Booking ID as the payment reference. Bank transfer fees are the responsibility of the client.</p>

    <h3>2.3 Credit/Debit Cards</h3>
    <p>We accept Visa, Mastercard, and American Express through our secure payment gateway. Card payments are processed securely and we do not store your card details. A processing fee of 3% applies to all card payments.</p>

    <h3>2.4 PayPal</h3>
    <p>International clients can pay via PayPal to: <strong>payments@jambosafaris.co.ke</strong>. Please note that PayPal fees (typically 4.4% + fixed fee) will be added to your total.</p>

    <h3>2.5 Cash Payments</h3>
    <p>Cash payments can be made in person at our office in Diani Beach. We accept Kenyan Shillings, US Dollars, and Euros. Please contact us in advance to arrange cash payments.</p>

    <h2>3. Deposit Requirements</h2>
    <p><strong>3.1 Standard Deposit:</strong> A 50% deposit is required to confirm your booking. Your booking is not confirmed until we receive the deposit and issue a confirmation.</p>
    <p><strong>3.2 Last-Minute Bookings:</strong> For bookings made within 30 days of travel, full payment is required at the time of booking.</p>
    <p><strong>3.3 Group Bookings:</strong> For groups of 6 or more people, a 60% deposit is required. Contact us for group booking terms.</p>
    <p><strong>3.4 Peak Season Bookings:</strong> During peak seasons (July-October, December-January), a 75% deposit may be required for certain packages.</p>

    <h2>4. Balance Payments</h2>
    <p><strong>4.1 Due Date:</strong> The remaining balance must be paid at least 30 days before your scheduled departure.</p>
    <p><strong>4.2 Payment Reminders:</strong> We will send payment reminders via email and SMS at 45 days, 30 days, and 14 days before your departure.</p>
    <p><strong>4.3 Late Payment:</strong> If full payment is not received by the due date, we reserve the right to cancel your booking and retain your deposit. A 10% late fee may apply for payments received after the due date.</p>
    <p><strong>4.4 Early Payment:</strong> You are welcome to pay the full amount at any time. There are no discounts for early payment.</p>

    <h2>5. Pricing and Currency</h2>
    <p><strong>5.1 Quoted Prices:</strong> All prices on our website are quoted in Kenyan Shillings (KES) unless otherwise stated. For international clients, we can provide quotes in USD, EUR, or GBP upon request.</p>
    <p><strong>5.2 Exchange Rates:</strong> If you choose to pay in a foreign currency, the exchange rate will be based on the prevailing rate on the day of payment. We use the Central Bank of Kenya rate as our reference.</p>
    <p><strong>5.3 Price Guarantee:</strong> Once your booking is confirmed and deposit paid, the price is guaranteed. However, we reserve the right to adjust prices for unconfirmed bookings due to currency fluctuations, tax changes, or increased supplier costs.</p>
    <p><strong>5.4 Taxes:</strong> All prices include 16% VAT as required by Kenyan law. For international clients, VAT may be refundable upon departure - please ask us for details.</p>

    <h2>6. Refunds</h2>
    <p><strong>6.1 Refund Processing:</strong> Refunds, when applicable, will be processed within 14 business days of approval.</p>
    <p><strong>6.2 Refund Methods:</strong> Refunds will be made using the original payment method whenever possible. For M-Pesa payments, refunds will be sent back to the same M-Pesa number. For bank transfers, refunds will be made to the originating bank account.</p>
    <p><strong>6.3 Refund Fees:</strong> Any transaction fees incurred (M-Pesa, bank transfer, PayPal, or card processing fees) will be deducted from the refund amount.</p>
    <p><strong>6.4 Partial Refunds:</strong> Partial refunds may be issued for unused services, subject to our cancellation policy and at our discretion.</p>

    <h2>7. Cancellation and Refund Schedule</h2>
    <p>Please refer to our detailed <a href=\"terms.php#cancellation\">Cancellation Policy</a> in our Terms and Conditions. The refund schedule is as follows:</p>
    
    <table style=\"width:100%; border-collapse: collapse; margin: 20px 0;\">
        <thead>
            <tr style=\"background: #d98c2e; color: white;\">
                <th style=\"padding: 12px; border: 1px solid #e2e8f0; text-align: left;\">Cancellation Period</th>
                <th style=\"padding: 12px; border: 1px solid #e2e8f0; text-align: left;\">Refund Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr style=\"background: #f8fafc;\">
                <td style=\"padding: 12px; border: 1px solid #e2e8f0;\">More than 30 days before departure</td>
                <td style=\"padding: 12px; border: 1px solid #e2e8f0;\">Full refund minus KES 2,000 administrative fee</td>
            </tr>
            <tr>
                <td style=\"padding: 12px; border: 1px solid #e2e8f0;\">14-30 days before departure</td>
                <td style=\"padding: 12px; border: 1px solid #e2e8f0;\">50% of deposit refunded</td>
            </tr>
            <tr style=\"background: #f8fafc;\">
                <td style=\"padding: 12px; border: 1px solid #e2e8f0;\">Less than 14 days before departure</td>
                <td style=\"padding: 12px; border: 1px solid #e2e8f0;\">No refund</td>
            </tr>
            <tr>
                <td style=\"padding: 12px; border: 1px solid #e2e8f0;\">No-show</td>
                <td style=\"padding: 12px; border: 1px solid #e2e8f0;\">No refund</td>
            </tr>
        </tbody>
    </table>

    <h2>8. Payment Security</h2>
    <p><strong>8.1 Secure Transactions:</strong> We use industry-standard SSL encryption to protect your payment information. All payment data is transmitted securely.</p>
    <p><strong>8.2 Data Protection:</strong> We do not store your full credit card details or M-Pesa PIN. Payment information is handled by our secure payment processors.</p>
    <p><strong>8.3 Fraud Prevention:</strong> We monitor all transactions for suspicious activity. Unusual transactions may be flagged and verified before processing.</p>
    <p><strong>8.4 PCI Compliance:</strong> Our payment processing systems are PCI-DSS compliant, ensuring the highest security standards for card payments.</p>

    <h2>9. M-Pesa Specific Terms</h2>
    <p><strong>9.1 Transaction Limits:</strong> M-Pesa has daily transaction limits. For large payments, you may need to make multiple transactions or use an alternative method.</p>
    <p><strong>9.2 Confirmation:</strong> Always save the M-Pesa confirmation message and send it to us for quick verification.</p>
    <p><strong>9.3 Failed Transactions:</strong> If your M-Pesa transaction fails, the amount will be reversed to your M-Pesa account within 24-48 hours. Please contact us if this does not happen.</p>
    <p><strong>9.4 Charges:</strong> M-Pesa transaction charges apply as per Safaricom's tariff. These are your responsibility.</p>

    <h2>10. Invoicing and Receipts</h2>
    <p><strong>10.1 Proforma Invoice:</strong> A proforma invoice will be issued upon booking request.</p>
    <p><strong>10.2 Deposit Receipt:</strong> A receipt for your deposit will be emailed upon confirmation.</p>
    <p><strong>10.3 Final Invoice:</strong> A final invoice showing all payments will be issued upon full payment.</p>
    <p><strong>10.4 VAT Receipts:</strong> VAT receipts are available upon request for business clients.</p>
    <p><strong>10.5 Duplicate Receipts:</strong> Duplicate receipts can be requested by emailing <a href=\"mailto:accounts@jambosafaris.co.ke\">accounts@jambosafaris.co.ke</a>.</p>

    <h2>11. Payment Plans</h2>
    <p>For bookings made more than 90 days in advance, we offer flexible payment plans:</p>
    <ul>
        <li><strong>Standard Plan:</strong> 50% deposit, balance 30 days before travel</li>
        <li><strong>Extended Plan:</strong> 30% deposit, 30% at 60 days, 40% at 30 days before travel</li>
        <li><strong>Monthly Plan:</strong> Equal monthly installments (minimum 3 months, maximum 6 months)</li>
    </ul>
    <p>Payment plans must be agreed in writing before booking confirmation. Missed payments may result in cancellation.</p>

    <h2>12. Group Payments</h2>
    <p><strong>12.1 Single Payer:</strong> For groups, one person can make the full payment. Please provide a list of all travelers included.</p>
    <p><strong>12.2 Individual Payments:</strong> Group members can pay individually. Each person must include the group booking ID as reference.</p>
    <p><strong>12.3 Group Discounts:</strong> Group discounts, if applicable, will be applied to the total booking amount.</p>

    <h2>13. Corporate Payments</h2>
    <p>For corporate bookings, we offer:</p>
    <ul>
        <li>Corporate invoicing with PO number</li>
        <li>Net 30 payment terms for approved corporate clients</li>
        <li>Detailed receipts for accounting purposes</li>
        <li>VAT invoices for VAT-registered companies</li>
    </ul>
    <p>Contact us at <a href=\"mailto:corporate@jambosafaris.co.ke\">corporate@jambosafaris.co.ke</a> to set up corporate payment terms.</p>

    <h2>14. Disputed Charges</h2>
    <p>If you believe a charge is incorrect, please contact us immediately:</p>
    <ul>
        <li>Email: <a href=\"mailto:billing@jambosafaris.co.ke\">billing@jambosafaris.co.ke</a></li>
        <li>Phone: {$contact_phone}</li>
        <li>WhatsApp: <a href=\"https://wa.me/254727037374\">0727 037374</a></li>
    </ul>
    <p>We will investigate and respond within 5 business days. Disputes must be raised within 30 days of the transaction date.</p>

    <h2>15. Currency Conversion</h2>
    <p>For international payments, currency conversion will be handled by your bank or payment provider. We do not control exchange rates or conversion fees charged by third parties. We recommend checking with your bank about international transfer fees before sending payment.</p>

    <h2>16. Payment Confirmation</h2>
    <p>Your payment is considered complete when:</p>
    <ul>
        <li>Funds have cleared in our bank account (for bank transfers)</li>
        <li>M-Pesa confirmation message is received</li>
        <li>Card payment is approved by the payment gateway</li>
        <li>PayPal transaction is completed</li>
    </ul>
    <p>We will send a payment confirmation email within 24 hours of receiving your payment. If you don't receive confirmation, please contact us.</p>

    <h2>17. Overpayments</h2>
    <p>If you accidentally overpay, the excess amount will be:</p>
    <ul>
        <li>Held as credit for future bookings, or</li>
        <li>Refunded to you (minus transaction fees)</li>
    </ul>
    <p>Please notify us of any overpayment so we can resolve it promptly.</p>

    <h2>18. Underpayments</h2>
    <p>If you underpay, we will contact you to arrange payment of the remaining balance. Your booking may be at risk until full payment is received.</p>

    <h2>19. Special Offers and Discounts</h2>
    <p><strong>19.1 Early Bird Discount:</strong> 10% discount for bookings made 6+ months in advance.</p>
    <p><strong>19.2 Group Discount:</strong> 5% discount for groups of 6+ people.</p>
    <p><strong>19.3 Repeat Client Discount:</strong> 10% discount for returning clients.</p>
    <p><strong>19.4 Combo Discount:</strong> 15% discount when booking multiple safaris or packages.</p>
    <p>Discounts cannot be combined unless explicitly stated. All discounts are applied before VAT.</p>

    <h2>20. Contact Information</h2>
    <p>For all payment-related inquiries, please contact our accounts department:</p>
    <address>
        <strong>{$company_name} - Accounts Department</strong><br>
        {$contact_address}<br>
        Email: <a href=\"mailto:accounts@jambosafaris.co.ke\">accounts@jambosafaris.co.ke</a><br>
        Phone: {$contact_phone}<br>
        WhatsApp: <a href=\"https://wa.me/254727037374\" target=\"_blank\">0727 037374</a><br>
        Hours: Monday - Saturday, 8:00 AM - 6:00 PM EAT
    </address>

    <h2>21. Updates to This Policy</h2>
    <p>We may update this Payment Policy from time to time. The latest version will always be posted on our website with the \"Last Updated\" date. For significant changes, we may notify you by email.</p>
    ";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Payment Policy - JamboSafaris</title>
    <meta name="description" content="Learn about JamboSafaris' payment policy including accepted payment methods, deposit requirements, refunds, and M-Pesa payments.">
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

        /* ===== PAYMENT CONTENT ===== */
        .payment-content {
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

        .payment-content h2 {
            font-size: 24px;
            color: #1e3c3f;
            margin: 30px 0 15px;
            font-family: 'Playfair Display', serif;
        }

        .payment-content h2:first-of-type {
            margin-top: 0;
        }

        .payment-content h3 {
            font-size: 20px;
            color: #2d5a5f;
            margin: 25px 0 10px;
        }

        .payment-content p {
            color: #4a5568;
            margin-bottom: 15px;
            line-height: 1.8;
        }

        .payment-content ul, 
        .payment-content ol {
            margin: 15px 0 20px 25px;
            color: #4a5568;
        }

        .payment-content li {
            margin-bottom: 8px;
            line-height: 1.7;
        }

        .payment-content strong {
            color: #1e3c3f;
        }

        .payment-content a {
            color: #d98c2e;
            text-decoration: none;
            transition: color 0.3s;
        }

        .payment-content a:hover {
            color: #b37326;
            text-decoration: underline;
        }

        .payment-content address {
            font-style: normal;
            background: #f8fafc;
            padding: 15px 20px;
            border-radius: 10px;
            margin: 15px 0;
            border-left: 4px solid #d98c2e;
        }

        .payment-content .highlight-box {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .payment-content .highlight-box p:last-child {
            margin-bottom: 0;
        }

        .payment-content .mpesa-box {
            background: #e8f0fe;
            border: 2px solid #1e3c3f;
            padding: 25px;
            border-radius: 15px;
            margin: 20px 0;
            text-align: center;
        }

        .payment-content .mpesa-box h4 {
            color: #1e3c3f;
            margin-bottom: 15px;
            font-size: 22px;
        }

        .payment-content .mpesa-details {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
            margin: 20px 0;
        }

        .payment-content .mpesa-item {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .payment-content .mpesa-item strong {
            color: #d98c2e;
            font-size: 18px;
        }

        /* Table Styles */
        .payment-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .payment-content th {
            background: #d98c2e;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }

        .payment-content td {
            padding: 12px;
            border: 1px solid #e2e8f0;
        }

        .payment-content tr:nth-child(even) {
            background: #f8fafc;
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

            .payment-content {
                padding: 30px 20px;
            }

            .payment-content h2 {
                font-size: 22px;
            }

            .payment-content h3 {
                font-size: 18px;
            }

            .payment-content p,
            .payment-content li {
                font-size: 14px;
            }

            .payment-content table {
                font-size: 13px;
            }

            .payment-content th,
            .payment-content td {
                padding: 8px;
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

            .payment-content h2 {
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

            .payment-content {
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
    <a href="https://wa.me/254727037374?text=Hello%20JamboSafaris!%20I%20have%20a%20question%20about%20your%20payment%20policy%20or%20making%20a%20payment." 
       class="whatsapp-float" 
       target="_blank" 
       rel="noopener noreferrer">
        <i class="fab fa-whatsapp"></i>
        <span class="tooltip">Payment questions? Chat with us</span>
    </a>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Payment Policy</h1>
            <p>Everything you need to know about payments, deposits, and refunds</p>
        </div>
    </section>

    <div class="container">
        <!-- Quick Links -->
        <div class="quick-links">
            <a href="#accepted-methods" class="quick-link"><i class="fas fa-credit-card"></i> Payment Methods</a>
            <a href="#mpesa" class="quick-link"><i class="fas fa-mobile-alt"></i> M-Pesa</a>
            <a href="#deposit" class="quick-link"><i class="fas fa-percent"></i> Deposit</a>
            <a href="#refunds" class="quick-link"><i class="fas fa-undo-alt"></i> Refunds</a>
            <a href="#contact" class="quick-link"><i class="fas fa-envelope"></i> Contact</a>
        </div>

        <!-- Main Content -->
        <div class="payment-content">
            <div class="last-updated">
                <i class="fas fa-calendar-alt"></i> Last Updated: <?php echo $last_updated; ?>
            </div>

            <!-- Table of Contents -->
            <div class="toc">
                <h3><i class="fas fa-list"></i> Table of Contents</h3>
                <div class="toc-grid">
                    <a href="#introduction" class="toc-item">1. Introduction</a>
                    <a href="#accepted-methods" class="toc-item">2. Accepted Payment Methods</a>
                    <a href="#deposit" class="toc-item">3. Deposit Requirements</a>
                    <a href="#balance" class="toc-item">4. Balance Payments</a>
                    <a href="#pricing" class="toc-item">5. Pricing and Currency</a>
                    <a href="#refunds" class="toc-item">6. Refunds</a>
                    <a href="#cancellation-schedule" class="toc-item">7. Cancellation Schedule</a>
                    <a href="#security" class="toc-item">8. Payment Security</a>
                    <a href="#mpesa" class="toc-item">9. M-Pesa Terms</a>
                    <a href="#invoicing" class="toc-item">10. Invoicing</a>
                    <a href="#payment-plans" class="toc-item">11. Payment Plans</a>
                    <a href="#group-payments" class="toc-item">12. Group Payments</a>
                    <a href="#corporate" class="toc-item">13. Corporate Payments</a>
                    <a href="#disputes" class="toc-item">14. Disputed Charges</a>
                    <a href="#currency" class="toc-item">15. Currency Conversion</a>
                    <a href="#confirmation" class="toc-item">16. Payment Confirmation</a>
                    <a href="#overpayments" class="toc-item">17. Overpayments</a>
                    <a href="#underpayments" class="toc-item">18. Underpayments</a>
                    <a href="#discounts" class="toc-item">19. Discounts</a>
                    <a href="#contact" class="toc-item">20. Contact Information</a>
                    <a href="#updates" class="toc-item">21. Updates</a>
                </div>
            </div>

            <!-- Dynamic Content from Database or Default -->
            <?php echo $payment_content; ?>

            <!-- M-Pesa Quick Reference Box -->
            <div class="mpesa-box">
                <h4><i class="fas fa-mobile-alt"></i> Quick M-Pesa Payment</h4>
                <div class="mpesa-details">
                    <div class="mpesa-item">
                        <strong>PayBill:</strong> 123456
                    </div>
                    <div class="mpesa-item">
                        <strong>Account:</strong> Booking ID
                    </div>
                    <div class="mpesa-item">
                        <strong>Business:</strong> <?php echo $company_name; ?>
                    </div>
                </div>
                <p>Send confirmation to <a href="https://wa.me/254727037374">0727 037374 (WhatsApp)</a> or <a href="mailto:payments@jambosafaris.co.ke">payments@jambosafaris.co.ke</a></p>
            </div>

            <!-- Contact Card -->
            <div class="contact-card">
                <h3><i class="fas fa-credit-card"></i> Payment Assistance</h3>
                <p>If you need help with payments or have questions about your invoice, our accounts team is ready to assist:</p>
                <div class="contact-buttons">
                    <a href="mailto:accounts@jambosafaris.co.ke" class="btn btn-primary">
                        <i class="fas fa-envelope"></i> Email Accounts
                    </a>
                    <a href="https://wa.me/254727037374" class="btn btn-outline" target="_blank">
                        <i class="fab fa-whatsapp"></i> WhatsApp Payments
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
                        <li><a href="terms.php">Terms & Conditions</a></li>
                        <li><a href="payment-policy.php" class="active">Payment Policy</a></li>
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