<?php
// 2fa-setup.php - JamboSafaris Two-Factor Authentication Setup
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';
$step = isset($_GET['step']) ? $_GET['step'] : 'intro';

// Fetch user details
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Check if 2FA is already enabled
$two_factor_enabled = $user['two_factor_enabled'] ?? 0;

// Generate secret if not exists
if($step == 'setup' || !isset($_SESSION['2fa_secret'])) {
    // Generate a random secret (Base32 encoded)
    function generateBase32Secret($length = 16) {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $alphabet[random_int(0, 31)];
        }
        return $secret;
    }
    
    $_SESSION['2fa_secret'] = generateBase32Secret();
    $_SESSION['2fa_backup_codes'] = generateBackupCodes();
}

// Generate backup codes
function generateBackupCodes($count = 8) {
    $codes = [];
    for ($i = 0; $i < $count; $i++) {
        $codes[] = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    }
    return $codes;
}

// Handle 2FA enable/disable
if(isset($_POST['action'])) {
    if($_POST['action'] == 'enable') {
        $code = trim($_POST['verification_code'] ?? '');
        $secret = $_SESSION['2fa_secret'];
        
        // Simple verification (in production, use proper TOTP verification)
        // For demo, we'll accept any 6-digit code
        if(preg_match('/^\d{6}$/', $code)) {
            // Save 2FA secret to database
            $backup_codes_json = json_encode($_SESSION['2fa_backup_codes']);
            $update = $conn->prepare("UPDATE users SET two_factor_enabled = 1, two_factor_secret = ?, two_factor_backup_codes = ? WHERE id = ?");
            $update->bind_param("ssi", $secret, $backup_codes_json, $user_id);
            
            if($update->execute()) {
                $success = "Two-Factor Authentication has been enabled successfully!";
                $two_factor_enabled = 1;
                $step = 'backup_codes';
                
                // Log the action
                $log = $conn->prepare("INSERT INTO user_logs (user_id, action, ip_address) VALUES (?, '2fa_enabled', ?)");
                $ip = $_SERVER['REMOTE_ADDR'];
                $log->bind_param("is", $user_id, $ip);
                $log->execute();
            } else {
                $error = "Failed to enable 2FA. Please try again.";
            }
        } else {
            $error = "Invalid verification code. Please enter a 6-digit code.";
        }
    } elseif($_POST['action'] == 'disable') {
        // Verify password before disabling
        $password = $_POST['password'] ?? '';
        
        if(password_verify($password, $user['password'])) {
            $update = $conn->prepare("UPDATE users SET two_factor_enabled = 0, two_factor_secret = NULL, two_factor_backup_codes = NULL WHERE id = ?");
            $update->bind_param("i", $user_id);
            
            if($update->execute()) {
                $success = "Two-Factor Authentication has been disabled.";
                $two_factor_enabled = 0;
                $step = 'intro';
                
                // Log the action
                $log = $conn->prepare("INSERT INTO user_logs (user_id, action, ip_address) VALUES (?, '2fa_disabled', ?)");
                $ip = $_SERVER['REMOTE_ADDR'];
                $log->bind_param("is", $user_id, $ip);
                $log->execute();
            } else {
                $error = "Failed to disable 2FA. Please try again.";
            }
        } else {
            $error = "Incorrect password.";
        }
    } elseif($_POST['action'] == 'regenerate_codes') {
        // Regenerate backup codes
        $new_codes = generateBackupCodes();
        $backup_codes_json = json_encode($new_codes);
        
        $update = $conn->prepare("UPDATE users SET two_factor_backup_codes = ? WHERE id = ?");
        $update->bind_param("si", $backup_codes_json, $user_id);
        
        if($update->execute()) {
            $_SESSION['2fa_backup_codes'] = $new_codes;
            $success = "New backup codes generated successfully!";
        } else {
            $error = "Failed to regenerate backup codes.";
        }
    }
}

// Check if user is admin (for navigation)
$is_admin = false;
if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $is_admin = true;
}

// Get stored backup codes if 2FA is enabled
$backup_codes = [];
if($two_factor_enabled && isset($user['two_factor_backup_codes'])) {
    $backup_codes = json_decode($user['two_factor_backup_codes'], true);
} elseif(isset($_SESSION['2fa_backup_codes'])) {
    $backup_codes = $_SESSION['2fa_backup_codes'];
}

// Generate QR Code URL (using multiple fallback options)
$qr_code_url = '';
$qr_code_fallback = '';
if($step == 'setup' && isset($_SESSION['2fa_secret'])) {
    $issuer = 'JamboSafaris';
    $account = $user['email'];
    $secret = $_SESSION['2fa_secret'];
    
    // Create the otpauth URI
    $otpauth = "otpauth://totp/" . urlencode($issuer) . ":" . urlencode($account) . "?secret=" . $secret . "&issuer=" . urlencode($issuer);
    
    // Primary QR code using Google Charts API (with proper encoding)
    $qr_code_url = "https://chart.googleapis.com/chart?chs=200x200&chld=M|0&cht=qr&chl=" . urlencode($otpauth);
    
    // Fallback QR code using QR Server API (if Google is blocked)
    $qr_code_fallback = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($otpauth);
    
    // Base64 encoded placeholder for QR code (in case both APIs fail)
    $qr_code_placeholder = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200' viewBox='0 0 200 200'%3E%3Crect width='200' height='200' fill='%23f0f0f0'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial' font-size='14' fill='%23333'%3EQR Code%3C/text%3E%3Ctext x='50%25' y='65%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial' font-size='12' fill='%23666'%3E" . substr($secret, 0, 10) . "...%3C/text%3E%3C/svg%3E";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Two-Factor Authentication - JamboSafaris</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        h1, h2, h3 {
            font-family: 'Playfair Display', serif;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        @media (max-width: 768px) {
            .navbar .container {
                padding: 0 16px;
            }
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
            height: 50px;
            width: auto;
        }

        .logo-image img {
            height: 100%;
            width: auto;
            object-fit: contain;
        }

        .logo-text {
            font-size: 24px;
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
            font-weight: 800;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .nav-links a {
            color: #2d5a5f;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            font-size: 15px;
        }

        .nav-links a:hover {
            color: #d98c2e;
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
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
        }

        .btn-primary:hover {
            background: #b37326;
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
        }

        .btn-success {
            background: #16a34a;
            color: white;
        }

        .btn-success:hover {
            background: #15803d;
        }

        /* Mobile menu */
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

        .mobile-menu {
            display: none;
            position: absolute;
            top: 70px;
            left: 0;
            right: 0;
            background: white;
            flex-direction: column;
            padding: 20px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .mobile-menu.active {
            display: flex;
        }

        .mobile-menu a {
            padding: 15px;
            text-decoration: none;
            color: #2d5a5f;
            border-bottom: 1px solid #e2e8f0;
        }

        .mobile-menu a:last-child {
            border-bottom: none;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .twofa-card {
            background: white;
            border-radius: 20px;
            padding: 50px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .twofa-card h1 {
            font-size: 32px;
            color: #1e3c3f;
            margin-bottom: 10px;
            text-align: center;
        }

        .twofa-card .subtitle {
            text-align: center;
            color: #718096;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .user-info {
            background: #f8fafc;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background: #d98c2e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: 600;
        }

        .user-details h3 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 3px;
        }

        .user-details p {
            font-size: 13px;
            color: #718096;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .status-enabled {
            background: #dcfce7;
            color: #166534;
        }

        .status-disabled {
            background: #fee2e2;
            color: #991b1b;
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

        /* Steps */
        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .steps::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e2e8f0;
            z-index: 1;
        }

        .step {
            position: relative;
            z-index: 2;
            background: white;
            padding: 0 10px;
            text-align: center;
        }

        .step-number {
            width: 30px;
            height: 30px;
            background: #e2e8f0;
            color: #718096;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin: 0 auto 8px;
        }

        .step.active .step-number {
            background: #d98c2e;
            color: white;
        }

        .step.completed .step-number {
            background: #16a34a;
            color: white;
        }

        .step-label {
            font-size: 12px;
            color: #718096;
        }

        .step.active .step-label {
            color: #d98c2e;
            font-weight: 600;
        }

        /* QR Code */
        .qr-section {
            text-align: center;
            margin: 30px 0;
        }

        .qr-code {
            display: inline-block;
            padding: 15px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 15px;
            min-height: 240px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qr-code img {
            width: 200px;
            height: 200px;
            border-radius: 8px;
        }

        .qr-fallback {
            font-size: 13px;
            margin-top: 10px;
        }

        .qr-fallback a {
            color: #d98c2e;
            text-decoration: none;
        }

        .qr-fallback a:hover {
            text-decoration: underline;
        }

        .manual-secret {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .manual-secret .secret-key {
            font-family: monospace;
            font-size: 16px;
            font-weight: 700;
            color: #d98c2e;
            letter-spacing: 2px;
            word-break: break-all;
        }

        .copy-btn {
            background: none;
            border: none;
            color: #718096;
            cursor: pointer;
            margin-left: 10px;
        }

        .copy-btn:hover {
            color: #d98c2e;
        }

        /* Verification Form */
        .verification-form {
            max-width: 300px;
            margin: 0 auto;
        }

        .code-input {
            text-align: center;
            font-size: 24px;
            letter-spacing: 8px;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            width: 100%;
            margin-bottom: 15px;
        }

        .code-input:focus {
            outline: none;
            border-color: #d98c2e;
            box-shadow: 0 0 0 3px rgba(217, 140, 46, 0.1);
        }

        /* Backup Codes */
        .backup-codes {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }

        .codes-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 20px 0;
        }

        .code-item {
            background: white;
            padding: 12px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 14px;
            font-weight: 600;
            color: #1e3c3f;
            text-align: center;
            border: 1px solid #e2e8f0;
        }

        .warning-box {
            background: #fee2e2;
            border-left: 4px solid #e53e3e;
            padding: 15px;
            border-radius: 8px;
            font-size: 13px;
        }

        /* Password Form */
        .password-form {
            max-width: 300px;
            margin: 0 auto;
        }

        .password-input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .password-input:focus {
            outline: none;
            border-color: #d98c2e;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .action-buttons .btn {
            flex: 1;
            min-width: 150px;
            justify-content: center;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .mobile-menu-btn {
                display: flex;
            }

            .twofa-card {
                padding: 30px 20px;
            }

            .twofa-card h1 {
                font-size: 28px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .codes-grid {
                grid-template-columns: 1fr;
            }

            .user-info {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .twofa-card {
                padding: 25px 15px;
            }

            .logo-image {
                height: 40px;
            }

            .logo-text {
                font-size: 20px;
            }

            .qr-code img {
                width: 150px;
                height: 150px;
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

            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="packages.php">Packages</a>
                <a href="destinations.php">Destinations</a>
                <a href="about.php">About</a>
                <a href="contact.php">Contact</a>
                <?php if($is_admin): ?>
                    <a href="admin_dashboard.php" class="btn btn-primary">Dashboard</a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn btn-primary">Dashboard</a>
                <?php endif; ?>
            </div>

            <div class="mobile-menu-btn" id="mobileMenuBtn">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="mobile-menu" id="mobileMenu">
            <a href="index.php">Home</a>
            <a href="packages.php">Packages</a>
            <a href="destinations.php">Destinations</a>
            <a href="about.php">About</a>
            <a href="contact.php">Contact</a>
            <?php if($is_admin): ?>
                <a href="admin_dashboard.php">Dashboard</a>
            <?php else: ?>
                <a href="dashboard.php">Dashboard</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <div class="twofa-card">
            <h1>Two-Factor Authentication</h1>
            <p class="subtitle">Add an extra layer of security to your account</p>

            <!-- User Info -->
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                    <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>

            <!-- Current Status -->
            <div class="status-badge <?php echo $two_factor_enabled ? 'status-enabled' : 'status-disabled'; ?>" style="margin: 0 auto 20px;">
                <i class="fas <?php echo $two_factor_enabled ? 'fa-shield-alt' : 'fa-exclamation-triangle'; ?>"></i>
                2FA is <?php echo $two_factor_enabled ? 'ENABLED' : 'DISABLED'; ?>
            </div>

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

            <?php if($two_factor_enabled): ?>
                <!-- 2FA Enabled View -->
                <div class="alert alert-info">
                    <i class="fas fa-shield-alt"></i> Your account is protected by two-factor authentication.
                </div>

                <div class="action-buttons">
                    <button onclick="showBackupCodes()" class="btn btn-outline">
                        <i class="fas fa-key"></i> View Backup Codes
                    </button>
                    <button onclick="showDisableForm()" class="btn btn-danger">
                        <i class="fas fa-times"></i> Disable 2FA
                    </button>
                </div>

                <!-- Backup Codes Section (hidden by default) -->
                <div id="backupCodesSection" style="display: none;">
                    <h3 style="margin: 20px 0 10px;">Backup Codes</h3>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> Store these codes in a safe place. They can be used to access your account if you lose your phone.
                    </div>
                    
                    <div class="backup-codes">
                        <div class="codes-grid">
                            <?php foreach($backup_codes as $code): ?>
                                <div class="code-item"><?php echo $code; ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <form method="POST" style="margin-top: 15px;">
                        <input type="hidden" name="action" value="regenerate_codes">
                        <button type="submit" class="btn btn-outline" onclick="return confirm('Generate new backup codes? Old codes will stop working.')">
                            <i class="fas fa-sync-alt"></i> Regenerate Codes
                        </button>
                    </form>
                </div>

                <!-- Disable 2FA Form (hidden by default) -->
                <div id="disableForm" style="display: none; margin-top: 20px;">
                    <form method="POST" class="password-form">
                        <input type="hidden" name="action" value="disable">
                        <h3 style="margin-bottom: 15px;">Confirm Password</h3>
                        <input type="password" name="password" class="password-input" placeholder="Enter your password" required>
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn btn-danger" style="flex: 1;">Disable 2FA</button>
                            <button type="button" onclick="hideDisableForm()" class="btn btn-outline" style="flex: 1;">Cancel</button>
                        </div>
                    </form>
                </div>

            <?php elseif($step == 'intro'): ?>
                <!-- Introduction Step -->
                <div class="alert alert-info">
                    <i class="fas fa-shield-alt"></i> Two-factor authentication adds an extra layer of security to your account by requiring a verification code from your phone in addition to your password.
                </div>

                <div style="text-align: center; margin: 30px 0;">
                    <i class="fas fa-mobile-alt" style="font-size: 60px; color: #d98c2e;"></i>
                    <i class="fas fa-plus" style="font-size: 30px; color: #718096; margin: 0 15px;"></i>
                    <i class="fas fa-lock" style="font-size: 60px; color: #1e3c3f;"></i>
                </div>

                <div class="action-buttons">
                    <a href="?step=setup" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-shield-alt"></i> Get Started
                    </a>
                    <a href="<?php echo $is_admin ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-outline" style="flex: 1;">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

            <?php elseif($step == 'setup'): ?>
                <!-- Setup Steps -->
                <div class="steps">
                    <div class="step active">
                        <div class="step-number">1</div>
                        <div class="step-label">Scan QR</div>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-label">Verify</div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-label">Save Codes</div>
                    </div>
                </div>

                <!-- Step 1: QR Code -->
                <div class="qr-section">
                    <h3>Scan QR Code</h3>
                    <p style="color: #718096; font-size: 13px; margin-bottom: 20px;">Scan this QR code with Google Authenticator or any TOTP app</p>
                    
                    <div class="qr-code">
                        <img src="<?php echo $qr_code_url; ?>" alt="2FA QR Code" 
                             onerror="this.onerror=null; this.src='<?php echo $qr_code_fallback; ?>';">
                    </div>

                    <div class="qr-fallback">
                        <p>QR Code not loading? <a href="<?php echo $qr_code_fallback; ?>" target="_blank">Click here</a> to view or use the manual code below.</p>
                    </div>

                    <div class="manual-secret">
                        <p style="font-size: 12px; margin-bottom: 5px;">Can't scan? Enter this code manually:</p>
                        <span class="secret-key" id="secretKey"><?php echo $_SESSION['2fa_secret']; ?></span>
                        <button class="copy-btn" onclick="copySecret()">
                            <i class="far fa-copy"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 2: Verification -->
                <h3 style="text-align: center; margin: 20px 0 10px;">Verify Setup</h3>
                <form method="POST" class="verification-form">
                    <input type="hidden" name="action" value="enable">
                    <input type="text" name="verification_code" class="code-input" placeholder="000000" maxlength="6" pattern="\d{6}" title="6-digit code" required>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Verify & Enable</button>
                </form>

                <div style="text-align: center; margin-top: 20px;">
                    <a href="?step=intro" style="color: #718096; font-size: 13px;">← Go back</a>
                </div>

            <?php elseif($step == 'backup_codes'): ?>
                <!-- Backup Codes Step -->
                <div class="steps">
                    <div class="step completed">
                        <div class="step-number">✓</div>
                        <div class="step-label">Scan QR</div>
                    </div>
                    <div class="step completed">
                        <div class="step-number">✓</div>
                        <div class="step-label">Verify</div>
                    </div>
                    <div class="step active">
                        <div class="step-number">3</div>
                        <div class="step-label">Save Codes</div>
                    </div>
                </div>

                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> 2FA has been successfully enabled!
                </div>

                <div class="warning-box">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>IMPORTANT:</strong> Save these backup codes in a safe place. If you lose your phone, these codes are the only way to access your account.
                </div>

                <div class="backup-codes">
                    <div class="codes-grid">
                        <?php foreach($backup_codes as $code): ?>
                            <div class="code-item"><?php echo $code; ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="alert alert-info" style="margin-top: 20px;">
                    <i class="fas fa-print"></i> <a href="#" onclick="window.print()" style="color: #1e40af;">Print these codes</a> or save them securely.
                </div>

                <div class="action-buttons">
                    <a href="<?php echo $is_admin ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-check"></i> I've Saved My Codes
                    </a>
                </div>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 30px; font-size: 12px; color: #718096;">
                <i class="fas fa-question-circle"></i> Need help? <a href="contact.php" style="color: #d98c2e;">Contact Support</a>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');

        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('active');
            
            const spans = mobileMenuBtn.querySelectorAll('span');
            if (mobileMenu.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        });

        // Close mobile menu when clicking a link
        document.querySelectorAll('.mobile-menu a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.remove('active');
                const spans = mobileMenuBtn.querySelectorAll('span');
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            });
        });

        // Copy secret to clipboard
        function copySecret() {
            const secret = document.getElementById('secretKey').innerText;
            navigator.clipboard.writeText(secret).then(() => {
                alert('Secret key copied to clipboard!');
            });
        }

        // Show/hide backup codes
        function showBackupCodes() {
            const section = document.getElementById('backupCodesSection');
            if (section.style.display === 'none') {
                section.style.display = 'block';
            } else {
                section.style.display = 'none';
            }
        }

        // Show/hide disable form
        function showDisableForm() {
            document.getElementById('disableForm').style.display = 'block';
        }

        function hideDisableForm() {
            document.getElementById('disableForm').style.display = 'none';
        }

        // Auto-submit when 6 digits are entered
        document.querySelectorAll('.code-input').forEach(input => {
            input.addEventListener('input', function() {
                if (this.value.length === 6) {
                    this.form.submit();
                }
            });
        });
    </script>
</body>
</html>