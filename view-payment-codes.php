<?php
// view-payment-codes.php - JamboSafaris View Payment Codes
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

// Fetch all payment requests for this user with booking details
$stmt = $conn->prepare("
    SELECT 
        pr.*,
        b.booking_reference,
        b.id as booking_id,
        b.total_amount,
        b.deposit_amount,
        b.status as booking_status,
        p.title as package_title,
        p.duration
    FROM payment_requests pr
    JOIN bookings b ON pr.booking_id = b.id
    JOIN packages p ON b.package_id = p.id
    WHERE pr.user_id = ?
    ORDER BY pr.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$payment_requests = $stmt->get_result();

// Get counts by status
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;

$count_stmt = $conn->prepare("
    SELECT status, COUNT(*) as count 
    FROM payment_requests 
    WHERE user_id = ? 
    GROUP BY status
");
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$counts = $count_stmt->get_result();

while($count = $counts->fetch_assoc()) {
    if($count['status'] == 'pending') $pending_count = $count['count'];
    if($count['status'] == 'approved') $approved_count = $count['count'];
    if($count['status'] == 'rejected') $rejected_count = $count['count'];
}

// Get total paid amount
$total_paid = 0;
$paid_stmt = $conn->prepare("
    SELECT SUM(amount) as total 
    FROM payment_requests 
    WHERE user_id = ? AND status = 'approved'
");
$paid_stmt->bind_param("i", $user_id);
$paid_stmt->execute();
$paid_result = $paid_stmt->get_result()->fetch_assoc();
$total_paid = $paid_result['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Codes - JamboSafaris</title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
            margin-bottom: 30px;
        }

        .header .container {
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
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-links a {
            color: #2d5a5f;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #d98c2e;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }

        .btn-outline {
            border: 2px solid #d98c2e;
            color: #d98c2e;
            background: transparent;
        }

        .btn-outline:hover {
            background: #d98c2e;
            color: white;
        }

        .btn-primary {
            background: #d98c2e;
            color: white;
        }

        .btn-primary:hover {
            background: #b37326;
        }

        .btn-success {
            background: #38a169;
            color: white;
        }

        .btn-success:hover {
            background: #2f855a;
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .page-header h1 {
            font-size: 32px;
            color: #1e3c3f;
        }

        .page-header p {
            color: #718096;
            margin-top: 5px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background: #fef9f0;
            color: #d98c2e;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-info h3 {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 5px;
        }

        .stat-info p {
            color: #718096;
            font-size: 13px;
        }

        .stat-icon.pending { background: #fed7aa; color: #9a3412; }
        .stat-icon.approved { background: #dcfce7; color: #166534; }
        .stat-icon.rejected { background: #fee2e2; color: #991b1b; }
        .stat-icon.total { background: #dbeafe; color: #1e40af; }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 10px 20px;
            border-radius: 50px;
            background: white;
            color: #718096;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .filter-tab:hover {
            border-color: #d98c2e;
            color: #d98c2e;
        }

        .filter-tab.active {
            background: #d98c2e;
            color: white;
        }

        /* Payment Codes Grid */
        .codes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .code-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .code-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .card-header {
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h3 {
            font-size: 18px;
            color: #1e3c3f;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fed7aa;
            color: #9a3412;
        }

        .status-approved {
            background: #dcfce7;
            color: #166534;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .card-body {
            padding: 20px;
        }

        .code-display {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            font-family: monospace;
            font-size: 16px;
            border-left: 4px solid;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .code-display.mpesa {
            border-left-color: #0ea5e9;
        }

        .code-display.bank {
            border-left-color: #d98c2e;
        }

        .code-text {
            font-weight: 700;
            color: #1e3c3f;
            word-break: break-all;
        }

        .copy-btn {
            background: white;
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            color: #718096;
        }

        .copy-btn:hover {
            background: #d98c2e;
            color: white;
            border-color: #d98c2e;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #718096;
            font-size: 13px;
        }

        .detail-value {
            font-weight: 600;
            color: #1e3c3f;
            font-size: 14px;
        }

        .amount {
            color: #d98c2e;
            font-weight: 700;
            font-size: 18px;
        }

        .card-footer {
            padding: 15px 20px;
            background: #f8fafc;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .booking-link {
            color: #d98c2e;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .booking-link:hover {
            text-decoration: underline;
        }

        .payment-method-icon {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .method-mpesa {
            background: #dbeafe;
            color: #1e40af;
        }

        .method-bank {
            background: #fef9f0;
            color: #9a3412;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
        }

        .empty-state i {
            font-size: 60px;
            color: #cbd5e0;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #718096;
            margin-bottom: 20px;
        }

        /* Mobile Responsive */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .codes-grid {
                grid-template-columns: 1fr;
            }

            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .code-display {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .copy-btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .filter-tabs {
                flex-direction: column;
            }

            .filter-tab {
                text-align: center;
            }

            .card-footer {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <a href="index.php" class="logo">
                <div class="logo-image">
                    <img src="logo/Gemini_Generated_Image_hhz5s4hhz5s4hhz5.png" alt="JamboSafaris">
                </div>
                <span class="logo-text">Jambo<span>Safaris</span></span>
            </a>

            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="booking-details.php?id=<?php echo $booking_id ?? ''; ?>">Current Booking</a>
                <a href="packages.php">Packages</a>
                <a href="logout.php" class="btn btn-outline">Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1>Payment Codes</h1>
                <p>View all your payment transaction codes and their status</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $pending_count; ?></h3>
                    <p>Pending Verification</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon approved">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $approved_count; ?></h3>
                    <p>Approved Payments</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon rejected">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $rejected_count; ?></h3>
                    <p>Rejected Payments</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-info">
                    <h3>KES <?php echo number_format($total_paid); ?></h3>
                    <p>Total Paid</p>
                </div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <div class="filter-tab active" onclick="filterPayments('all')" id="filter-all">All Payments</div>
            <div class="filter-tab" onclick="filterPayments('pending')" id="filter-pending">Pending</div>
            <div class="filter-tab" onclick="filterPayments('approved')" id="filter-approved">Approved</div>
            <div class="filter-tab" onclick="filterPayments('rejected')" id="filter-rejected">Rejected</div>
        </div>

        <!-- Payment Codes Grid -->
        <?php if($payment_requests->num_rows > 0): ?>
            <div class="codes-grid" id="codesGrid">
                <?php while($payment = $payment_requests->fetch_assoc()): 
                    $payment_type = $payment['payment_type'] ?? 'deposit';
                ?>
                    <div class="code-card" data-status="<?php echo $payment['status']; ?>">
                        <div class="card-header">
                            <h3>Booking #<?php echo $payment['booking_id']; ?></h3>
                            <span class="status-badge status-<?php echo $payment['status']; ?>">
                                <?php echo ucfirst($payment['status']); ?>
                            </span>
                        </div>

                        <div class="card-body">
                            <!-- Payment Code Display -->
                            <?php if($payment['payment_method'] == 'mpesa' && !empty($payment['mpesa_code'])): ?>
                                <div class="code-display mpesa">
                                    <div>
                                        <div style="font-size: 11px; color: #718096; margin-bottom: 3px;">M-PESA Code</div>
                                        <span class="code-text"><?php echo htmlspecialchars($payment['mpesa_code']); ?></span>
                                    </div>
                                    <button class="copy-btn" onclick="copyCode('<?php echo $payment['mpesa_code']; ?>')">
                                        <i class="fas fa-copy"></i> Copy
                                    </button>
                                </div>
                            <?php endif; ?>

                            <?php if($payment['payment_method'] == 'bank' && !empty($payment['bank_reference'])): ?>
                                <div class="code-display bank">
                                    <div>
                                        <div style="font-size: 11px; color: #718096; margin-bottom: 3px;">Bank Reference</div>
                                        <span class="code-text"><?php echo htmlspecialchars($payment['bank_reference']); ?></span>
                                    </div>
                                    <button class="copy-btn" onclick="copyCode('<?php echo $payment['bank_reference']; ?>')">
                                        <i class="fas fa-copy"></i> Copy
                                    </button>
                                </div>
                            <?php endif; ?>

                            <!-- Payment Details -->
                            <div class="detail-row">
                                <span class="detail-label">Amount:</span>
                                <span class="amount">KES <?php echo number_format($payment['amount']); ?></span>
                            </div>

                            <div class="detail-row">
                                <span class="detail-label">Payment Type:</span>
                                <span class="detail-value">
                                    <span class="payment-method-icon method-<?php echo $payment['payment_method']; ?>">
                                        <i class="fas <?php echo $payment['payment_method'] == 'mpesa' ? 'fa-mobile-alt' : 'fa-university'; ?>"></i>
                                        <?php echo strtoupper($payment['payment_type']); ?>
                                    </span>
                                </span>
                            </div>

                            <div class="detail-row">
                                <span class="detail-label">Payment Method:</span>
                                <span class="detail-value">
                                    <span class="payment-method-icon method-<?php echo $payment['payment_method']; ?>">
                                        <i class="fas <?php echo $payment['payment_method'] == 'mpesa' ? 'fa-mobile-alt' : 'fa-university'; ?>"></i>
                                        <?php echo strtoupper($payment['payment_method']); ?>
                                    </span>
                                </span>
                            </div>

                            <div class="detail-row">
                                <span class="detail-label">Package:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($payment['package_title']); ?></span>
                            </div>

                            <div class="detail-row">
                                <span class="detail-label">Submitted:</span>
                                <span class="detail-value"><?php echo date('M j, Y H:i', strtotime($payment['created_at'])); ?></span>
                            </div>

                            <?php if($payment['status'] == 'approved' && $payment['reviewed_at']): ?>
                            <div class="detail-row">
                                <span class="detail-label">Approved:</span>
                                <span class="detail-value" style="color: #38a169;">
                                    <?php echo date('M j, Y H:i', strtotime($payment['reviewed_at'])); ?>
                                </span>
                            </div>
                            <?php endif; ?>

                            <?php if($payment['status'] == 'rejected' && !empty($payment['admin_notes'])): ?>
                            <div class="detail-row">
                                <span class="detail-label">Rejection Reason:</span>
                                <span class="detail-value" style="color: #e53e3e;">
                                    <?php echo htmlspecialchars($payment['admin_notes']); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-footer">
                            <span class="booking-link">
                                <i class="fas fa-calendar"></i>
                                <?php echo $payment['booking_reference']; ?>
                            </span>
                            <a href="booking-details.php?id=<?php echo $payment['booking_id']; ?>" class="booking-link">
                                View Booking <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <i class="fas fa-receipt"></i>
                <h3>No Payment Codes Found</h3>
                <p>You haven't made any payments yet. When you submit a payment, the transaction codes will appear here.</p>
                <a href="packages.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> Browse Packages
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Copy code to clipboard
        function copyCode(code) {
            navigator.clipboard.writeText(code).then(function() {
                // Show temporary success message
                const toast = document.createElement('div');
                toast.style.position = 'fixed';
                toast.style.bottom = '20px';
                toast.style.left = '50%';
                toast.style.transform = 'translateX(-50%)';
                toast.style.backgroundColor = '#38a169';
                toast.style.color = 'white';
                toast.style.padding = '12px 24px';
                toast.style.borderRadius = '50px';
                toast.style.fontSize = '14px';
                toast.style.fontWeight = '600';
                toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                toast.style.zIndex = '9999';
                toast.style.transition = 'opacity 0.3s';
                toast.textContent = '✓ Code copied to clipboard!';
                
                document.body.appendChild(toast);
                
                setTimeout(function() {
                    toast.style.opacity = '0';
                    setTimeout(function() {
                        document.body.removeChild(toast);
                    }, 300);
                }, 2000);
            }).catch(function(err) {
                alert('Failed to copy code. Please select and copy manually.');
            });
        }

        // Filter payments by status
        function filterPayments(status) {
            const cards = document.querySelectorAll('.code-card');
            const tabs = document.querySelectorAll('.filter-tab');
            
            // Update active tab
            tabs.forEach(tab => tab.classList.remove('active'));
            document.getElementById('filter-' + status).classList.add('active');
            
            // Filter cards
            cards.forEach(card => {
                if(status === 'all' || card.dataset.status === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Show message if no cards visible
            const visibleCards = document.querySelectorAll('.code-card[style="display: block"]').length;
            const grid = document.getElementById('codesGrid');
            const existingMessage = document.getElementById('no-results-message');
            
            if(existingMessage) {
                existingMessage.remove();
            }
            
            if(visibleCards === 0 && status !== 'all') {
                const message = document.createElement('div');
                message.id = 'no-results-message';
                message.className = 'empty-state';
                message.style.gridColumn = '1 / -1';
                message.innerHTML = `
                    <i class="fas fa-search"></i>
                    <h3>No ${status} payments found</h3>
                    <p>You don't have any ${status} payment requests at the moment.</p>
                `;
                grid.appendChild(message);
            }
        }

        // Search functionality
        document.addEventListener('keyup', function(e) {
            if(e.target.id === 'search-input') {
                const searchTerm = e.target.value.toLowerCase();
                const cards = document.querySelectorAll('.code-card');
                
                cards.forEach(card => {
                    const text = card.textContent.toLowerCase();
                    if(text.includes(searchTerm)) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            }
        });
    </script>
</body>
</html>