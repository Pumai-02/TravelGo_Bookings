<?php
require '../auth.php';
require_role('admin');
require '../db.php';

/* --- Safe Escape Function --- */
function e($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/* --- Handle Actions --- */
$message = '';
$message_type = '';

if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action == 'approve') {
        $conn->query("UPDATE bookings SET status='Approved' WHERE id=$id");
        $message = "Booking #$id has been approved successfully!";
        $message_type = 'success';
    }
    if ($action == 'reject') {
        $conn->query("UPDATE bookings SET status='Rejected' WHERE id=$id");
        $message = "Booking #$id has been rejected.";
        $message_type = 'warning';
    }
    if ($action == 'cancel') {
        $conn->query("UPDATE bookings SET status='Cancelled' WHERE id=$id");
        $message = "Booking #$id has been cancelled.";
        $message_type = 'info';
    }
    if ($action == 'delete') {
        $conn->query("DELETE FROM bookings WHERE id=$id");
        $message = "Booking #$id has been deleted.";
        $message_type = 'danger';
    }

    // Redirect with message
    header("Location: manage_bookings.php?message=" . urlencode($message) . "&type=" . urlencode($message_type));
    exit();
}

// Check for message from redirect
if (isset($_GET['message'])) {
    $message = $_GET['message'];
    $message_type = $_GET['type'] ?? 'info';
}

/* --- Fetch All Bookings --- */
$sql = "
SELECT b.*, u.name AS user_name, u.email AS user_email, d.title AS destination, d.image AS destination_image
FROM bookings b
LEFT JOIN users u ON b.user_id = u.id
LEFT JOIN destinations d ON b.destination_id = d.id
ORDER BY b.created_at DESC
";
$res = $conn->query($sql);

// Calculate statistics
$stats = [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'cancelled' => 0,
    'revenue' => 0
];

if ($res->num_rows > 0) {
    $res->data_seek(0);
    while ($row = $res->fetch_assoc()) {
        $stats['total']++;
        $stats['revenue'] += $row['total'];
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
    <title>Manage Bookings | Admin Dashboard</title>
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
        
        /* Bookings Table */
        .bookings-table-container {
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
        
        /* Destination Info */
        .destination-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .destination-image {
            width: 60px;
            height: 40px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid rgba(255, 255, 255, 0.1);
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
        
        .status-pending {
            background-color: rgba(139, 92, 246, 0.15);
            color: #8b5cf6;
        }
        
        .status-approved {
            background-color: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }
        
        .status-rejected {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
        }
        
        .status-cancelled {
            background-color: rgba(148, 163, 184, 0.15);
            color: #94a3b8;
        }
        
        /* Date Display */
        .date-display {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .date-range {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-muted);
            font-size: 0.9rem;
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
        }
        
        .btn-approve {
            background-color: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        
        .btn-approve:hover {
            background-color: rgba(16, 185, 129, 0.25);
            color: #10b981;
        }
        
        .btn-reject {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .btn-reject:hover {
            background-color: rgba(239, 68, 68, 0.25);
            color: #ef4444;
        }
        
        .btn-cancel {
            background-color: rgba(148, 163, 184, 0.15);
            color: #94a3b8;
            border: 1px solid rgba(148, 163, 184, 0.2);
        }
        
        .btn-cancel:hover {
            background-color: rgba(148, 163, 184, 0.25);
            color: #94a3b8;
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
        
        .btn-disabled {
            background-color: rgba(148, 163, 184, 0.15);
            color: #94a3b8;
            border: 1px solid rgba(148, 163, 184, 0.2);
            cursor: not-allowed;
        }
        
        /* Alerts */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-success {
            background-color: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border-left: 4px solid #10b981;
        }
        
        .alert-warning {
            background-color: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
            border-left: 4px solid #f59e0b;
        }
        
        .alert-danger {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border-left: 4px solid #ef4444;
        }
        
        .alert-info {
            background-color: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
            border-left: 4px solid #3b82f6;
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
    </style>
</head>
<body>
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
                <a href="manage_bookings.php" class="nav-link active">
                    <i class="bi bi-calendar-check"></i>
                    <span>Manage Bookings</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="manage_payments.php" class="nav-link">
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
                <h1>Manage Bookings</h1>
                <p>View, approve, and manage travel bookings</p>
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
            <!-- Alert Message -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <i class="bi <?= 
                        $message_type == 'success' ? 'bi-check-circle-fill' : 
                        ($message_type == 'warning' ? 'bi-exclamation-triangle-fill' : 
                        ($message_type == 'danger' ? 'bi-x-circle-fill' : 'bi-info-circle-fill')) 
                    ?>"></i>
                    <span><?= e($message) ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Header Actions -->
            <div class="header-actions">
                <div class="page-header">
                    <h2>Travel Bookings</h2>
                    <p>Manage and monitor all travel bookings in the system</p>
                </div>
                
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-outline-light">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                    <button class="btn btn-primary" onclick="exportBookings()">
                        <i class="bi bi-download"></i> Export Bookings
                    </button>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(67, 97, 238, 0.15); color: #4361ee;">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['total'] ?></h3>
                        <p>Total Bookings</p>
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
                    <div class="stat-icon" style="background-color: rgba(16, 185, 129, 0.15); color: #10b981;">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['approved'] ?></h3>
                        <p>Approved</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?= number_format($stats['revenue'], 0) ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
            </div>
            
            <!-- Bookings Table -->
            <div class="bookings-table-container">
                <div class="table-header">
                    <h4 class="mb-0">All Bookings</h4>
                    <div class="d-flex align-items-center gap-3">
                        <div class="filters">
                            <button class="filter-btn active" data-filter="all">All (<?= $stats['total'] ?>)</button>
                            <button class="filter-btn" data-filter="pending">Pending (<?= $stats['pending'] ?>)</button>
                            <button class="filter-btn" data-filter="approved">Approved (<?= $stats['approved'] ?>)</button>
                            <button class="filter-btn" data-filter="rejected">Rejected (<?= $stats['rejected'] ?>)</button>
                            <button class="filter-btn" data-filter="cancelled">Cancelled (<?= $stats['cancelled'] ?>)</button>
                        </div>
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchInput" placeholder="Search bookings...">
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>User</th>
                                <th>Destination</th>
                                <th>Travelers</th>
                                <th>Total</th>
                                <th>Dates</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="bookingsTableBody">
                            <?php if ($res->num_rows > 0): ?>
                                <?php while ($r = $res->fetch_assoc()): ?>
                                    <tr data-status="<?= strtolower($r['status']) ?>">
                                        <td>
                                            <span class="text-muted">#<?= $r['id'] ?></span>
                                            <br>
                                            <small class="text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></small>
                                        </td>
                                        
                                        <td>
                                            <div class="user-info-cell">
                                                <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #4361ee, #3a0ca3); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                                    <?= strtoupper(substr($r['user_name'], 0, 1)) ?>
                                                </div>
                                                <div class="user-details">
                                                    <h6><?= e($r['user_name']) ?></h6>
                                                    <small><?= e($r['user_email']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="destination-info">
                                                <?php if (!empty($r['destination_image'])): ?>
                                                    <img src="../<?= e($r['destination_image']) ?>" 
                                                         alt="<?= e($r['destination']) ?>" 
                                                         class="destination-image">
                                                <?php else: ?>
                                                    <div style="width: 60px; height: 40px; background: linear-gradient(135deg, #3a0ca3, #4361ee); border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                                                        <i class="bi bi-globe-americas text-white" style="opacity: 0.5;"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?= e($r['destination']) ?></strong>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <strong><?= $r['travelers'] ?></strong>
                                            <br>
                                            <small class="text-muted">traveler<?= $r['travelers'] != 1 ? 's' : '' ?></small>
                                        </td>
                                        
                                        <td>
                                            <strong class="text-accent">$<?= number_format($r['total'], 2) ?></strong>
                                        </td>
                                        
                                        <td>
                                            <div class="date-display">
                                                <strong><?= date('M j, Y', strtotime($r['date_start'])) ?></strong>
                                                <div class="date-range">
                                                    <i class="bi bi-arrow-right"></i>
                                                    <?= date('M j, Y', strtotime($r['date_end'])) ?>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <span class="status-badge status-<?= strtolower($r['status']) ?>">
                                                <i class="bi <?= 
                                                    strtolower($r['status']) == 'pending' ? 'bi-clock' : 
                                                    (strtolower($r['status']) == 'approved' ? 'bi-check-circle' : 
                                                    (strtolower($r['status']) == 'rejected' ? 'bi-x-circle' : 'bi-slash-circle'))
                                                ?>"></i>
                                                <?= e($r['status']) ?>
                                            </span>
                                        </td>
                                        
                                        <td>
                                            <div class="action-buttons-cell">
                                                <?php if (strtolower($r['status']) == 'pending'): ?>
                                                    <a class="btn-action btn-approve" 
                                                       href="?action=approve&id=<?= $r['id'] ?>"
                                                       title="Approve Booking">
                                                        <i class="bi bi-check-lg"></i> Approve
                                                    </a>
                                                    <a class="btn-action btn-reject" 
                                                       href="?action=reject&id=<?= $r['id'] ?>"
                                                       title="Reject Booking">
                                                        <i class="bi bi-x-lg"></i> Reject
                                                    </a>
                                                <?php elseif (strtolower($r['status']) == 'approved'): ?>
                                                    <a class="btn-action btn-cancel" 
                                                       href="?action=cancel&id=<?= $r['id'] ?>"
                                                       title="Cancel Booking">
                                                        <i class="bi bi-slash-circle"></i> Cancel
                                                    </a>
                                                <?php else: ?>
                                                    <span class="btn-action btn-disabled">
                                                        <i class="bi bi-dash-circle"></i> No Actions
                                                    </span>
                                                <?php endif; ?>
                                                
                                                <a class="btn-action btn-delete" 
                                                   href="?action=delete&id=<?= $r['id'] ?>"
                                                   onclick="return confirmDelete(<?= $r['id'] ?>, '<?= e($r['user_name']) ?>')"
                                                   title="Delete Booking">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <i class="bi bi-calendar-x"></i>
                                            <h4>No Bookings Found</h4>
                                            <p>There are no travel bookings in the system yet.</p>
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
        
        // Confirm delete function
        function confirmDelete(bookingId, userName) {
            return confirm(`Are you sure you want to delete booking #${bookingId} for ${userName}? This action cannot be undone.`);
        }
        
        // Filter functionality
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Update active filter button
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const rows = document.querySelectorAll('#bookingsTableBody tr[data-status]');
                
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
            const rows = document.querySelectorAll('#bookingsTableBody tr[data-status]');
            
            rows.forEach(row => {
                const userName = row.querySelector('.user-details h6')?.textContent.toLowerCase() || '';
                const userEmail = row.querySelector('.user-details small')?.textContent.toLowerCase() || '';
                const destination = row.querySelector('.destination-info strong')?.textContent.toLowerCase() || '';
                const bookingId = row.querySelector('td:first-child span')?.textContent.toLowerCase() || '';
                
                if (userName.includes(searchTerm) || userEmail.includes(searchTerm) || 
                    destination.includes(searchTerm) || bookingId.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Export bookings function
        function exportBookings() {
            // In a real application, this would generate a CSV or PDF
            alert('Export functionality would generate a CSV file with all booking data.');
            // Example: window.location.href = 'export_bookings.php';
        }
        
        // Auto-hide alert after 5 seconds
        <?php if ($message): ?>
            setTimeout(() => {
                const alert = document.querySelector('.alert');
                if (alert) {
                    alert.style.transition = 'opacity 0.5s ease';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                }
            }, 5000);
        <?php endif; ?>
        
        // Add animation to table rows
        document.querySelectorAll('#bookingsTableBody tr').forEach((row, index) => {
            row.style.animationDelay = `${index * 0.05}s`;
        });
    </script>
</body>
</html>