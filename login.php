<?php
// login.php - JamboSafaris User Login
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
require_once 'device_detector.php'; // ADD THIS LINE
session_start();

// Redirect if already logged in
if(isset($_SESSION['user_id']) || isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    if(empty($email) || empty($password)) {
        $error = "Please enter both email and password";
    } else {
        // Check users table
        $stmt = $conn->prepare("SELECT id, full_name, username, password, role FROM users WHERE email = ?");
        if($stmt === false) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if(password_verify($password, $user['password'])) {
                // Set user session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                
                // If user is admin, set admin session too
                if($user['role'] === 'admin') {
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_name'] = $user['username'];
                }
                
                // Set remember me cookie
                if($remember) {
                    setcookie('user_email', $email, time() + (86400 * 30), "/");
                }
                
                // ========== RECORD SUCCESSFUL LOGIN ==========
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                $ip = $_SERVER['REMOTE_ADDR'];
                
                $device_type = getDeviceType($user_agent);
                $browser = getBrowser($user_agent);
                $os = getOperatingSystem($user_agent);
                $location = getLocationFromIP($ip);
                
                $log_stmt = $conn->prepare("
                    INSERT INTO login_history 
                    (user_id, ip_address, user_agent, device_type, browser, operating_system, location, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'success')
                ");
                $log_stmt->bind_param("issssss", 
                    $user['id'], 
                    $ip, 
                    $user_agent, 
                    $device_type, 
                    $browser, 
                    $os, 
                    $location
                );
                $log_stmt->execute();
                // ========== END LOGIN RECORDING ==========
                
                // Redirect based on role
                if($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit();
            } else {
                $error = "Invalid email or password";
                
                // ========== RECORD FAILED LOGIN ATTEMPT ==========
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                $ip = $_SERVER['REMOTE_ADDR'];
                
                $device_type = getDeviceType($user_agent);
                $browser = getBrowser($user_agent);
                $os = getOperatingSystem($user_agent);
                
                $log_stmt = $conn->prepare("
                    INSERT INTO login_history 
                    (user_id, ip_address, user_agent, device_type, browser, operating_system, status) 
                    VALUES (?, ?, ?, ?, ?, ?, 'failed')
                ");
                $log_stmt->bind_param("isssss", 
                    $user['id'], 
                    $ip, 
                    $user_agent, 
                    $device_type, 
                    $browser, 
                    $os
                );
                $log_stmt->execute();
                // ========== END FAILED LOGIN RECORDING ==========
            }
        } else {
            $error = "Invalid email or password";
            
            // ========== RECORD FAILED LOGIN FOR UNKNOWN USER ==========
            $user_agent = $_SERVER['HTTP_USER_AGENT'];
            $ip = $_SERVER['REMOTE_ADDR'];
            
            $device_type = getDeviceType($user_agent);
            $browser = getBrowser($user_agent);
            $os = getOperatingSystem($user_agent);
            
            $log_stmt = $conn->prepare("
                INSERT INTO login_history 
                (user_id, ip_address, user_agent, device_type, browser, operating_system, status) 
                VALUES (0, ?, ?, ?, ?, ?, 'failed')
            ");
            $log_stmt->bind_param("sssss", 
                $ip, 
                $user_agent, 
                $device_type, 
                $browser, 
                $os
            );
            $log_stmt->execute();
            // ========== END FAILED LOGIN RECORDING ==========
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Login - JamboSafaris</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            background-color: #1e3c3f;
        }

        /* Safari Watermark Background */
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('https://images.unsplash.com/photo-1516426122078-c23e76319801?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0.15;
            z-index: -1;
        }

        body::after {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(30, 60, 63, 0.3) 0%, rgba(45, 90, 95, 0.3) 100%);
            z-index: -1;
        }

        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        .login-container {
            max-width: 450px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            animation: slideUp 0.5s ease;
            border: 1px solid rgba(255,255,255,0.2);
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

        .logo-section {
            background: linear-gradient(135deg, #1e3c3f 0%, #2d5a5f 100%);
            padding: 30px;
            text-align: center;
            border-bottom: 3px solid #d98c2e;
        }

        .logo-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            gap: 12px;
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
            font-size: 28px;
            font-weight: 800;
            font-family: 'Playfair Display', serif;
            color: white;
        }

        .logo-text span {
            color: #d98c2e;
        }

        .form-section {
            padding: 40px;
        }

        .form-section h2 {
            font-size: 28px;
            color: #1e3c3f;
            margin-bottom: 10px;
            font-family: 'Playfair Display', serif;
            text-align: center;
        }

        .form-section p {
            color: #4a5568;
            margin-bottom: 30px;
            text-align: center;
            font-size: 14px;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e3c3f;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            transition: all 0.3s;
            background: rgba(255,255,255,0.9);
        }

        .form-group input:focus {
            outline: none;
            border-color: #d98c2e;
            box-shadow: 0 0 0 3px rgba(217, 140, 46, 0.2);
            background: white;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
        }

        .checkbox-group input {
            width: auto;
        }

        .checkbox-group label {
            margin-bottom: 0;
            font-size: 14px;
            color: #4a5568;
            font-weight: normal;
        }

        .btn {
            width: 100%;
            padding: 14px;
            background: #d98c2e;
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn:hover {
            background: #b37326;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(217, 140, 46, 0.3);
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #4a5568;
        }

        .register-link a {
            color: #d98c2e;
            text-decoration: none;
            font-weight: 600;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .forgot-password {
            text-align: right;
            margin-bottom: 5px;
        }

        .forgot-password a {
            color: #4a5568;
            text-decoration: none;
            font-size: 13px;
        }

        .forgot-password a:hover {
            color: #d98c2e;
        }

        @media (max-width: 480px) {
            .logo-image {
                height: 40px;
            }
            .logo-text {
                font-size: 22px;
            }
            .form-section {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-section">
            <a href="index.php" class="logo-link">
                <div class="logo-image">
                    <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris">
                </div>
                <div class="logo-text">Jambo<span>Safaris</span></div>
            </a>
        </div>
        
        <div class="form-section">
            <h2>Welcome Back</h2>
            <p>Login to access your account and bookings</p>
            
            <?php if(!empty($error)): ?>
                <div class="alert"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo isset($_COOKIE['user_email']) ? htmlspecialchars($_COOKIE['user_email']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                
                <div class="forgot-password">
                    <a href="forgot-password.php">Forgot password?</a>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">Remember me</label>
                </div>
                
                <button type="submit" class="btn">Login</button>
            </form>
            
            <div class="register-link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>
</body>
</html>