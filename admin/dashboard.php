<?php
require '../auth.php';     // already includes session_start()
require_role('admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Travel Management System</title>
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
            overflow-x: hidden;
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
        
        /* Dashboard Cards */
        .dashboard-container {
            padding: 2rem;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .welcome-section h2 {
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .welcome-section p {
            color: var(--text-muted);
            max-width: 600px;
        }
        
        .date-display {
            background-color: var(--card-bg);
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            color: var(--text-light);
        }
        
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }
        
        .dashboard-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 1.75rem;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.05);
            position: relative;
            overflow: hidden;
            display: block;
            text-decoration: none;
            color: inherit;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            border-color: rgba(67, 97, 238, 0.3);
        }
        
        .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
            font-size: 1.75rem;
        }
        
        .card-content h3 {
            font-size: 1.35rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-light);
        }
        
        .card-content p {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .card-arrow {
            color: var(--primary-color);
            font-size: 1.25rem;
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .dashboard-card:hover .card-arrow {
            opacity: 1;
            transform: translateX(5px);
        }
        
        /* Stats Cards */
        .stats-section {
            margin-top: 3rem;
        }
        
        .stats-section h3 {
            margin-bottom: 1.5rem;
            font-weight: 700;
        }
        
        .stats-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stats-info h4 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .stats-info p {
            color: var(--text-muted);
            margin-bottom: 0;
            font-size: 0.9rem;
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
            
            .dashboard-container {
                padding: 1.5rem;
            }
            
            .dashboard-cards {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .date-display {
                align-self: stretch;
                text-align: center;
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
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--secondary-color);
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .dashboard-card {
            animation: fadeIn 0.5s ease forwards;
        }
        
        .dashboard-card:nth-child(2) { animation-delay: 0.1s; }
        .dashboard-card:nth-child(3) { animation-delay: 0.2s; }
        .dashboard-card:nth-child(4) { animation-delay: 0.3s; }
        .dashboard-card:nth-child(5) { animation-delay: 0.4s; }
        .dashboard-card:nth-child(6) { animation-delay: 0.5s; }
        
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
                <a href="dashboard.php" class="nav-link active">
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
                <h1>Admin Dashboard</h1>
                <p>Manage your travel system efficiently</p>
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
        
        <!-- Dashboard Content -->
        <div class="dashboard-container">
            <div class="dashboard-header">
                <div class="welcome-section">
                    <h2>Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['name'] ?? 'Admin')[0]) ?>! 👋</h2>
                    <p>Here's what's happening with your travel management system today.</p>
                </div>
                
                <div class="date-display">
                    <i class="bi bi-calendar3 me-2"></i>
                    <?php echo date('l, F j, Y'); ?>
                </div>
            </div>
            
            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <a href="manage_users.php" class="dashboard-card">
                    <div class="card-icon" style="background-color: rgba(67, 97, 238, 0.15); color: #4361ee;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="card-content">
                        <h3>Manage Users</h3>
                        <p>Add, edit, delete user accounts and manage permissions</p>
                    </div>
                    <div class="card-arrow">
                        <i class="bi bi-arrow-right"></i>
                    </div>
                </a>
                
                <a href="packages_list.php" class="dashboard-card">
                    <div class="card-icon" style="background-color: rgba(76, 201, 240, 0.15); color: #4cc9f0;">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                    <div class="card-content">
                        <h3>Manage Packages</h3>
                        <p>Create, edit and organize travel packages and itineraries</p>
                    </div>
                    <div class="card-arrow">
                        <i class="bi bi-arrow-right"></i>
                    </div>
                </a>
                
                <a href="manage_destinations.php" class="dashboard-card">
                    <div class="card-icon" style="background-color: rgba(16, 185, 129, 0.15); color: #10b981;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div class="card-content">
                        <h3>Manage Destinations</h3>
                        <p>Add, edit, delete destinations and location details</p>
                    </div>
                    <div class="card-arrow">
                        <i class="bi bi-arrow-right"></i>
                    </div>
                </a>
                
                <a href="manage_bookings.php" class="dashboard-card">
                    <div class="card-icon" style="background-color: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                        <i class="bi bi-calendar-check-fill"></i>
                    </div>
                    <div class="card-content">
                        <h3>Manage Bookings</h3>
                        <p>View, update and manage travel booking records</p>
                    </div>
                    <div class="card-arrow">
                        <i class="bi bi-arrow-right"></i>
                    </div>
                </a>
                
                <a href="manage_payments.php" class="dashboard-card">
                    <div class="card-icon" style="background-color: rgba(168, 85, 247, 0.15); color: #a855f7;">
                        <i class="bi bi-credit-card-fill"></i>
                    </div>
                    <div class="card-content">
                        <h3>Manage Payments</h3>
                        <p>Verify, process and manage payment transactions</p>
                    </div>
                    <div class="card-arrow">
                        <i class="bi bi-arrow-right"></i>
                    </div>
                </a>
                
                <a href="reports.php" class="dashboard-card">
                    <div class="card-icon" style="background-color: rgba(239, 68, 68, 0.15); color: #ef4444;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div class="card-content">
                        <h3>Reports & Analytics</h3>
                        <p>Sales, bookings, and system performance analytics</p>
                    </div>
                    <div class="card-arrow">
                        <i class="bi bi-arrow-right"></i>
                    </div>
                </a>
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
        
        // Set current date
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            };
            document.querySelector('.date-display').innerHTML = 
                `<i class="bi bi-calendar3 me-2"></i>${now.toLocaleDateString('en-US', options)}`;
        }
        
        // Update date on page load
        document.addEventListener('DOMContentLoaded', updateDateTime);
        
        // Add animation to cards on hover
        document.querySelectorAll('.dashboard-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>