<?php
require '../auth.php';
require_role('staff');

// Safe HTML output function
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Load profile image
$pic = $_SESSION['profile_pic'] ?? "";
$uploadPath = "../uploads/profile_pics/" . $pic;
$defaultImage = "../assets/default_user.png";

// Choose image
$profileImage = (!empty($pic) && file_exists($uploadPath))
    ? $uploadPath
    : $defaultImage;

// Mock data for dashboard stats
$stats = [
    'pending_bookings' => 12,
    'today_bookings' => 8,
    'pending_payments' => 5,
    'total_revenue' => 8450
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Staff Dashboard | TravelGo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4f46e5;
            --primary-light: #e0e7ff;
            --secondary-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
            --light-color: #f9fafb;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            --hover-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f6f8fc 0%, #f0f4f8 100%);
            min-height: 100vh;
        }
        
        /* Navbar Styling */
        .staff-navbar {
            background: linear-gradient(90deg, var(--dark-color), #374151);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 0.8rem 0;
            border-bottom: 4px solid var(--primary-color);
        }
        
        .navbar-brand {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.5rem;
            background: linear-gradient(90deg, #fff, #e0e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .profile-image {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255, 255, 255, 0.3);
            transition: var(--transition);
        }
        
        .profile-image:hover {
            border-color: var(--primary-color);
            transform: scale(1.05);
        }
        
        .user-info {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 8px 15px;
            border-left: 3px solid var(--primary-color);
        }
        
        .user-role {
            background: var(--primary-color);
            color: white;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        /* Dashboard Header */
        .dashboard-header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
            border-left: 5px solid var(--primary-color);
        }
        
        .welcome-text {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .date-display {
            color: #6b7280;
            font-size: 0.95rem;
        }
        
        /* Stats Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            height: 100%;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            border-top: 4px solid var(--primary-color);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .stat-card.pending {
            border-top-color: var(--warning-color);
        }
        
        .stat-card.today {
            border-top-color: var(--secondary-color);
        }
        
        .stat-card.payments {
            border-top-color: var(--danger-color);
        }
        
        .stat-card.revenue {
            border-top-color: #8b5cf6;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .stat-icon.pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }
        
        .stat-icon.today {
            background: rgba(16, 185, 129, 0.1);
            color: var(--secondary-color);
        }
        
        .stat-icon.payments {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .stat-icon.revenue {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }
        
        .stat-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--dark-color);
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Action Cards */
        .action-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            height: 100%;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            text-decoration: none !important;
            color: inherit;
            display: block;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
            border-color: var(--primary-light);
            color: inherit;
        }
        
        .action-card:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), #7c3aed);
        }
        
        .action-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            background: linear-gradient(135deg, var(--primary-light), #dbeafe);
            color: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            transition: var(--transition);
        }
        
        .action-card:hover .action-icon {
            transform: scale(1.1) rotate(5deg);
            background: linear-gradient(135deg, var(--primary-color), #7c3aed);
            color: white;
        }
        
        .action-title {
            font-weight: 700;
            font-size: 1.3rem;
            margin-bottom: 0.8rem;
            color: var(--dark-color);
        }
        
        .action-desc {
            color: #6b7280;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .action-arrow {
            position: absolute;
            bottom: 1.5rem;
            right: 1.5rem;
            color: var(--primary-color);
            opacity: 0;
            transform: translateX(-10px);
            transition: var(--transition);
        }
        
        .action-card:hover .action-arrow {
            opacity: 1;
            transform: translateX(0);
        }
        
        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-top: 2rem;
        }
        
        .quick-action-btn {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            background: var(--light-color);
            border: none;
            border-radius: 10px;
            color: var(--dark-color);
            font-weight: 500;
            transition: var(--transition);
            text-decoration: none;
        }
        
        .quick-action-btn:hover {
            background: var(--primary-light);
            color: var(--primary-color);
            transform: translateX(5px);
        }
        
        .quick-action-btn i {
            margin-right: 10px;
            width: 20px;
        }
        
        /* Footer */
        .staff-footer {
            margin-top: 3rem;
            padding: 1.5rem 0;
            color: #6b7280;
            font-size: 0.9rem;
            border-top: 1px solid #e5e7eb;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.6s ease forwards;
        }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }
        
        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1.5rem;
            }
            
            .user-info {
                margin-top: 1rem;
                text-align: center;
            }
            
            .stat-value {
                font-size: 1.8rem;
            }
        }
    </style>
</head>

<body>

<!-- Staff Navbar -->
<nav class="navbar navbar-expand-lg staff-navbar">
    <div class="container-fluid">
        <div class="d-flex align-items-center">
            <div class="d-flex align-items-center me-4">
                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                    <i class="fas fa-user-shield text-white"></i>
                </div>
                <span class="navbar-brand">TravelGo Staff</span>
            </div>
            
            <div class="d-none d-md-block">
                <span class="text-light" style="opacity: 0.8;">
                    <i class="fas fa-clock me-1"></i>
                    <span id="current-time"><?= date('h:i A') ?></span>
                </span>
            </div>
        </div>

        <div class="d-flex align-items-center">
            <!-- User Profile Section -->
            <div class="d-flex align-items-center me-3">
                <img src="<?= e($profileImage) ?>"
                     class="profile-image me-2"
                     alt="Profile">
                
                <div class="user-info me-3">
                    <div class="d-flex align-items-center">
                        <span class="text-white fw-medium me-2"><?= e($_SESSION['name'] ?? 'Staff') ?></span>
                        <span class="user-role"><?= e($_SESSION['role'] ?? 'Staff') ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="d-flex">
                <a href="staff_profile.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-user-cog me-1"></i> Profile
                </a>
                <a href="../logout.php" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Dashboard Content -->
<div class="container py-4">
    <!-- Dashboard Header -->
    <div class="dashboard-header fade-in">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="welcome-text">
                    <i class="fas fa-gem me-2 text-primary"></i>Welcome back, <?= e($_SESSION['name'] ?? 'Staff') ?>!
                </h1>
                <p class="date-display">
                    <i class="fas fa-calendar-alt me-1"></i>
                    <?= date('l, F j, Y') ?>
                    • You have <?= $stats['pending_bookings'] ?> pending bookings to review
                </p>
            </div>
            <div class="col-md-4 text-md-end">
                <button class="btn btn-primary">
                    <i class="fas fa-plus-circle me-1"></i> Quick Action
                </button>
            </div>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="row g-4 mb-4">
        <div class="col-md-3 col-sm-6 fade-in delay-1">
            <div class="stat-card pending">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value"><?= $stats['pending_bookings'] ?></div>
                <div class="stat-label">Pending Bookings</div>
                <div class="mt-2 small text-warning">
                    <i class="fas fa-exclamation-circle me-1"></i> Requires attention
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 fade-in delay-2">
            <div class="stat-card today">
                <div class="stat-icon today">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-value"><?= $stats['today_bookings'] ?></div>
                <div class="stat-label">Today's Bookings</div>
                <div class="mt-2 small text-success">
                    <i class="fas fa-check-circle me-1"></i> On schedule
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 fade-in delay-3">
            <div class="stat-card payments">
                <div class="stat-icon payments">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div class="stat-value"><?= $stats['pending_payments'] ?></div>
                <div class="stat-label">Pending Payments</div>
                <div class="mt-2 small text-danger">
                    <i class="fas fa-exclamation-triangle me-1"></i> Need verification
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 fade-in delay-4">
            <div class="stat-card revenue">
                <div class="stat-icon revenue">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value">$<?= number_format($stats['total_revenue']) ?></div>
                <div class="stat-label">Total Revenue</div>
                <div class="mt-2 small text-primary">
                    <i class="fas fa-arrow-up me-1"></i> 12% increase
                </div>
            </div>
        </div>
    </div>

    <!-- Main Actions -->
    <h3 class="mb-3 fade-in">Quick Access</h3>
    <div class="row g-4 mb-4">
        <div class="col-lg-6 fade-in delay-1">
            <a href="manage_bookings.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h3 class="action-title">Manage Bookings</h3>
                <p class="action-desc">
                    View, update, and manage all customer bookings. Approve pending requests and handle cancellations.
                </p>
                <div class="action-arrow">
                    <i class="fas fa-arrow-right"></i>
                </div>
            </a>
        </div>
        
        <div class="col-lg-6 fade-in delay-2">
            <a href="manage_payments.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-money-check-alt"></i>
                </div>
                <h3 class="action-title">Manage Payments</h3>
                <p class="action-desc">
                    Verify payment transactions, issue refunds, and manage financial records securely.
                </p>
                <div class="action-arrow">
                    <i class="fas fa-arrow-right"></i>
                </div>
            </a>
        </div>
    </div>

    <!-- Additional Actions -->
    <div class="row g-4">
        <div class="col-lg-4 fade-in delay-1">
            <a href="customer_management.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h3 class="action-title">Customer Management</h3>
                <p class="action-desc">
                    Access customer profiles, view booking history, and manage customer communications.
                </p>
            </a>
        </div>
        
        <div class="col-lg-4 fade-in delay-2">
            <a href="reports.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <h3 class="action-title">Reports & Analytics</h3>
                <p class="action-desc">
                    Generate detailed reports, view analytics, and track business performance metrics.
                </p>
            </a>
        </div>
        
        <div class="col-lg-4 fade-in delay-3">
            <a href="support_tickets.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3 class="action-title">Support Tickets</h3>
                <p class="action-desc">
                    Handle customer inquiries, resolve issues, and manage support requests efficiently.
                </p>
            </a>
        </div>
    </div>

    <!-- Quick Actions Panel -->
    <div class="quick-actions fade-in delay-4">
        <h5 class="mb-3"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</h5>
        <div class="row g-3">
            <div class="col-md-3 col-sm-6">
                <a href="#" class="quick-action-btn">
                    <i class="fas fa-plus-circle text-primary"></i>
                    <span>Add Booking</span>
                </a>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="#" class="quick-action-btn">
                    <i class="fas fa-search text-info"></i>
                    <span>Find Customer</span>
                </a>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="#" class="quick-action-btn">
                    <i class="fas fa-file-export text-success"></i>
                    <span>Export Report</span>
                </a>
            </div>
            <div class="col-md-3 col-sm-6">
                <a href="#" class="quick-action-btn">
                    <i class="fas fa-bell text-warning"></i>
                    <span>Notifications (3)</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="staff-footer fade-in">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-0">
                    <i class="fas fa-shield-alt me-1 text-primary"></i>
                    TravelGo Staff Portal • Secure Access Only
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-0">
                    Last login: Today at <?= date('h:i A') ?> • 
                    <span class="text-success">
                        <i class="fas fa-circle me-1" style="font-size: 0.6rem;"></i>
                        System Online
                    </span>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for interactive elements -->
<script>
    // Update current time
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { 
            hour: '2-digit', 
            minute: '2-digit',
            hour12: true 
        });
        document.getElementById('current-time').textContent = timeString;
    }
    
    // Update time every minute
    setInterval(updateTime, 60000);
    updateTime(); // Initial call
    
    // Add hover effects to stat cards
    document.addEventListener('DOMContentLoaded', function() {
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                const icon = this.querySelector('.stat-icon');
                icon.style.transform = 'scale(1.1)';
            });
            
            card.addEventListener('mouseleave', function() {
                const icon = this.querySelector('.stat-icon');
                icon.style.transform = 'scale(1)';
            });
        });
        
        // Add animation to welcome text
        const welcomeText = document.querySelector('.welcome-text');
        setTimeout(() => {
            welcomeText.style.animation = 'none';
            welcomeText.offsetHeight; // Trigger reflow
            welcomeText.style.animation = 'fadeIn 0.6s ease forwards';
        }, 1000);
    });
</script>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>