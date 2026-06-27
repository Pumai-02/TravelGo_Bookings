<?php
require '../auth.php';
require_role('admin');
require '../db.php';

/* --- HTML Escape Helper --- */
function e($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/* --- Fetch Payments --- */
$sql = "
SELECT p.*, u.name AS user_name, u.email AS user_email, b.destination_id, d.title AS destination_title
FROM payments p
LEFT JOIN users u ON p.user_id = u.id
LEFT JOIN bookings b ON p.booking_id = b.id
LEFT JOIN destinations d ON b.destination_id = d.id
ORDER BY p.created_at DESC
";
$res = $conn->query($sql);

// Calculate statistics
$stats = [
    'total' => 0,
    'completed' => 0,
    'pending' => 0,
    'failed' => 0,
    'refunded' => 0,
    'total_amount' => 0
];

if ($res->num_rows > 0) {
    $res->data_seek(0);
    while ($row = $res->fetch_assoc()) {
        $stats['total']++;
        $stats['total_amount'] += $row['amount'];
        $status = strtolower($row['status']);
        if (isset($stats[$status])) {
            $stats[$status]++;
        }
    }
    $res->data_seek(0); // Reset pointer
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --dark-bg: #121826;
            --card-bg: #1e293b;
            --sidebar-bg: #0f172a;
            --text-light: #f1f5f9;
            --text-muted: #94a3b8;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --pending-color: #8b5cf6;
            --refunded-color: #6366f1;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-light);
            min-height: 100vh;
        }
        
        /* Success/Error Messages */
        .alert-container {
            position: fixed;
            top: 100px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        }
        
        .alert {
            border-radius: 8px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            animation: slideInRight 0.3s ease-out;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        /* Sidebar Styles */
        .sidebar {
            background-color: var(--sidebar-bg);
            min-height: 100vh;
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        
        .sidebar-header {
            padding: 1.5rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .sidebar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .sidebar-brand i {
            color: var(--accent-color);
        }
        
        .sidebar-nav {
            padding: 1.5rem 0;
        }
        
        .nav-item {
            margin-bottom: 0.25rem;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1.5rem;
            color: var(--text-muted);
            text-decoration: none;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--text-light);
            border-left-color: var(--primary-color);
        }
        
        .nav-link i {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 0;
            min-height: 100vh;
            background-color: var(--dark-bg);
        }
        
        .top-navbar {
            background-color: var(--card-bg);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 99;
        }
        
        .page-title h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 0.25rem;
        }
        
        .page-title p {
            color: var(--text-muted);
            margin-bottom: 0;
            font-size: 0.9rem;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .profile-img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
        }
        
        .user-info h6 {
            font-weight: 600;
            margin-bottom: 0;
        }
        
        .user-info small {
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        
        /* Main Container */
        .container-fluid {
            padding: 2rem;
        }
        
        /* Header Actions */
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .page-header h2 {
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .page-header p {
            color: var(--text-muted);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        
        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
        }
        
        .stat-info h3 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .stat-info p {
            color: var(--text-muted);
            margin-bottom: 0;
            font-size: 0.9rem;
        }
        
        /* Payments Table */
        .payments-table-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
        }
        
        .table-header {
            padding: 1.5rem 1.5rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .filters {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            background: none;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-muted);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        
        .filter-btn:hover, .filter-btn.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .search-box {
            position: relative;
            max-width: 300px;
        }
        
        .search-box input {
            background-color: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-light);
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border-radius: 8px;
            width: 100%;
        }
        
        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            color: var(--text-light);
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table thead th {
            background-color: rgba(30, 41, 59, 0.9);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            font-weight: 600;
            padding: 1.25rem 1.5rem;
            color: var(--text-light);
            white-space: nowrap;
        }
        
        .table tbody td {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
        }
        
        .table tbody tr {
            transition: background-color 0.2s ease;
        }
        
        .table tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        /* Payment ID */
        .payment-id {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .payment-id small {
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        
        /* User Info in Table */
        .user-info-cell {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
        }
        
        .user-details h6 {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .user-details small {
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        
        /* Booking Info */
        .booking-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .booking-id {
            font-weight: 600;
        }
        
        .destination-name {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        /* Amount Display */
        .amount-display {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .amount {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--accent-color);
        }
        
        /* Status Badges */
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        
        .status-completed {
            background-color: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }
        
        .status-pending {
            background-color: rgba(139, 92, 246, 0.15);
            color: #8b5cf6;
        }
        
        .status-failed {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
        }
        
        .status-refunded {
            background-color: rgba(99, 102, 241, 0.15);
            color: #6366f1;
        }
        
        /* Payment Method */
        .payment-method {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            background-color: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            font-size: 0.85rem;
        }
        
        /* Action Buttons */
        .action-buttons-cell {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
            text-decoration: none;
            cursor: pointer;
            border: none;
            background: none;
        }
        
        .btn-view {
            background-color: rgba(67, 97, 238, 0.15);
            color: #4361ee;
            border: 1px solid rgba(67, 97, 238, 0.2);
        }
        
        .btn-view:hover {
            background-color: rgba(67, 97, 238, 0.25);
            color: #4361ee;
        }
        
        .btn-refund {
            background-color: rgba(99, 102, 241, 0.15);
            color: #6366f1;
            border: 1px solid rgba(99, 102, 241, 0.2);
        }
        
        .btn-refund:hover {
            background-color: rgba(99, 102, 241, 0.25);
            color: #6366f1;
        }
        
        .btn-delete {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .btn-delete:hover {
            background-color: rgba(239, 68, 68, 0.25);
            color: #ef4444;
        }
        
        /* Delete Confirmation Modal */
        .delete-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .delete-modal-content {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            animation: modalSlideIn 0.3s ease;
        }
        
        @keyframes modalSlideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-header {
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .modal-header i {
            font-size: 3rem;
            color: var(--danger-color);
            margin-bottom: 1rem;
        }
        
        .modal-body {
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .modal-footer {
            display: flex;
            justify-content: center;
            gap: 1rem;
        }
        
        /* Loading Spinner */
        .loading-spinner {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 99999;
            justify-content: center;
            align-items: center;
        }
        
        .spinner {
            width: 60px;
            height: 60px;
            border: 5px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: var(--primary-color);
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-muted);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .top-navbar {
                padding: 1rem;
            }
            
            .container-fluid {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .header-actions {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .action-buttons {
                width: 100%;
                justify-content: flex-start;
            }
            
            .table-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filters {
                width: 100%;
                overflow-x: auto;
                padding-bottom: 0.5rem;
            }
            
            .search-box {
                max-width: 100%;
            }
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }
        
        /* Sidebar Toggle Button */
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            color: var(--text-light);
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        @media (max-width: 992px) {
            .sidebar-toggle {
                display: block;
            }
        }
        
        /* Payment Date */
        .payment-date {
            color: var(--text-muted);
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="delete-modal" id="deleteModal">
        <div class="delete-modal-content">
            <div class="modal-header">
                <i class="bi bi-exclamation-triangle"></i>
                <h4>Confirm Delete</h4>
            </div>
            <div class="modal-body">
                <p id="deleteMessage">Are you sure you want to delete this payment?</p>
                <div class="alert alert-warning mt-3">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <strong>Warning:</strong> This action cannot be undone!
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete Payment</button>
            </div>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <div class="alert-container">
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2"></i>
                <div>
                    <strong>Success!</strong>
                    <p class="mb-0"><?= htmlspecialchars($_SESSION['success']) ?></p>
                </div>
                <button type="button" class="btn-close btn-close-white ms-3" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        </div>
        <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div>
                    <strong>Error!</strong>
                    <p class="mb-0"><?= htmlspecialchars($_SESSION['error']) ?></p>
                </div>
                <button type="button" class="btn-close btn-close-white ms-3" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        </div>
        <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <i class="bi bi-airplane-fill"></i>
                <span>TravelAdmin</span>
            </div>
        </div>
        
        <div class="sidebar-nav">
            <div class="nav-item">
                <a href="/WU/travelgo/index.php" class="nav-link ">
                    <i class="bi bi-house"></i>
                    <span>Home</span>
                </a>
            </div>

            <div class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="manage_users.php" class="nav-link">
                    <i class="bi bi-people"></i>
                    <span>Manage Users</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="packages_list.php" class="nav-link">
                    <i class="bi bi-briefcase"></i>
                    <span>Manage Packages</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="manage_destinations.php" class="nav-link">
                    <i class="bi bi-geo-alt"></i>
                    <span>Manage Destinations</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="manage_bookings.php" class="nav-link">
                    <i class="bi bi-calendar-check"></i>
                    <span>Manage Bookings</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="manage_payments.php" class="nav-link active">
                    <i class="bi bi-credit-card"></i>
                    <span>Manage Payments</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="reports.php" class="nav-link">
                    <i class="bi bi-graph-up"></i>
                    <span>Reports & Analytics</span>
                </a>
            </div>
            
            <div class="nav-item mt-1">
                <a href="user_profile.php" class="nav-link">
                    <i class="bi bi-person-circle"></i>
                    <span>My Profile</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="../logout.php" class="nav-link text-danger">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <div class="sidebar-footer p-3 text-center" style="border-top: 1px solid rgba(255,255,255,0.1); position: absolute; bottom: 0; width: 100%;">
            <small class="text-muted">Travel Management System v2.0</small>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar -->
        <nav class="top-navbar">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            
            <div class="page-title">
                <h1>Manage Payments</h1>
                <p>View, verify, and manage payment transactions</p>
            </div>
            
            <div class="user-profile">
                <?php
                    $pic = $_SESSION['profile_pic'] ?? "";
                    $uploadPath = "../uploads/profile_pics/" . $pic;
                    $defaultImage = "../assets/default_user.png";
                    $profileImage = (!empty($pic) && file_exists($uploadPath))
                                    ? $uploadPath
                                    : $defaultImage;
                ?>
                
                <img src="<?= htmlspecialchars($profileImage) ?>" 
                     alt="Profile Picture" 
                     class="profile-img">
                
                <div class="user-info">
                    <h6><?= htmlspecialchars($_SESSION['name'] ?? 'Admin User') ?></h6>
                    <small><?= htmlspecialchars($_SESSION['role'] ?? 'Administrator') ?></small>
                </div>
                
                <a href="../logout.php" class="btn btn-sm btn-danger ms-3">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </nav>
        
        <!-- Main Container -->
        <div class="container-fluid">
            <!-- Header Actions -->
            <div class="header-actions">
                <div class="page-header">
                    <h2>Payment Transactions</h2>
                    <p>Monitor and manage all payment transactions in the system</p>
                </div>
                
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-outline-light">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                    <button class="btn btn-primary" onclick="exportPayments()">
                        <i class="bi bi-download"></i> Export Payments
                    </button>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(67, 97, 238, 0.15); color: #4361ee;">
                        <i class="bi bi-credit-card"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['total'] ?></h3>
                        <p>Total Payments</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(16, 185, 129, 0.15); color: #10b981;">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['completed'] ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(139, 92, 246, 0.15); color: #8b5cf6;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['pending'] ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?= number_format($stats['total_amount'], 0) ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
            </div>
            
            <!-- Payments Table -->
            <div class="payments-table-container">
                <div class="table-header">
                    <h4 class="mb-0">All Payments</h4>
                    <div class="d-flex align-items-center gap-3">
                        <div class="filters">
                            <button class="filter-btn active" data-filter="all">All (<?= $stats['total'] ?>)</button>
                            <button class="filter-btn" data-filter="completed">Completed (<?= $stats['completed'] ?>)</button>
                            <button class="filter-btn" data-filter="pending">Pending (<?= $stats['pending'] ?>)</button>
                            <button class="filter-btn" data-filter="failed">Failed (<?= $stats['failed'] ?>)</button>
                            <button class="filter-btn" data-filter="refunded">Refunded (<?= $stats['refunded'] ?>)</button>
                        </div>
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchInput" placeholder="Search payments...">
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>User</th>
                                <th>Booking</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="paymentsTableBody">
                            <?php if ($res->num_rows > 0): ?>
                                <?php while ($p = $res->fetch_assoc()): 
                                    // Determine payment method icon
                                    $payment_method = isset($p['payment_method']) ? strtolower($p['payment_method']) : 'card';
                                    $method_icon = 'bi-credit-card';
                                    $method_text = 'Credit Card';
                                    
                                    if (strpos($payment_method, 'paypal') !== false) {
                                        $method_icon = 'bi-paypal';
                                        $method_text = 'PayPal';
                                    } elseif (strpos($payment_method, 'bank') !== false) {
                                        $method_icon = 'bi-bank';
                                        $method_text = 'Bank Transfer';
                                    } elseif (strpos($payment_method, 'cash') !== false) {
                                        $method_icon = 'bi-cash';
                                        $method_text = 'Cash';
                                    }
                                    
                                    // Determine status badge class
                                    $status_class = 'status-' . strtolower($p['status']);
                                    $status_icon = 'bi-check-circle';
                                    
                                    switch (strtolower($p['status'])) {
                                        case 'pending':
                                            $status_icon = 'bi-clock';
                                            break;
                                        case 'failed':
                                            $status_icon = 'bi-x-circle';
                                            break;
                                        case 'refunded':
                                            $status_icon = 'bi-arrow-counterclockwise';
                                            break;
                                    }
                                ?>
                                    <tr data-status="<?= strtolower($p['status']) ?>">
                                        <td>
                                            <div class="payment-id">
                                                <strong>#<?= $p['id'] ?></strong>
                                                <small class="payment-date">
                                                    <?= date('M j, Y', strtotime($p['created_at'])) ?>
                                                </small>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="user-info-cell">
                                                <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #4361ee, #3a0ca3); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                                    <?= strtoupper(substr($p['user_name'], 0, 1)) ?>
                                                </div>
                                                <div class="user-details">
                                                    <h6><?= e($p['user_name']) ?></h6>
                                                    <small><?= e($p['user_email']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="booking-info">
                                                <span class="booking-id">Booking #<?= $p['booking_id'] ?></span>
                                                <?php if (!empty($p['destination_title'])): ?>
                                                    <span class="destination-name"><?= e($p['destination_title']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="amount-display">
                                                <span class="amount">$<?= number_format($p['amount'], 2) ?></span>
                                                <small class="text-muted">
                                                    <?= isset($p['currency']) ? $p['currency'] : 'USD' ?>
                                                </small>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="payment-method">
                                                <i class="bi <?= $method_icon ?>"></i>
                                                <span><?= $method_text ?></span>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <span class="status-badge <?= $status_class ?>">
                                                <i class="bi <?= $status_icon ?>"></i>
                                                <?= e(ucfirst($p['status'])) ?>
                                            </span>
                                        </td>
                                        
                                        <td>
                                            <div class="payment-date">
                                                <?= date('M j, Y', strtotime($p['created_at'])) ?>
                                                <br>
                                                <small class="text-muted">
                                                    <?= date('h:i A', strtotime($p['created_at'])) ?>
                                                </small>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="action-buttons-cell">
                                                
                                                
                                                <?php if (strtolower($p['status']) == 'completed'): ?>
                                                    <a class="btn-action btn-refund" 
                                                       href="payments_refund.php?id=<?= $p['id'] ?>"
                                                       title="Issue Refund"
                                                       onclick="return confirmRefund(<?= $p['id'] ?>, <?= $p['amount'] ?>)">
                                                        <i class="bi bi-arrow-counterclockwise"></i> Refund
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <button class="btn-action btn-delete" 
                                                        onclick="openDeleteModal(<?= $p['id'] ?>, '<?= addslashes($p['user_name']) ?>', <?= $p['amount'] ?>)"
                                                        title="Delete Payment">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <i class="bi bi-credit-card"></i>
                                            <h4>No Payments Found</h4>
                                            <p>There are no payment transactions in the system yet.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables to store delete info
        let currentDeleteId = null;
        
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.getElementById('mainContent').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            if (window.innerWidth <= 992 && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
        
        // Show loading spinner
        function showLoading() {
            document.getElementById('loadingSpinner').style.display = 'flex';
        }
        
        // Hide loading spinner
        function hideLoading() {
            document.getElementById('loadingSpinner').style.display = 'none';
        }
        
        // Open delete confirmation modal
        function openDeleteModal(paymentId, userName, amount) {
            currentDeleteId = paymentId;
            const message = `Are you sure you want to delete payment #${paymentId} from ${userName} for $${amount}?`;
            document.getElementById('deleteMessage').textContent = message;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        // Close delete confirmation modal
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
            currentDeleteId = null;
        }
        
        // Handle delete confirmation
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (!currentDeleteId) return;
            
            showLoading();
            
            // Redirect to delete script
            window.location.href = `payments_delete.php?id=${currentDeleteId}`;
        });
        
        // Confirm refund function
        function confirmRefund(paymentId, amount) {
            return confirm(`Issue refund for payment #${paymentId} for $${amount}?\n\nThis will refund the full amount to the customer.`);
        }
        
        // Filter functionality
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Update active filter button
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const rows = document.querySelectorAll('#paymentsTableBody tr[data-status]');
                
                rows.forEach(row => {
                    if (filter === 'all' || row.dataset.status === filter) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });
        
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#paymentsTableBody tr[data-status]');
            
            rows.forEach(row => {
                const userName = row.querySelector('.user-details h6')?.textContent.toLowerCase() || '';
                const userEmail = row.querySelector('.user-details small')?.textContent.toLowerCase() || '';
                const paymentId = row.querySelector('.payment-id strong')?.textContent.toLowerCase() || '';
                const bookingId = row.querySelector('.booking-id')?.textContent.toLowerCase() || '';
                const amount = row.querySelector('.amount')?.textContent.toLowerCase() || '';
                
                if (userName.includes(searchTerm) || userEmail.includes(searchTerm) || 
                    paymentId.includes(searchTerm) || bookingId.includes(searchTerm) || 
                    amount.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Export payments function
        function exportPayments() {
            // In a real application, this would generate a CSV or PDF
            alert('Export functionality would generate a CSV file with all payment data.');
            // Example: window.location.href = 'export_payments.php';
        }
        
        // Add animation to table rows
        document.querySelectorAll('#paymentsTableBody tr').forEach((row, index) => {
            row.style.animationDelay = `${index * 0.05}s`;
        });
        
        // Auto-close alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                if (alert.classList.contains('show')) {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }
            });
        }, 5000);
        
        // Close alerts when clicking close button
        document.querySelectorAll('.btn-close').forEach(btn => {
            btn.addEventListener('click', function() {
                this.closest('.alert').remove();
            });
        });
        
        // Hide alerts when clicking anywhere
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.alert')) {
                document.querySelectorAll('.alert').forEach(alert => {
                    if (!alert.contains(e.target)) {
                        alert.remove();
                    }
                });
            }
        });
    </script>
</body>
</html>