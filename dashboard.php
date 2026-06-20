<?php
// dashboard.php - JamboSafaris User Dashboard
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

// Get user details - FIXED: use prepared statement + check if user exists
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// If user not found in DB, destroy session and redirect
if(!$user) {
    session_destroy();
    header("Location: login.php?error=session_expired");
    exit();
}

// Safe helper: get user field with fallback
function u($user, $key, $fallback = '') {
    return isset($user[$key]) && $user[$key] !== null ? $user[$key] : $fallback;
}

// Get user's bookings
$bookings = $conn->query("
    SELECT b.*, p.title as package_title, p.duration, p.featured_image,
           DATEDIFF(b.booking_date, CURDATE()) as days_until_trip
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    WHERE b.user_id = $user_id
    ORDER BY 
        CASE 
            WHEN b.status = 'pending' THEN 1
            WHEN b.status = 'confirmed' THEN 2
            WHEN b.status = 'completed' THEN 3
            WHEN b.status = 'cancelled' THEN 4
            ELSE 5
        END,
        b.created_at DESC
");

// Get next upcoming trip
$next_trip = $conn->query("
    SELECT b.*, p.title as package_title, p.duration, p.featured_image,
           DATEDIFF(b.booking_date, CURDATE()) as days_until_trip
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    WHERE b.user_id = $user_id 
    AND b.booking_date >= CURDATE() 
    AND b.status != 'cancelled'
    ORDER BY b.booking_date ASC
    LIMIT 1
")->fetch_assoc();

// Get recommendations
$recommendations = $conn->query("
    SELECT * FROM packages 
    WHERE is_published = 1 
    ORDER BY RAND() 
    LIMIT 3
");

// Get recent activities
$recent_activities = [];

if($bookings && $bookings->num_rows > 0) {
    $bookings->data_seek(0);
    while($booking = $bookings->fetch_assoc()) {
        $recent_activities[] = [
            'type' => 'booking',
            'icon' => 'fa-calendar-check',
            'title' => 'Booking Created',
            'description' => 'Booked ' . ($booking['package_title'] ?? 'a package'),
            'date' => $booking['created_at'],
            'status' => $booking['status'],
            'link' => 'booking-details.php?id=' . $booking['id']
        ];
    }
}

// Sort activities by date (newest first)
usort($recent_activities, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// Take only the 5 most recent
$recent_activities = array_slice($recent_activities, 0, 5);

// Get statistics
$total_bookings    = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id")->fetch_assoc()['count'];
$upcoming_trips    = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id AND booking_date >= CURDATE() AND status != 'cancelled'")->fetch_assoc()['count'];
$completed_trips   = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id AND status = 'completed'")->fetch_assoc()['count'];
$total_spent       = $conn->query("SELECT SUM(total_amount) as total FROM bookings WHERE user_id = $user_id AND status = 'confirmed'")->fetch_assoc()['total'] ?? 0;
$pending_payments  = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id AND status = 'pending' AND deposit_paid = 0")->fetch_assoc()['count'];

// Safe values for display
$full_name   = htmlspecialchars(u($user, 'full_name', 'Guest'));
$email       = htmlspecialchars(u($user, 'email', ''));
$phone       = htmlspecialchars(u($user, 'phone', ''));
$country     = htmlspecialchars(u($user, 'country', 'Not set'));
$username    = htmlspecialchars(u($user, 'username', ''));
$is_local    = !empty($user['is_local']);
$created_at  = u($user, 'created_at', date('Y-m-d H:i:s'));
$avatar_char = strtoupper(substr($full_name, 0, 1)) ?: 'G';
$member_since = date('M Y', strtotime($created_at));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>My Dashboard - JamboSafaris</title>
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
        }

        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        h1, h2, h3, h4 {
            font-family: 'Playfair Display', serif;
        }

        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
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

        .logo:hover { opacity: 0.9; }

        .logo-image { height: 50px; width: auto; }
        .logo-image img { height: 100%; width: auto; object-fit: contain; }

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
        }

        .nav-links { display: flex; align-items: center; gap: 30px; }
        .nav-links a { color: #2d5a5f; text-decoration: none; font-weight: 500; transition: color 0.3s; }
        .nav-links a:hover { color: #d98c2e; }

        .mobile-menu-btn { display: none; flex-direction: column; gap: 6px; cursor: pointer; }
        .mobile-menu-btn span { width: 30px; height: 3px; background: #1e3c3f; border-radius: 3px; transition: all 0.3s; }
        .mobile-menu { display: none; }

        .btn { padding: 8px 20px; border-radius: 50px; font-weight: 600; text-decoration: none; transition: all 0.3s; display: inline-flex; align-items: center; gap: 8px; border: none; cursor: pointer; }
        .btn-outline { border: 2px solid #e2e8f0; color: #2d5a5f; background: transparent; }
        .btn-outline:hover { border-color: #d98c2e; color: #d98c2e; }
        .btn-primary { background: #d98c2e; color: white; }
        .btn-primary:hover { background: #b37326; }

        /* Dashboard */
        .dashboard { padding: 30px 0; }

        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, #1e3c3f 0%, #2d5a5f 100%);
            border-radius: 20px;
            padding: 30px;
            color: white;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-text h1 { font-size: 32px; margin-bottom: 10px; }
        .welcome-text p { opacity: 0.9; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

        .welcome-badge {
            background: rgba(217, 140, 46, 0.3);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 14px;
            border: 1px solid rgba(217, 140, 46, 0.5);
        }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }

        .stat-card { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }

        .stat-header { display: flex; align-items: center; gap: 15px; margin-bottom: 10px; }
        .stat-icon { width: 50px; height: 50px; background: #fef3c7; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; color: #d98c2e; }
        .stat-content h3 { font-size: 14px; color: #718096; font-weight: 500; }
        .stat-number { font-size: 28px; font-weight: 700; color: #1e3c3f; }
        .stat-footer { margin-top: 10px; font-size: 13px; color: #718096; }

        /* Next Trip Card */
        .next-trip-card { background: white; border-radius: 20px; padding: 30px; margin-bottom: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border: 2px solid #d98c2e; position: relative; overflow: hidden; }
        .next-trip-badge { position: absolute; top: 20px; right: 20px; background: #d98c2e; color: white; padding: 5px 15px; border-radius: 50px; font-size: 12px; font-weight: 600; }
        .next-trip-content { display: flex; gap: 30px; align-items: center; flex-wrap: wrap; }
        .next-trip-image { width: 120px; height: 120px; border-radius: 15px; overflow: hidden; flex-shrink: 0; }
        .next-trip-image img { width: 100%; height: 100%; object-fit: cover; }
        .next-trip-info h3 { font-size: 24px; color: #1e3c3f; margin-bottom: 15px; }
        .trip-details { display: flex; gap: 20px; flex-wrap: wrap; }
        .trip-detail { display: flex; align-items: center; gap: 8px; color: #4a5568; }
        .trip-detail i { color: #d98c2e; }
        .countdown { margin-top: 15px; color: #d98c2e; font-weight: 600; }

        /* Section Headers */
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .section-header h2 { font-size: 22px; color: #1e3c3f; display: flex; align-items: center; gap: 10px; }
        .section-header h2 i { color: #d98c2e; }
        .view-all { color: #d98c2e; text-decoration: none; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 5px; }
        .view-all:hover { gap: 10px; }

        /* Bookings Grid */
        .bookings-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .booking-card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: transform 0.3s; text-decoration: none; color: inherit; display: block; }
        .booking-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(217, 140, 46, 0.2); }
        .booking-image { height: 150px; position: relative; overflow: hidden; }
        .booking-image img { width: 100%; height: 100%; object-fit: cover; }
        .booking-status { position: absolute; top: 10px; right: 10px; padding: 4px 10px; border-radius: 50px; font-size: 11px; font-weight: 600; }
        .status-pending { background: #fed7aa; color: #9a3412; }
        .status-confirmed { background: #dcfce7; color: #166534; }
        .status-completed { background: #dbeafe; color: #1e40af; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .booking-content { padding: 15px; }
        .booking-title { font-size: 16px; font-weight: 700; color: #1e3c3f; margin-bottom: 8px; }
        .booking-meta { display: flex; flex-direction: column; gap: 5px; font-size: 12px; color: #718096; margin-bottom: 10px; }
        .booking-meta span { display: flex; align-items: center; gap: 5px; }
        .booking-meta i { color: #d98c2e; width: 14px; }
        .booking-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 10px; border-top: 1px solid #e2e8f0; }
        .booking-price { font-weight: 700; color: #1e3c3f; font-size: 14px; }
        .booking-link { color: #d98c2e; font-size: 12px; font-weight: 600; }

        /* Recommendations */
        .recommendations-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .recommend-card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: transform 0.3s; text-decoration: none; color: inherit; }
        .recommend-card:hover { transform: translateY(-5px); }
        .recommend-image { height: 140px; overflow: hidden; }
        .recommend-image img { width: 100%; height: 100%; object-fit: cover; }
        .recommend-content { padding: 15px; }
        .recommend-title { font-size: 16px; font-weight: 700; color: #1e3c3f; margin-bottom: 5px; }
        .recommend-price { color: #d98c2e; font-weight: 600; font-size: 14px; }

        /* Recent Activity */
        .activity-list { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .activity-item { display: flex; align-items: center; gap: 15px; padding: 15px 0; border-bottom: 1px solid #e2e8f0; text-decoration: none; color: inherit; }
        .activity-item:last-child { border-bottom: none; }
        .activity-icon { width: 40px; height: 40px; background: #fef3c7; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #d98c2e; }
        .activity-content { flex: 1; }
        .activity-title { font-weight: 600; color: #1e3c3f; margin-bottom: 3px; }
        .activity-desc { font-size: 13px; color: #718096; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .activity-status { padding: 2px 8px; border-radius: 50px; font-size: 11px; font-weight: 600; }
        .activity-time { font-size: 12px; color: #a0aec0; }

        /* Profile Section */
        .profile-section { margin-top: 40px; width: 100%; }
        .profile-section h2 { font-size: 22px; color: #1e3c3f; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .profile-section h2 i { color: #d98c2e; }

        .profile-scroll { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; gap: 20px; padding: 10px 0 20px; margin-bottom: 10px; -webkit-overflow-scrolling: touch; scrollbar-width: thin; scrollbar-color: #d98c2e #e2e8f0; }
        .profile-scroll::-webkit-scrollbar { height: 6px; }
        .profile-scroll::-webkit-scrollbar-track { background: #e2e8f0; border-radius: 10px; }
        .profile-scroll::-webkit-scrollbar-thumb { background: #d98c2e; border-radius: 10px; }

        .profile-card { min-width: 300px; scroll-snap-align: start; background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); flex-shrink: 0; }
        .profile-header { display: flex; align-items: center; gap: 20px; margin-bottom: 20px; }
        .profile-avatar { width: 70px; height: 70px; background: linear-gradient(135deg, #1e3c3f, #2d5a5f); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 28px; font-weight: 700; flex-shrink: 0; }
        .profile-info { flex: 1; }
        .profile-info h3 { font-size: 18px; color: #1e3c3f; margin-bottom: 5px; }
        .profile-info p { color: #718096; font-size: 13px; display: flex; align-items: center; gap: 8px; margin-bottom: 3px; }

        .profile-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 20px 0; }
        .profile-stat { text-align: center; padding: 10px; background: #f8fafc; border-radius: 10px; }
        .profile-stat .number { font-size: 20px; font-weight: 700; color: #1e3c3f; }
        .profile-stat .label { font-size: 11px; color: #718096; }

        .edit-profile-btn { display: block; text-align: center; padding: 10px; background: #d98c2e; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 13px; transition: background 0.3s; }
        .edit-profile-btn:hover { background: #b37326; }

        .settings-card { min-width: 280px; scroll-snap-align: start; background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); flex-shrink: 0; }
        .settings-card h3 { font-size: 18px; color: #1e3c3f; margin-bottom: 15px; display: flex; align-items: center; gap: 8px; }
        .settings-card h3 i { color: #d98c2e; }
        .setting-item { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #e2e8f0; }
        .setting-item:last-child { border-bottom: none; }
        .setting-label { color: #718096; font-size: 13px; }
        .setting-value { font-weight: 600; color: #1e3c3f; font-size: 13px; }

        .security-card { min-width: 280px; scroll-snap-align: start; background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); flex-shrink: 0; }
        .security-card h3 { font-size: 18px; color: #1e3c3f; margin-bottom: 15px; display: flex; align-items: center; gap: 8px; }
        .security-card h3 i { color: #d98c2e; }
        .security-item { display: flex; align-items: center; gap: 15px; padding: 12px 0; border-bottom: 1px solid #e2e8f0; }
        .security-item:last-child { border-bottom: none; }
        .security-icon { width: 40px; height: 40px; background: #fef3c7; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #d98c2e; }
        .security-info { flex: 1; }
        .security-title { font-weight: 600; color: #1e3c3f; font-size: 14px; }
        .security-desc { font-size: 11px; color: #718096; }
        .security-btn { padding: 6px 12px; background: transparent; border: 2px solid #d98c2e; color: #d98c2e; border-radius: 6px; font-size: 11px; font-weight: 600; text-decoration: none; transition: all 0.3s; }
        .security-btn:hover { background: #d98c2e; color: white; }

        /* Empty States */
        .empty-state { text-align: center; padding: 40px; background: white; border-radius: 15px; color: #718096; }
        .empty-state i { font-size: 48px; color: #cbd5e0; margin-bottom: 15px; }
        .empty-state h3 { color: #1e3c3f; margin-bottom: 10px; }
        .empty-state p { margin-bottom: 20px; }

        /* Scroll Hint */
        .scroll-hint { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 10px; color: #718096; font-size: 12px; }
        .scroll-hint i { color: #d98c2e; animation: bounce 2s infinite; }

        @keyframes bounce {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(5px); }
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .bookings-grid, .recommendations-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .nav-links { display: none; }
            .mobile-menu-btn { display: flex; }
            .mobile-menu { display: none; position: absolute; top: 70px; left: 0; right: 0; background: white; flex-direction: column; padding: 20px; box-shadow: 0 10px 20px rgba(0,0,0,0.1); z-index: 1000; }
            .mobile-menu.active { display: flex; }
            .mobile-menu a { padding: 15px; text-decoration: none; color: #2d5a5f; border-bottom: 1px solid #e2e8f0; }
            .mobile-menu a:last-child { border-bottom: none; }
            .welcome-section { flex-direction: column; align-items: flex-start; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
            .bookings-grid, .recommendations-grid { grid-template-columns: 1fr; gap: 15px; }
            .next-trip-content { flex-direction: column; align-items: flex-start; }
            .next-trip-image { width: 100%; height: 180px; }
            .trip-details { flex-direction: column; gap: 10px; }
            .profile-card { min-width: 260px; }
            .settings-card, .security-card { min-width: 240px; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; gap: 10px; }
            .stat-card { padding: 15px; }
            .stat-number { font-size: 22px; }
            .welcome-text h1 { font-size: 24px; }
            .profile-card { min-width: 240px; }
            .profile-header { flex-direction: column; text-align: center; }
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
                <a href="logout.php" class="btn btn-outline">Logout</a>
            </div>

            <div class="mobile-menu-btn" id="mobileMenuBtn">
                <span></span><span></span><span></span>
            </div>
        </div>

        <div class="mobile-menu" id="mobileMenu">
            <a href="index.php">Home</a>
            <a href="packages.php">Packages</a>
            <a href="destinations.php">Destinations</a>
            <a href="about.php">About</a>
            <a href="contact.php">Contact</a>
            <a href="logout.php" style="color: #e53e3e;">Logout</a>
        </div>
    </nav>

    <div class="dashboard">
        <div class="container">

            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo $full_name; ?>!</h1>
                    <p>
                        <i class="fas fa-envelope"></i> <?php echo $email; ?>
                        <?php if($is_local): ?>
                            <span style="margin-left: 15px;">🇰🇪 Local Resident</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="welcome-badge">
                    <i class="fas fa-calendar-alt"></i>
                    Member since <?php echo $member_since; ?>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon"><i class="fas fa-suitcase"></i></div>
                        <div class="stat-content">
                            <h3>Total Bookings</h3>
                            <div class="stat-number"><?php echo $total_bookings; ?></div>
                        </div>
                    </div>
                    <div class="stat-footer">All time bookings</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="stat-content">
                            <h3>Upcoming Trips</h3>
                            <div class="stat-number"><?php echo $upcoming_trips; ?></div>
                        </div>
                    </div>
                    <div class="stat-footer">Safaris ahead</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-content">
                            <h3>Completed</h3>
                            <div class="stat-number"><?php echo $completed_trips; ?></div>
                        </div>
                    </div>
                    <div class="stat-footer">Memorable experiences</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon"><i class="fas fa-coins"></i></div>
                        <div class="stat-content">
                            <h3>Total Spent</h3>
                            <div class="stat-number">KES <?php echo number_format($total_spent); ?></div>
                        </div>
                    </div>
                    <div class="stat-footer">On confirmed bookings</div>
                </div>
            </div>

            <!-- Next Trip -->
            <?php if($next_trip && !empty($next_trip['package_title'])): ?>
            <div class="next-trip-card">
                <div class="next-trip-badge">Next Adventure</div>
                <div class="next-trip-content">
                    <?php if(!empty($next_trip['featured_image'])): ?>
                    <div class="next-trip-image">
                        <img src="<?php echo htmlspecialchars($next_trip['featured_image']); ?>" alt="<?php echo htmlspecialchars($next_trip['package_title']); ?>">
                    </div>
                    <?php endif; ?>
                    <div class="next-trip-info">
                        <h3><?php echo htmlspecialchars($next_trip['package_title'] ?? 'Your Next Safari'); ?></h3>
                        <div class="trip-details">
                            <span class="trip-detail"><i class="fas fa-calendar"></i> <?php echo date('F j, Y', strtotime($next_trip['booking_date'])); ?></span>
                            <span class="trip-detail"><i class="fas fa-users"></i> <?php echo $next_trip['num_people'] ?? 1; ?> person(s)</span>
                            <?php if(!empty($next_trip['duration'])): ?>
                            <span class="trip-detail"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($next_trip['duration']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if(isset($next_trip['days_until_trip']) && $next_trip['days_until_trip'] > 0): ?>
                            <div class="countdown">
                                <i class="fas fa-hourglass-half"></i>
                                <?php echo $next_trip['days_until_trip']; ?> days until your safari!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Bookings -->
            <div class="section-header">
                <h2><i class="fas fa-history"></i> Recent Bookings</h2>
                <?php if($total_bookings > 3): ?>
                    <a href="my-bookings.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                <?php endif; ?>
            </div>

            <?php if($bookings && $bookings->num_rows > 0): ?>
            <div class="bookings-grid">
                <?php
                $count = 0;
                $bookings->data_seek(0);
                while($booking = $bookings->fetch_assoc()):
                    if($count >= 3) break;
                    $count++;
                    $status_class = '';
                    switch($booking['status']) {
                        case 'pending':   $status_class = 'status-pending';   break;
                        case 'confirmed': $status_class = 'status-confirmed'; break;
                        case 'completed': $status_class = 'status-completed'; break;
                        case 'cancelled': $status_class = 'status-cancelled'; break;
                    }
                ?>
                <a href="booking-details.php?id=<?php echo $booking['id']; ?>" class="booking-card">
                    <div class="booking-image">
                        <img src="<?php echo htmlspecialchars($booking['featured_image'] ?? ''); ?>" alt="<?php echo htmlspecialchars($booking['package_title'] ?? ''); ?>">
                        <div class="booking-status <?php echo $status_class; ?>">
                            <?php echo ucfirst($booking['status']); ?>
                        </div>
                    </div>
                    <div class="booking-content">
                        <h3 class="booking-title"><?php echo htmlspecialchars($booking['package_title'] ?? ''); ?></h3>
                        <div class="booking-meta">
                            <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></span>
                            <span><i class="fas fa-users"></i> <?php echo $booking['num_people'] ?? 1; ?> people</span>
                        </div>
                        <div class="booking-footer">
                            <span class="booking-price">KES <?php echo number_format($booking['total_amount'] ?? 0); ?></span>
                            <span class="booking-link">Details <i class="fas fa-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-suitcase"></i>
                <h3>No Bookings Yet</h3>
                <p>Ready for your Kenyan adventure? Browse our packages and book your first safari!</p>
                <a href="packages.php" class="btn btn-primary">Explore Packages</a>
            </div>
            <?php endif; ?>

            <!-- Recommended for You -->
            <div class="section-header">
                <h2><i class="fas fa-star"></i> Recommended for You</h2>
                <a href="packages.php" class="view-all">View All Packages <i class="fas fa-arrow-right"></i></a>
            </div>

            <div class="recommendations-grid">
                <?php if($recommendations && $recommendations->num_rows > 0): ?>
                    <?php while($rec = $recommendations->fetch_assoc()): ?>
                    <a href="package-details.php?id=<?php echo $rec['id']; ?>" class="recommend-card">
                        <div class="recommend-image">
                            <img src="<?php echo htmlspecialchars($rec['featured_image'] ?? ''); ?>" alt="<?php echo htmlspecialchars($rec['title'] ?? ''); ?>">
                        </div>
                        <div class="recommend-content">
                            <h3 class="recommend-title"><?php echo htmlspecialchars($rec['title'] ?? ''); ?></h3>
                            <div class="recommend-price">KES <?php echo number_format($rec['price'] ?? 0); ?> / person</div>
                        </div>
                    </a>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>

            <!-- Recent Activity -->
            <div class="section-header">
                <h2><i class="fas fa-clock"></i> Recent Activity</h2>
            </div>

            <div class="activity-list">
                <?php if(!empty($recent_activities)): ?>
                    <?php foreach($recent_activities as $activity): ?>
                    <a href="<?php echo $activity['link']; ?>" class="activity-item">
                        <div class="activity-icon">
                            <i class="fas <?php echo $activity['icon']; ?>"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title"><?php echo $activity['title']; ?></div>
                            <div class="activity-desc">
                                <?php echo $activity['description']; ?>
                                <?php if(isset($activity['status'])): ?>
                                    <span class="activity-status status-<?php echo $activity['status']; ?>">
                                        <?php echo ucfirst($activity['status']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="activity-time">
                            <?php
                            $time = strtotime($activity['date']);
                            $now  = time();
                            $diff = $now - $time;
                            if($diff < 60)          echo 'Just now';
                            elseif($diff < 3600)    echo floor($diff/60) . ' minutes ago';
                            elseif($diff < 86400)   echo floor($diff/3600) . ' hours ago';
                            else                    echo date('M j', $time);
                            ?>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state" style="padding: 30px;">
                        <p>No recent activity to show.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Profile Section -->
            <div class="profile-section">
                <h2><i class="fas fa-user-circle"></i> Your Profile</h2>

                <div class="profile-scroll">
                    <!-- Main Profile Card -->
                    <div class="profile-card">
                        <div class="profile-header">
                            <div class="profile-avatar"><?php echo $avatar_char; ?></div>
                            <div class="profile-info">
                                <h3><?php echo $full_name; ?></h3>
                                <p><i class="fas fa-envelope"></i> <?php echo $email; ?></p>
                                <?php if($phone): ?>
                                    <p><i class="fas fa-phone"></i> <?php echo $phone; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="profile-stats">
                            <div class="profile-stat">
                                <div class="number"><?php echo $total_bookings; ?></div>
                                <div class="label">Bookings</div>
                            </div>
                            <div class="profile-stat">
                                <div class="number"><?php echo $upcoming_trips; ?></div>
                                <div class="label">Upcoming</div>
                            </div>
                            <div class="profile-stat">
                                <div class="number"><?php echo $pending_payments; ?></div>
                                <div class="label">Pending</div>
                            </div>
                        </div>

                        <a href="edit-profile.php" class="edit-profile-btn">
                            <i class="fas fa-edit"></i> Edit Profile
                        </a>
                    </div>

                    <!-- Account Settings Card -->
                    <div class="settings-card">
                        <h3><i class="fas fa-cog"></i> Account Settings</h3>
                        <div class="setting-item">
                            <span class="setting-label">Member Since</span>
                            <span class="setting-value"><?php echo $member_since; ?></span>
                        </div>
                        <div class="setting-item">
                            <span class="setting-label">Country</span>
                            <span class="setting-value"><?php echo $country; ?></span>
                        </div>
                        <div class="setting-item">
                            <span class="setting-label">Resident Status</span>
                            <span class="setting-value"><?php echo $is_local ? '🇰🇪 Local' : '🌍 International'; ?></span>
                        </div>
                        <?php if($username): ?>
                        <div class="setting-item">
                            <span class="setting-label">Username</span>
                            <span class="setting-value">@<?php echo $username; ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Security Card -->
                    <div class="security-card">
                        <h3><i class="fas fa-shield-alt"></i> Security</h3>
                        <div class="security-item">
                            <div class="security-icon"><i class="fas fa-lock"></i></div>
                            <div class="security-info">
                                <div class="security-title">Password</div>
                                <div class="security-desc">Last changed recently</div>
                            </div>
                            <a href="change-password.php" class="security-btn">Change</a>
                        </div>
                        <div class="security-item">
                            <div class="security-icon"><i class="fas fa-mobile-alt"></i></div>
                            <div class="security-info">
                                <div class="security-title">Two-Factor Auth</div>
                                <div class="security-desc">Enhance account security</div>
                            </div>
                            <a href="2fa-setup.php" class="security-btn">Setup</a>
                        </div>
                        <div class="security-item">
                            <div class="security-icon"><i class="fas fa-history"></i></div>
                            <div class="security-info">
                                <div class="security-title">Login History</div>
                                <div class="security-desc">Recent account activity</div>
                            </div>
                            <a href="login-history.php" class="security-btn">View</a>
                        </div>
                    </div>

                    <!-- Preferences Card -->
                    <div class="settings-card">
                        <h3><i class="fas fa-heart"></i> Preferences</h3>
                        <div class="setting-item">
                            <span class="setting-label">Currency</span>
                            <span class="setting-value">KES</span>
                        </div>
                        <div class="setting-item">
                            <span class="setting-label">Language</span>
                            <span class="setting-value">English</span>
                        </div>
                        <div class="setting-item">
                            <span class="setting-label">Notifications</span>
                            <span class="setting-value">Email</span>
                        </div>
                        <div class="setting-item">
                            <span class="setting-label">Newsletter</span>
                            <span class="setting-value">Subscribed</span>
                        </div>
                    </div>
                </div>

                <div class="scroll-hint">
                    <i class="fas fa-arrow-left"></i>
                    <span>Swipe to see more</span>
                    <i class="fas fa-arrow-right"></i>
                </div>
            </div>

        </div>
    </div>

    <script>
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu    = document.getElementById('mobileMenu');

        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('active');
            const spans = mobileMenuBtn.querySelectorAll('span');
            if(mobileMenu.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity   = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity   = '1';
                spans[2].style.transform = 'none';
            }
        });

        document.querySelectorAll('.mobile-menu a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.remove('active');
                const spans = mobileMenuBtn.querySelectorAll('span');
                spans[0].style.transform = 'none';
                spans[1].style.opacity   = '1';
                spans[2].style.transform = 'none';
            });
        });
    </script>
</body>
</html>