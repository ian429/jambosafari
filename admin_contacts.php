<?php
// admin_contacts.php - JamboSafaris Admin Contact Messages
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connection.php';
session_start();

// Check if user is admin
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Verify admin role
$admin_check = $conn->prepare("SELECT role FROM users WHERE id = ?");
$admin_check->bind_param("i", $_SESSION['user_id']);
$admin_check->execute();
$admin_result = $admin_check->get_result();
$user_data = $admin_result->fetch_assoc();

if($user_data['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Get admin name
$admin_name = $user_data['full_name'] ?? 'Admin';

// Handle status update
if(isset($_POST['update_status'])) {
    $message_id = $_POST['message_id'];
    $new_status = $_POST['status'];
    
    $update = $conn->prepare("UPDATE contact_messages SET status = ? WHERE id = ?");
    $update->bind_param("si", $new_status, $message_id);
    $update->execute();
    
    header("Location: admin_contacts.php?updated=1");
    exit();
}

// Handle delete message
if(isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $delete = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $delete->bind_param("i", $delete_id);
    $delete->execute();
    
    header("Location: admin_contacts.php?deleted=1");
    exit();
}

// Handle bulk actions
if(isset($_POST['bulk_action'])) {
    if(!empty($_POST['selected_ids'])) {
        $selected_ids = $_POST['selected_ids'];
        $ids_string = implode(',', array_map('intval', $selected_ids));
        
        if($_POST['bulk_action'] == 'mark_read') {
            $conn->query("UPDATE contact_messages SET status = 'read' WHERE id IN ($ids_string)");
        } elseif($_POST['bulk_action'] == 'mark_unread') {
            $conn->query("UPDATE contact_messages SET status = 'unread' WHERE id IN ($ids_string)");
        } elseif($_POST['bulk_action'] == 'mark_replied') {
            $conn->query("UPDATE contact_messages SET status = 'replied' WHERE id IN ($ids_string)");
        } elseif($_POST['bulk_action'] == 'delete') {
            $conn->query("DELETE FROM contact_messages WHERE id IN ($ids_string)");
        }
        
        header("Location: admin_contacts.php?bulk=1");
        exit();
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter by status
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$where_clause = "";
if($status_filter != 'all') {
    $where_clause = "WHERE status = '" . $conn->real_escape_string($status_filter) . "'";
}

// Get total records for pagination
$total_result = $conn->query("SELECT COUNT(*) as count FROM contact_messages $where_clause");
$total_row = $total_result->fetch_assoc();
$total_messages = $total_row['count'];
$total_pages = ceil($total_messages / $limit);

// Fetch messages from contact_messages table
$query = "SELECT cm.*, u.full_name as user_full_name, u.email as user_email 
          FROM contact_messages cm 
          LEFT JOIN users u ON cm.user_id = u.id 
          $where_clause 
          ORDER BY cm.submitted_at DESC 
          LIMIT $offset, $limit";
$messages = $conn->query($query);

// Get counts for dashboard
$count_unread = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'")->fetch_assoc()['count'];
$count_read = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'read'")->fetch_assoc()['count'];
$count_replied = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'replied'")->fetch_assoc()['count'];
$count_total = $conn->query("SELECT COUNT(*) as count FROM contact_messages")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Contact Messages - Admin - JamboSafaris</title>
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

        .page-title {
            font-size: 24px;
            color: #1e3c3f;
            margin-bottom: 20px;
            font-family: 'Playfair Display', serif;
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
            width: 100%;
        }

        .alert i {
            font-size: 18px;
        }

        /* Stats Cards - 2 per row on ALL devices */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
            width: 100%;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        .stat-card h3 {
            font-size: 13px;
            color: #718096;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .stat-card .number {
            font-size: 24px;
            font-weight: 700;
            color: #1e3c3f;
        }

        .stat-card .sub-text {
            font-size: 12px;
            color: #d98c2e;
            margin-top: 5px;
        }

        /* Filters */
        .filters {
            background: white;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        .filter-tabs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .filter-tab {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s;
            background: #f8fafc;
            color: #4a5568;
            text-align: center;
        }

        .filter-tab:hover,
        .filter-tab.active {
            background: #d98c2e;
            color: white;
        }

        .filter-tab i {
            font-size: 12px;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            padding: 8px 12px;
            border-radius: 8px;
            width: 100%;
        }

        .search-box i {
            color: #a0aec0;
            font-size: 14px;
        }

        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            font-size: 13px;
            width: 100%;
        }

        /* Bulk Actions */
        .bulk-actions {
            background: white;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .bulk-select {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 120px;
        }

        .bulk-select input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .bulk-select span {
            font-size: 13px;
            color: #718096;
        }

        .bulk-actions select {
            flex: 1;
            min-width: 150px;
            padding: 8px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
            background: white;
        }

        .bulk-actions button {
            padding: 8px 20px;
            background: #d98c2e;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .bulk-actions button:hover {
            background: #b37326;
        }

        /* Messages Cards - 2 per row on mobile */
        .messages-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
            width: 100%;
        }

        .message-card {
            background: white;
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid transparent;
            width: 100%;
        }

        .message-card.unread {
            border-left-color: #991b1b;
            background: #fff5f5;
        }

        .message-card.read {
            border-left-color: #1e40af;
        }

        .message-card.replied {
            border-left-color: #166534;
        }

        .message-card-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }

        .message-checkbox {
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        .message-status {
            font-size: 10px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .status-unread {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-read {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-replied {
            background: #dcfce7;
            color: #166534;
        }

        .message-card-body {
            margin-bottom: 12px;
        }

        .message-sender {
            font-weight: 700;
            color: #1e3c3f;
            font-size: 14px;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }

        .registered-badge {
            background: #d98c2e;
            color: white;
            font-size: 9px;
            padding: 2px 5px;
            border-radius: 10px;
            display: inline-block;
        }

        .message-email {
            font-size: 11px;
            color: #718096;
            margin-bottom: 4px;
            word-break: break-all;
        }

        .message-phone {
            font-size: 11px;
            color: #718096;
            margin-bottom: 8px;
        }

        .message-subject {
            font-weight: 600;
            color: #1e3c3f;
            font-size: 13px;
            margin-bottom: 4px;
        }

        .message-preview {
            font-size: 11px;
            color: #4a5568;
            line-height: 1.4;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .message-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
        }

        .message-date {
            font-size: 10px;
            color: #718096;
        }

        .message-time {
            font-size: 9px;
            color: #a0aec0;
        }

        .card-actions {
            display: flex;
            gap: 6px;
        }

        .btn-icon {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 12px;
        }

        .btn-view {
            background: #e8f0fe;
            color: #1e3c3f;
        }

        .btn-view:hover {
            background: #d98c2e;
            color: white;
        }

        .btn-delete {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-delete:hover {
            background: #fecaca;
        }

        .status-form {
            margin-top: 10px;
        }

        .status-select {
            width: 100%;
            padding: 6px;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            font-size: 11px;
            outline: none;
            background: white;
        }

        /* Table View - Hidden on mobile, visible on desktop */
        .table-container {
            display: none;
            background: white;
            border-radius: 12px;
            padding: 20px;
            overflow-x: auto;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .page-link {
            min-width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: white;
            color: #1e3c3f;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 13px;
            padding: 0 8px;
        }

        .page-link:hover,
        .page-link.active {
            background: #d98c2e;
            color: white;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 15px;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            padding: 20px;
            max-width: 500px;
            width: 100%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .modal-header h2 {
            font-size: 18px;
            color: #1e3c3f;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
            color: #718096;
        }

        .message-detail {
            margin-bottom: 20px;
        }

        .message-detail-item {
            margin-bottom: 12px;
        }

        .message-detail-label {
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 4px;
            font-size: 12px;
        }

        .message-detail-value {
            color: #2d2d2d;
            background: #f8fafc;
            padding: 10px;
            border-radius: 8px;
            word-break: break-word;
            font-size: 13px;
        }

        .reply-section {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }

        .reply-section h3 {
            font-size: 16px;
            color: #1e3c3f;
            margin-bottom: 10px;
        }

        .reply-section textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: inherit;
            resize: vertical;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .reply-btn {
            width: 100%;
            background: #d98c2e;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
        }

        .reply-btn:hover {
            background: #b37326;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 12px;
            color: #718096;
            width: 100%;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
            color: #d98c2e;
        }

        .empty-state p {
            font-size: 14px;
        }

        /* Desktop Styles */
        @media (min-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }
            
            .admin-name {
                display: inline;
            }
            
            .stats-grid {
                gap: 20px;
            }
            
            .stat-card {
                padding: 25px;
            }
            
            .stat-card h3 {
                font-size: 14px;
            }
            
            .stat-card .number {
                font-size: 28px;
            }
            
            .filter-tabs {
                grid-template-columns: repeat(4, 1fr);
            }
            
            /* Hide cards on desktop, show table */
            .messages-grid {
                display: none;
            }
            
            .table-container {
                display: block;
            }
            
            table {
                width: 100%;
                border-collapse: collapse;
                min-width: 900px;
            }
            
            th {
                text-align: left;
                padding: 15px 12px;
                background: #f8fafc;
                color: #1e3c3f;
                font-weight: 600;
                font-size: 13px;
                border-bottom: 2px solid #e2e8f0;
            }
            
            td {
                padding: 15px 12px;
                border-bottom: 1px solid #e2e8f0;
                font-size: 13px;
            }
            
            .status-badge {
                display: inline-block;
                padding: 4px 10px;
                border-radius: 30px;
                font-size: 11px;
                font-weight: 600;
                white-space: nowrap;
            }
            
            .message-subject {
                font-weight: 600;
                color: #1e3c3f;
                max-width: 200px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            
            .message-preview {
                max-width: 250px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                color: #718096;
            }
            
            .action-buttons {
                display: flex;
                gap: 8px;
            }
            
            .logo-image {
                height: 45px;
            }
            
            .logo-text {
                font-size: 24px;
            }
            
            .logout-btn {
                padding: 8px 16px;
                font-size: 14px;
            }
        }

        /* Mobile */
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
                gap: 10px;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .stat-card .number {
                font-size: 20px;
            }
            
            .filter-tabs {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
            
            .filter-tab {
                padding: 8px;
                font-size: 11px;
            }
            
            .bulk-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .bulk-select {
                justify-content: flex-start;
            }
            
            .bulk-actions select {
                width: 100%;
            }
            
            .bulk-actions button {
                width: 100%;
            }
            
            .messages-grid {
                gap: 10px;
            }
            
            .message-card {
                padding: 12px;
            }
            
            .message-sender {
                font-size: 13px;
            }
        }

        /* Small phones */
        @media (max-width: 480px) {
            .stats-grid {
                gap: 8px;
            }
            
            .stat-card {
                padding: 12px;
            }
            
            .stat-card h3 {
                font-size: 11px;
            }
            
            .stat-card .number {
                font-size: 18px;
            }
            
            .stat-card .sub-text {
                font-size: 10px;
            }
            
            .messages-grid {
                gap: 8px;
            }
            
            .message-card {
                padding: 10px;
            }
            
            .message-sender {
                font-size: 12px;
            }
            
            .message-subject {
                font-size: 12px;
            }
            
            .message-preview {
                font-size: 10px;
            }
            
            .filter-tab {
                padding: 6px;
                font-size: 10px;
            }
            
            .filter-tab i {
                display: none;
            }
            
            .modal-content {
                padding: 15px;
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
                    <?php if($count_unread > 0): ?>
                        <span class="notification-badge"><?php echo $count_unread; ?></span>
                    <?php endif; ?>
                </div>
                <span class="admin-name"><?php echo $admin_name; ?></span>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="sidebar-menu">
                <li>
                    <a href="admin_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="admin_packages.php">
                        <i class="fas fa-box"></i> Packages
                    </a>
                </li>
                <li>
                    <a href="admin_destinations.php">
                        <i class="fas fa-map-marker-alt"></i> Destinations
                    </a>
                </li>
                <li>
                    <a href="admin_bookings.php">
                        <i class="fas fa-calendar-check"></i> Bookings
                    </a>
                </li>
                <li>
                    <a href="admin_users.php">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <li>
                    <a href="admin_notifications.php">
                        <i class="fas fa-bell"></i> Notifications
                    </a>
                </li>
                <li>
                    <a href="admin_contacts.php" class="active">
                        <i class="fas fa-envelope"></i> Contact Messages
                        <?php if($count_unread > 0): ?>
                            <span class="badge"><?php echo $count_unread; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="admin_settings.php">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </li>
                <li>
                    <a href="index.php" target="_blank">
                        <i class="fas fa-external-link"></i> View Site
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <h1 class="page-title">Contact Messages</h1>
            
            <?php if(isset($_GET['updated'])): ?>
                <div class="alert">
                    <i class="fas fa-check-circle"></i> Message status updated successfully!
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['deleted'])): ?>
                <div class="alert">
                    <i class="fas fa-check-circle"></i> Message deleted successfully!
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['bulk'])): ?>
                <div class="alert">
                    <i class="fas fa-check-circle"></i> Bulk action completed successfully!
                </div>
            <?php endif; ?>
            
            <!-- Stats Cards - 2 per row -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Unread</h3>
                    <div class="number"><?php echo $count_unread; ?></div>
                    <div class="sub-text">Need attention</div>
                </div>
                <div class="stat-card">
                    <h3>Read</h3>
                    <div class="number"><?php echo $count_read; ?></div>
                    <div class="sub-text">Viewed</div>
                </div>
                <div class="stat-card">
                    <h3>Replied</h3>
                    <div class="number"><?php echo $count_replied; ?></div>
                    <div class="sub-text">Responded</div>
                </div>
                <div class="stat-card">
                    <h3>Total</h3>
                    <div class="number"><?php echo $count_total; ?></div>
                    <div class="sub-text">All messages</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters">
                <div class="filter-tabs">
                    <a href="admin_contacts.php" class="filter-tab <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                        <i class="fas fa-inbox"></i> All (<?php echo $count_total; ?>)
                    </a>
                    <a href="admin_contacts.php?status=unread" class="filter-tab <?php echo $status_filter == 'unread' ? 'active' : ''; ?>">
                        <i class="fas fa-envelope"></i> Unread (<?php echo $count_unread; ?>)
                    </a>
                    <a href="admin_contacts.php?status=read" class="filter-tab <?php echo $status_filter == 'read' ? 'active' : ''; ?>">
                        <i class="fas fa-envelope-open"></i> Read (<?php echo $count_read; ?>)
                    </a>
                    <a href="admin_contacts.php?status=replied" class="filter-tab <?php echo $status_filter == 'replied' ? 'active' : ''; ?>">
                        <i class="fas fa-reply"></i> Replied (<?php echo $count_replied; ?>)
                    </a>
                </div>
                
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search messages..." id="searchInput">
                </div>
            </div>
            
            <!-- Bulk Actions -->
            <form method="POST" id="bulkForm">
                <div class="bulk-actions">
                    <div class="bulk-select">
                        <input type="checkbox" id="selectAll">
                        <span id="selectedCount">0 selected</span>
                    </div>
                    
                    <select name="bulk_action" required>
                        <option value="">Bulk Actions</option>
                        <option value="mark_read">Mark as Read</option>
                        <option value="mark_unread">Mark as Unread</option>
                        <option value="mark_replied">Mark as Replied</option>
                        <option value="delete">Delete</option>
                    </select>
                    
                    <button type="submit" onclick="return confirm('Apply bulk action?')">Apply</button>
                </div>
                
                <!-- Mobile: Cards View - 2 per row -->
                <div class="messages-grid" id="messagesGrid">
                    <?php if($messages && $messages->num_rows > 0): ?>
                        <?php while($msg = $messages->fetch_assoc()): ?>
                        <div class="message-card <?php echo $msg['status']; ?>" data-search="<?php echo strtolower($msg['full_name'] . ' ' . $msg['email_address'] . ' ' . $msg['subject_line'] . ' ' . $msg['message_content']); ?>">
                            <div class="message-card-header">
                                <input type="checkbox" name="selected_ids[]" value="<?php echo $msg['id']; ?>" class="message-checkbox">
                                <span class="message-status status-<?php echo $msg['status']; ?>">
                                    <?php echo ucfirst($msg['status']); ?>
                                </span>
                            </div>
                            
                            <div class="message-card-body">
                                <div class="message-sender">
                                    <?php echo htmlspecialchars($msg['full_name']); ?>
                                    <?php if($msg['user_id']): ?>
                                        <span class="registered-badge"><i class="fas fa-user"></i></span>
                                    <?php endif; ?>
                                </div>
                                <div class="message-email">
                                    <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($msg['email_address']); ?>
                                </div>
                                <?php if(!empty($msg['phone_number'])): ?>
                                <div class="message-phone">
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($msg['phone_number']); ?>
                                </div>
                                <?php endif; ?>
                                <div class="message-subject">
                                    <?php echo htmlspecialchars($msg['subject_line']); ?>
                                </div>
                                <div class="message-preview">
                                    <?php echo htmlspecialchars(substr($msg['message_content'], 0, 60)) . '...'; ?>
                                </div>
                            </div>
                            
                            <div class="message-card-footer">
                                <div>
                                    <div class="message-date"><?php echo date('M d, Y', strtotime($msg['submitted_at'])); ?></div>
                                    <div class="message-time"><?php echo date('h:i A', strtotime($msg['submitted_at'])); ?></div>
                                </div>
                                <div class="card-actions">
                                    <a href="#" onclick='viewMessage(<?php echo json_encode($msg); ?>)' class="btn-icon btn-view">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="admin_contacts.php?delete=<?php echo $msg['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Delete this message?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                            
                            <form method="POST" class="status-form">
                                <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                <select name="status" class="status-select" onchange="this.form.submit()">
                                    <option value="unread" <?php echo $msg['status'] == 'unread' ? 'selected' : ''; ?>>Unread</option>
                                    <option value="read" <?php echo $msg['status'] == 'read' ? 'selected' : ''; ?>>Read</option>
                                    <option value="replied" <?php echo $msg['status'] == 'replied' ? 'selected' : ''; ?>>Replied</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state" style="grid-column: 1/-1;">
                            <i class="fas fa-inbox"></i>
                            <p>No messages found</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Desktop: Table View -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 40px;"></th>
                                <th>Name</th>
                                <th>Contact</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Reset pointer for table view
                            if($messages && $messages->num_rows > 0) {
                                $messages->data_seek(0);
                                while($msg = $messages->fetch_assoc()): 
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_ids[]" value="<?php echo $msg['id']; ?>" class="message-checkbox">
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($msg['full_name']); ?></strong>
                                    <?php if($msg['user_id']): ?>
                                        <span style="color: #d98c2e; font-size: 10px; display: block;">
                                            <i class="fas fa-user"></i> Registered
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><a href="mailto:<?php echo htmlspecialchars($msg['email_address']); ?>"><?php echo htmlspecialchars($msg['email_address']); ?></a></div>
                                    <?php if(!empty($msg['phone_number'])): ?>
                                        <div style="font-size: 11px; color: #718096;">
                                            <?php echo htmlspecialchars($msg['phone_number']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="message-subject"><?php echo htmlspecialchars($msg['subject_line']); ?></div>
                                </td>
                                <td>
                                    <div class="message-preview"><?php echo htmlspecialchars(substr($msg['message_content'], 0, 50)) . '...'; ?></div>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $msg['status']; ?>">
                                        <?php echo ucfirst($msg['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($msg['submitted_at'])); ?>
                                    <div style="font-size: 10px; color: #718096;">
                                        <?php echo date('h:i A', strtotime($msg['submitted_at'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="#" onclick='viewMessage(<?php echo json_encode($msg); ?>)' class="btn-icon btn-view">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="admin_contacts.php?delete=<?php echo $msg['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Delete this message?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                endwhile;
                            } else { 
                            ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 50px; color: #718096;">
                                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
                                    <p>No messages found</p>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>" class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- View Message Modal -->
    <div class="modal" id="messageModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Message Details</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <div class="message-detail" id="messageDetail">
                <!-- Populated by JavaScript -->
            </div>
            
            <div class="reply-section">
                <h3>Quick Reply</h3>
                <textarea id="replyMessage" placeholder="Type your reply..." rows="4"></textarea>
                <button class="reply-btn" onclick="sendReply()">
                    <i class="fas fa-paper-plane"></i> Send Reply
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle sidebar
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
    
        // Select all checkbox
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.message-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateSelectedCount();
        });
        
        // Update selected count
        document.querySelectorAll('.message-checkbox').forEach(cb => {
            cb.addEventListener('change', updateSelectedCount);
        });
        
        function updateSelectedCount() {
            const selected = document.querySelectorAll('.message-checkbox:checked').length;
            const countElement = document.getElementById('selectedCount');
            if(countElement) {
                countElement.textContent = selected + ' selected';
            }
        }
        
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.message-card');
            const rows = document.querySelectorAll('tbody tr');
            
            // Search in cards (mobile)
            cards.forEach(card => {
                const searchData = card.getAttribute('data-search') || '';
                if(searchTerm === '' || searchData.includes(searchTerm)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Search in table rows (desktop)
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if(searchTerm === '' || text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // View message modal
        function viewMessage(message) {
            const modal = document.getElementById('messageModal');
            const detail = document.getElementById('messageDetail');
            
            detail.innerHTML = `
                <div class="message-detail-item">
                    <div class="message-detail-label">From:</div>
                    <div class="message-detail-value">
                        <strong>${escapeHtml(message.full_name)}</strong><br>
                        <a href="mailto:${escapeHtml(message.email_address)}">${escapeHtml(message.email_address)}</a>
                        ${message.phone_number ? '<br><i class="fas fa-phone"></i> ' + escapeHtml(message.phone_number) : ''}
                    </div>
                </div>
                
                <div class="message-detail-item">
                    <div class="message-detail-label">Subject:</div>
                    <div class="message-detail-value">${escapeHtml(message.subject_line)}</div>
                </div>
                
                <div class="message-detail-item">
                    <div class="message-detail-label">Message:</div>
                    <div class="message-detail-value" style="white-space: pre-line;">${escapeHtml(message.message_content)}</div>
                </div>
                
                <div class="message-detail-item">
                    <div class="message-detail-label">Received:</div>
                    <div class="message-detail-value">${new Date(message.submitted_at).toLocaleString()}</div>
                </div>
                
                ${message.ip_address ? `
                <div class="message-detail-item">
                    <div class="message-detail-label">IP Address:</div>
                    <div class="message-detail-value">${escapeHtml(message.ip_address)}</div>
                </div>
                ` : ''}
            `;
            
            modal.classList.add('active');
        }
        
        // Helper function to escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function closeModal() {
            document.getElementById('messageModal').classList.remove('active');
        }
        
        function sendReply() {
            const reply = document.getElementById('replyMessage').value;
            if(reply.trim()) {
                alert('This would open your email client to reply to the message.\n\nIn a production environment, this would:\n1. Send an email to the customer\n2. Update the message status to "replied"\n3. Log the reply in the database');
                closeModal();
            } else {
                alert('Please type a reply message');
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('messageModal');
            if(event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>