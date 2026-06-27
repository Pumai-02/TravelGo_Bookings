<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$res = $conn->query("SELECT * FROM destinations ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Destinations | Admin Dashboard</title>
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
        
        /* Destinations Grid View */
        .destinations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .destination-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .destination-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            border-color: rgba(67, 97, 238, 0.2);
        }
        
        .destination-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .destination-content {
            padding: 1.5rem;
        }
        
        .destination-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .destination-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 0.25rem;
        }
        
        .destination-location {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-muted);
            font-size: 0.95rem;
        }
        
        .destination-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent-color);
            text-align: right;
        }
        
        .destination-price small {
            font-size: 0.9rem;
            color: var(--text-muted);
            display: block;
        }
        
        .destination-description {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .destination-actions {
            display: flex;
            gap: 0.5rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .btn-action {
            flex: 1;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
        }
        
        .btn-edit {
            background-color: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        
        .btn-edit:hover {
            background-color: rgba(245, 158, 11, 0.25);
            color: #f59e0b;
            text-decoration: none;
        }
        
        .btn-delete {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .btn-delete:hover {
            background-color: rgba(239, 68, 68, 0.25);
            color: #ef4444;
            text-decoration: none;
        }
        
        /* Table View */
        .destinations-table-container {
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
        
        .view-toggle {
            display: flex;
            gap: 0.5rem;
            background-color: rgba(255, 255, 255, 0.05);
            padding: 0.25rem;
            border-radius: 8px;
        }
        
        .view-toggle-btn {
            background: none;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            color: var(--text-muted);
            transition: all 0.2s ease;
            cursor: pointer;
        }
        
        .view-toggle-btn.active {
            background-color: var(--primary-color);
            color: white;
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
        
        /* Destination Image in Table */
        .destination-image-table {
            width: 100px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        /* Country Flag */
        .country-flag {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            background-color: rgba(67, 97, 238, 0.1);
            border-radius: 20px;
            font-size: 0.85rem;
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
            
            .destinations-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .destinations-grid {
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
        
        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .destination-card {
            animation: fadeInUp 0.5s ease forwards;
            opacity: 0;
        }
        
        .destination-card:nth-child(2) { animation-delay: 0.1s; }
        .destination-card:nth-child(3) { animation-delay: 0.2s; }
        .destination-card:nth-child(4) { animation-delay: 0.3s; }
        .destination-card:nth-child(5) { animation-delay: 0.4s; }
        .destination-card:nth-child(6) { animation-delay: 0.5s; }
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
                <a href="manage_destinations.php" class="nav-link active">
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
                <h1>Manage Destinations</h1>
                <p>Create, edit and manage travel destinations</p>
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
                    <h2>Travel Destinations</h2>
                    <p>Manage your travel destinations, locations, and pricing</p>
                </div>
                
                <div class="action-buttons">
                    <a href="add_destination.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add New Destination
                    </a>
                    <a href="dashboard.php" class="btn btn-outline-light">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <?php
                // Calculate destination stats
                $total_destinations = $res->num_rows;
                $total_value = 0;
                $locations = [];
                
                // Reset pointer to count again
                $res->data_seek(0);
                while ($d = $res->fetch_assoc()) {
                    $total_value += $d['price'];
                    
                    $loc = $d['location'];
                    if (!isset($locations[$loc])) {
                        $locations[$loc] = 0;
                    }
                    $locations[$loc]++;
                }
                // Reset pointer for display
                $res->data_seek(0);
                
                $top_location = !empty($locations) ? array_keys($locations, max($locations))[0] : 'None';
                $unique_locations = count($locations);
            ?>
            
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(67, 97, 238, 0.15); color: #4361ee;">
                        <i class="bi bi-globe-americas"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_destinations ?></h3>
                        <p>Total Destinations</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(16, 185, 129, 0.15); color: #10b981;">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?= number_format($total_value, 0) ?></h3>
                        <p>Total Value</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $unique_locations ?></h3>
                        <p>Unique Locations</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(168, 85, 247, 0.15); color: #a855f7;">
                        <i class="bi bi-pin-map-fill"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= htmlspecialchars($top_location) ?></h3>
                        <p>Top Location</p>
                    </div>
                </div>
            </div>
            
            <!-- Grid View (Default) -->
            <div id="gridView" class="destinations-grid">
                <?php if ($res->num_rows > 0): ?>
                    <?php while ($d = $res->fetch_assoc()): ?>
                        <div class="destination-card">
                            <div class="destination-image-container">
                                <?php if (!empty($d['image'])): ?>
                                    <img src="../<?= htmlspecialchars($d['image']) ?>" 
                                         alt="<?= htmlspecialchars($d['title']) ?>" 
                                         class="destination-image">
                                <?php else: ?>
                                    <div class="destination-image" style="background: linear-gradient(135deg, #3a0ca3, #4361ee); display: flex; align-items: center; justify-content: center;">
                                        <i class="bi bi-globe-americas" style="font-size: 3rem; color: rgba(255,255,255,0.2);"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="destination-content">
                                <div class="destination-header">
                                    <div>
                                        <h3 class="destination-title"><?= htmlspecialchars($d['title']) ?></h3>
                                        <div class="destination-location">
                                            <i class="bi bi-geo-alt"></i>
                                            <?= htmlspecialchars($d['location']) ?>
                                        </div>
                                    </div>
                                    <div class="destination-price">
                                        $<?= number_format($d['price'], 0) ?>
                                        <small>per person</small>
                                    </div>
                                </div>
                                
                                <?php if (!empty($d['description'])): ?>
                                    <p class="destination-description">
                                        <?= htmlspecialchars(substr($d['description'], 0, 120)) ?>...
                                    </p>
                                <?php else: ?>
                                    <p class="destination-description text-muted">
                                        No description provided
                                    </p>
                                <?php endif; ?>
                                
                                <div class="destination-actions">
                                    <a href="edit_destination.php?id=<?= $d['id'] ?>" 
                                       class="btn-action btn-edit">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <a href="delete_destination.php?id=<?= $d['id'] ?>" 
                                       class="btn-action btn-delete"
                                       onclick="return confirmDelete('<?= htmlspecialchars($d['title']) ?>')">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <i class="bi bi-globe-americas"></i>
                            <h4>No Destinations Found</h4>
                            <p>There are no travel destinations in the system yet.</p>
                            <a href="add_destination.php" class="btn btn-primary mt-2">
                                <i class="bi bi-plus-circle"></i> Add First Destination
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Table View (Hidden by Default) -->
            <div id="tableView" class="destinations-table-container" style="display: none;">
                <div class="table-header">
                    <h4 class="mb-0">All Destinations</h4>
                    <div class="d-flex align-items-center gap-3">
                        <div class="view-toggle">
                            <button class="view-toggle-btn active" data-view="grid" onclick="toggleView('grid')">
                                <i class="bi bi-grid"></i> Grid
                            </button>
                            <button class="view-toggle-btn" data-view="table" onclick="toggleView('table')">
                                <i class="bi bi-list"></i> Table
                            </button>
                        </div>
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchTableInput" placeholder="Search destinations...">
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Location</th>
                                <th>Price</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="destinationsTableBody">
                            <?php 
                                // Reset pointer for table view
                                $res->data_seek(0);
                            ?>
                            <?php if ($res->num_rows > 0): ?>
                                <?php while ($d = $res->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted">#<?= $d['id'] ?></span>
                                        </td>
                                        
                                        <td>
                                            <?php if (!empty($d['image'])): ?>
                                                <img src="../<?= htmlspecialchars($d['image']) ?>" 
                                                     alt="<?= htmlspecialchars($d['title']) ?>" 
                                                     class="destination-image-table">
                                            <?php else: ?>
                                                <div style="width: 100px; height: 70px; background: linear-gradient(135deg, #3a0ca3, #4361ee); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="bi bi-globe-americas text-white" style="opacity: 0.5;"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td>
                                            <strong><?= htmlspecialchars($d['title']) ?></strong>
                                        </td>
                                        
                                        <td>
                                            <span class="country-flag">
                                                <i class="bi bi-geo-alt"></i>
                                                <?= htmlspecialchars($d['location']) ?>
                                            </span>
                                        </td>
                                        
                                        <td>
                                            <strong class="text-accent">$<?= number_format($d['price'], 0) ?></strong>
                                            <br>
                                            <small class="text-muted">per person</small>
                                        </td>
                                        
                                        <td>
                                            <?php if (!empty($d['description'])): ?>
                                                <small class="text-muted"><?= htmlspecialchars(substr($d['description'], 0, 60)) ?>...</small>
                                            <?php else: ?>
                                                <small class="text-muted">No description</small>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td>
                                            <div class="action-buttons-cell">
                                                <a href="edit_destination.php?id=<?= $d['id'] ?>"
                                                   class="btn-action btn-edit">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <a href="delete_destination.php?id=<?= $d['id'] ?>"
                                                   onclick="return confirmDelete('<?= htmlspecialchars($d['title']) ?>')"
                                                   class="btn-action btn-delete">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="bi bi-globe-americas"></i>
                                            <h4>No Destinations Found</h4>
                                            <p>There are no travel destinations in the system yet.</p>
                                            <a href="add_destination.php" class="btn btn-primary mt-2">
                                                <i class="bi bi-plus-circle"></i> Add First Destination
                                            </a>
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
        function confirmDelete(destinationName) {
            return confirm(`Are you sure you want to delete "${destinationName}"? This action cannot be undone.`);
        }
        
        // Search functionality for table view
        document.getElementById('searchTableInput')?.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('#destinationsTableBody tr');
            
            tableRows.forEach(row => {
                const title = row.querySelector('td:nth-child(3) strong')?.textContent.toLowerCase() || '';
                const location = row.querySelector('.country-flag')?.textContent.toLowerCase() || '';
                const description = row.querySelector('td:nth-child(6) small')?.textContent.toLowerCase() || '';
                
                if (title.includes(searchTerm) || location.includes(searchTerm) || description.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // View toggle functionality
        function toggleView(viewType) {
            const gridView = document.getElementById('gridView');
            const tableView = document.getElementById('tableView');
            const gridBtn = document.querySelector('[data-view="grid"]');
            const tableBtn = document.querySelector('[data-view="table"]');
            
            if (viewType === 'grid') {
                gridView.style.display = 'grid';
                tableView.style.display = 'none';
                gridBtn.classList.add('active');
                tableBtn.classList.remove('active');
                // Save preference to localStorage
                localStorage.setItem('destinationsView', 'grid');
            } else {
                gridView.style.display = 'none';
                tableView.style.display = 'block';
                gridBtn.classList.remove('active');
                tableBtn.classList.add('active');
                // Save preference to localStorage
                localStorage.setItem('destinationsView', 'table');
            }
        }
        
        // Load saved view preference
        document.addEventListener('DOMContentLoaded', function() {
            const savedView = localStorage.getItem('destinationsView') || 'grid';
            toggleView(savedView);
        });
    </script>
</body>
</html>