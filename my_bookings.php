<?php
require 'db.php';
session_start();

// User must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

// Fetch all bookings of this user
$sql = "
    SELECT b.*, d.title AS destination_title, d.image, d.description
    FROM bookings b
    JOIN destinations d ON b.destination_id = d.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings = $stmt->get_result();
$bookings_data = [];

// Count bookings by status
$upcoming_count = 0;
$completed_count = 0;
$cancelled_count = 0;
$total_spent = 0;

if ($bookings->num_rows > 0) {
    $bookings_data = $bookings->fetch_all(MYSQLI_ASSOC);

    foreach ($bookings_data as $b) {
        $total_spent += $b['total'];

        // Determine status category
        $status = strtolower($b['status']);
        $end_date = new DateTime($b['date_end']);
        $today = new DateTime();

        if ($status === 'cancelled') {
            $cancelled_count++;
        } elseif ($end_date < $today) {
            $completed_count++;
        } else {
            $upcoming_count++;
        }
    }
}
$bookings = $bookings_data;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - TravelGo</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --accent: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --gradient-primary: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            --gradient-accent: linear-gradient(135deg, #f72585 0%, #b5179e 100%);
            --shadow-sm: 0 4px 12px rgba(0,0,0,0.05);
            --shadow-md: 0 8px 30px rgba(0,0,0,0.08);
            --shadow-lg: 0 20px 60px rgba(0,0,0,0.15);
            --border-radius-sm: 12px;
            --border-radius-md: 20px;
            --border-radius-lg: 30px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            color: var(--dark);
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        h1, h2, h3, h4, h5, .brand-font {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }

        /* NAVBAR */
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 1rem 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .navbar-brand {
            font-size: 1.8rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .navbar-brand::before {
            content: "✈️";
            font-size: 1.6rem;
            margin-right: 5px;
        }

        .nav-link {
            font-weight: 500;
            color: #475569 !important;
            margin: 0 0.5rem;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background: var(--gradient-primary);
            color: white !important;
            transform: translateY(-2px);
        }

        /* PROFILE DROPDOWN */
        .profile-pic {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }

        .profile-pic:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-md);
        }

        .dropdown-menu {
            border: none;
            border-radius: var(--border-radius-sm);
            box-shadow: var(--shadow-lg);
            padding: 0.5rem;
            margin-top: 10px;
        }

        .dropdown-item {
            border-radius: 8px;
            padding: 0.7rem 1rem;
            margin: 0.2rem 0;
            transition: all 0.2s ease;
        }

        .dropdown-item:hover {
            background: var(--primary);
            color: white;
            transform: translateX(5px);
        }

        .bookings-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
            margin-top: 20px;
            flex: 1;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .page-title h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .page-title p {
            color: #718096;
            font-size: 1.1rem;
        }
        
        .user-welcome {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #b5179e);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .user-info h4 {
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .user-info p {
            color: #718096;
            font-size: 0.9rem;
            margin: 0;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            font-size: 1.8rem;
            color: white;
        }
        
        .upcoming-bg {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }
        
        .completed-bg {
            background: linear-gradient(135deg, #38b2ac, #2c9c96);
        }
        
        .cancelled-bg {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }
        
        .total-bg {
            background: linear-gradient(135deg, #ff9e00, #ff7b00);
        }
        
        .stat-content h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-content p {
            color: #718096;
            font-size: 1rem;
            margin: 0;
        }
        
        .bookings-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 40px;
        }
        
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 30px;
            color: var(--dark);
            position: relative;
            padding-bottom: 15px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--gradient-accent);
            border-radius: 3px;
        }
        
        .bookings-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 10px 20px;
            background-color: #f8f9fa;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            font-weight: 600;
            color: #718096;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
        }
        
        .filter-btn:hover, .filter-btn.active {
            background: var(--gradient-primary);
            color: white;
        }
        
        .no-bookings {
            text-align: center;
            padding: 60px 40px;
        }
        
        .no-bookings-icon {
            width: 100px;
            height: 100px;
            background-color: #f0f9ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 45px;
            color: var(--primary);
        }
        
        .no-bookings h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 15px;
            color: var(--dark);
        }
        
        .no-bookings p {
            color: #718096;
            font-size: 1.1rem;
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .btn-explore {
            background: var(--gradient-primary);
            color: white;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s;
            border: none;
        }
        
        .btn-explore:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(67, 97, 238, 0.4);
            color: white;
        }
        
        .btn-explore i {
            margin-right: 10px;
        }
        
        .booking-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }
        
        @media (max-width: 768px) {
            .booking-cards {
                grid-template-columns: 1fr;
            }
        }
        
        .booking-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid rgba(0,0,0,0.03);
        }
        
        .booking-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }
        
        .booking-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .booking-card:hover .booking-image {
            transform: scale(1.05);
        }
        
        .booking-content {
            padding: 25px;
        }
        
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .booking-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .booking-status {
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-upcoming {
            background-color: #e0f2fe;
            color: var(--primary);
        }
        
        .status-completed {
            background-color: #d1fae5;
            color: #38b2ac;
        }
        
        .status-cancelled {
            background-color: #fee2e2;
            color: #ef4444;
        }
        
        .booking-dates {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .date-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #718096;
            font-size: 0.95rem;
        }
        
        .date-item i {
            color: var(--primary);
        }
        
        .booking-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-top: 15px;
            border-top: 1px solid rgba(0,0,0,0.05);
        }
        
        .travelers-info {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #718096;
            font-size: 0.95rem;
        }
        
        .travelers-info i {
            color: var(--primary);
        }
        
        .booking-price {
            text-align: right;
        }
        
        .price-label {
            font-size: 0.9rem;
            color: #718096;
            margin-bottom: 5px;
        }
        
        .price-amount {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .booking-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            flex: 1;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-details {
            background: var(--gradient-primary);
            color: white;
            border: none;
        }
        
        .btn-details:hover {
            background: linear-gradient(135deg, #3a0ca3 0%, #2c0a7a 100%);
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-cancel {
            background-color: white;
            color: #ef4444;
            border: 2px solid #ef4444;
        }
        
        .btn-cancel:hover {
            background-color: #ef4444;
            color: white;
            transform: translateY(-2px);
        }
        
        .back-btn {
            background-color: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .back-btn:hover {
            background-color: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.2);
        }
        
        .back-btn i {
            margin-right: 8px;
        }
        
        /* FOOTER (from homepage) */
        .footer {
            background: var(--dark);
            color: white;
            padding: 4rem 0 2rem;
            margin-top: auto;
            width: 100%;
        }

        .footer-links a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: all 0.3s ease;
            display: block;
            margin-bottom: 0.5rem;
        }

        .footer-links a:hover {
            color: white;
            transform: translateX(5px);
        }

        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            margin-right: 10px;
            transition: all 0.3s ease;
        }

        .social-icons a:hover {
            background: var(--primary);
            transform: translateY(-3px);
        }
        
        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            padding: 20px 30px;
            background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%);
            color: white;
            border-bottom: none;
        }

        .modal-body {
            padding: 30px;
        }

        .modal-footer {
            padding: 20px 30px;
            background-color: #f8f9fa;
            border-top: none;
        }
        
        .btn-close-white {
            filter: invert(1) grayscale(100%) brightness(200%);
        }
        
        /* Notification Alerts */
        .notification-container {
            position: fixed;
            top: 100px;
            right: 20px;
            z-index: 1050;
            max-width: 400px;
        }
        
        .notification-alert {
            border-radius: 10px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            margin-bottom: 15px;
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
        
        /* Spinner for loading */
        .spinner-container {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .spinner-border {
            width: 3rem;
            height: 3rem;
        }
    </style>
</head>

<body>
    <!-- Loading Spinner -->
    <div class="spinner-container" id="loadingSpinner">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
    
    <!-- NAVBAR (from homepage) -->
    <nav class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">TravelGo</a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="destinations.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link" href="packages.php">Packages</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>

                <div class="d-flex align-items-center">
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <!-- If user NOT logged in -->
                        <a href="login.php" class="btn btn-outline-primary btn-sm me-2">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                        <a href="signup.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-user-plus me-1"></i>Sign Up
                        </a>
                    <?php else: ?>
                        <!-- USER LOGGED IN -->
                        <?php
                            // Correct permanent profile picture path
                            $pic = $_SESSION['profile_pic'] ?? "";
                            // Correct folder (uploads/profile_pics/)
                            $uploadPath = "uploads/profile_pics/" . $pic;
                            // Default fallback picture
                            $defaultImage = "assets/default_user.png";
                            // Final image to show
                            $profileImage = (!empty($pic) && file_exists($uploadPath))
                                            ? $uploadPath
                                            : $defaultImage;
                        ?>
                        
                        <div class="dropdown">
                            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                                <img src="<?= htmlspecialchars($profileImage) ?>" 
                                     class="profile-pic me-2" 
                                     alt="Profile Picture">
                                <span class="d-none d-md-inline">Hi, 
                                    <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>
                                </span>
                            </a>
                            
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="user/user_profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                                <li><a class="dropdown-item active" href="my_bookings.php"><i class="fas fa-suitcase me-2"></i>My Bookings</a></li>
                               
                                <li><hr class="dropdown-divider"></li>

                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-crown me-2"></i>Admin Dashboard</a></li>
                                <?php elseif ($_SESSION['role'] === 'staff'): ?>
                                    <li><a class="dropdown-item" href="staff/dashboard.php"><i class="fas fa-user-tie me-2"></i>Staff Dashboard</a></li>
                                <?php endif; ?>

                                <li><hr class="dropdown-divider"></li>

                                <li><a class="dropdown-item text-danger" href="logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a></li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Notification Messages -->
    <div class="notification-container">
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success notification-alert alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle fa-2x me-3"></i>
                <div class="flex-grow-1">
                    <h6 class="fw-bold mb-1">Success!</h6>
                    <p class="mb-0"><?= htmlspecialchars($_SESSION['success']) ?></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
        <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger notification-alert alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-circle fa-2x me-3"></i>
                <div class="flex-grow-1">
                    <h6 class="fw-bold mb-1">Error!</h6>
                    <p class="mb-0"><?= htmlspecialchars($_SESSION['error']) ?></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
        <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </div>
    
    <div class="bookings-container">
        <!-- Back Button -->
        <a href="/myprojects/travelgo/index.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
        
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title">
                <h1>My Bookings</h1>
                <p>Manage and view all your travel bookings in one place</p>
            </div>
            
            <div class="user-welcome">
                <div class="user-avatar">
                    <?= strtoupper(substr($user_name, 0, 1)) ?>
                </div>
                <div class="user-info">
                    <h4>Welcome, <?= htmlspecialchars($user_name) ?>!</h4>
                    <p><?= $bookings ? count($bookings) : 0 ?> total bookings</p>
                </div>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon upcoming-bg">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $upcoming_count ?></h3>
                    <p>Upcoming Trips</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon completed-bg">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $completed_count ?></h3>
                    <p>Completed Trips</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon cancelled-bg">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $cancelled_count ?></h3>
                    <p>Cancelled Trips</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon total-bg">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-content">
                    <h3>$<?= number_format($total_spent, 0) ?></h3>
                    <p>Total Spent</p>
                </div>
            </div>
        </div>
        
        <!-- Bookings Section -->
        <div class="bookings-section">
            <h2 class="section-title">All Bookings</h2>
            
            <!-- Filter Buttons -->
            <div class="bookings-filter">
                <button class="filter-btn active" data-filter="all">All Bookings</button>
                <button class="filter-btn" data-filter="upcoming">Upcoming</button>
                <button class="filter-btn" data-filter="completed">Completed</button>
                <button class="filter-btn" data-filter="cancelled">Cancelled</button>
            </div>
            
            <?php if (!$bookings || count($bookings) == 0): ?>
                <!-- No Bookings State -->
                <div class="no-bookings">
                    <div class="no-bookings-icon">
                        <i class="fas fa-suitcase"></i>
                    </div>
                    <h3>No Bookings Yet</h3>
                    <p>You haven't made any bookings yet. Start exploring our amazing travel packages and plan your next adventure!</p>
                    <a href="packages.php" class="btn-explore">
                        <i class="fas fa-search"></i> Explore Packages
                    </a>
                </div>
            <?php else: ?>
                <!-- Booking Cards -->
                <div class="booking-cards" id="bookingCards">
                    <?php foreach ($bookings as $b): 
                        // Determine status category for filtering
                        $status = strtolower($b['status']);
                        $end_date = new DateTime($b['date_end']);
                        $today = new DateTime();
                        
                        $status_class = 'status-upcoming';
                        $filter_class = 'upcoming';
                        
                        if ($status === 'cancelled') {
                            $status_class = 'status-cancelled';
                            $filter_class = 'cancelled';
                        } elseif ($end_date < $today) {
                            $status_class = 'status-completed';
                            $filter_class = 'completed';
                        }
                        
                        // Format dates
                        $date_start_formatted = date('M d, Y', strtotime($b['date_start']));
                        $date_end_formatted = date('M d, Y', strtotime($b['date_end']));
                        
                        // Calculate trip duration
                        $date1 = new DateTime($b['date_start']);
                        $date2 = new DateTime($b['date_end']);
                        $interval = $date1->diff($date2);
                        $duration = $interval->days + 1; // Include both start and end days
                        
                        // Calculate days until departure for refund info
                        $date_start_obj = new DateTime($b['date_start']);
                        $today_obj = new DateTime();
                        $interval_until = $today_obj->diff($date_start_obj);
                        $days_until = $interval_until->days;
                        $is_more_than_7_days = $days_until > 7;
                    ?>
                    <div class="booking-card" data-status="<?= $filter_class ?>">
                        <!-- Booking Image -->
                        <img src="<?= htmlspecialchars($b['image'] ?: 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80') ?>" 
                             alt="<?= htmlspecialchars($b['destination_title']) ?>" 
                             class="booking-image">
                        
                        <!-- Booking Content -->
                        <div class="booking-content">
                            <div class="booking-header">
                                <div>
                                    <h3 class="booking-title"><?= htmlspecialchars($b['destination_title']) ?></h3>
                                </div>
                                <span class="booking-status <?= $status_class ?>">
                                    <?= ucfirst($b['status']) ?>
                                </span>
                            </div>
                            
                            <div class="booking-dates">
                                <div class="date-item">
                                    <i class="fas fa-plane-departure"></i>
                                    <span>Depart: <?= $date_start_formatted ?></span>
                                </div>
                                <div class="date-item">
                                    <i class="fas fa-plane-arrival"></i>
                                    <span>Return: <?= $date_end_formatted ?></span>
                                </div>
                            </div>
                            
                            <div class="booking-details">
                                <div class="travelers-info">
                                    <i class="fas fa-user-friends"></i>
                                    <span><?= $b['travelers'] ?> Traveler<?= $b['travelers'] > 1 ? 's' : '' ?></span>
                                    <span>•</span>
                                    <i class="fas fa-clock"></i>
                                    <span><?= $duration ?> Day<?= $duration > 1 ? 's' : '' ?></span>
                                </div>
                                <div class="booking-price">
                                    <div class="price-label">Total Amount</div>
                                    <div class="price-amount">$<?= number_format($b['total'], 2) ?></div>
                                </div>
                            </div>
                            
                            <div class="booking-actions">
                                <a href="view_booking.php?id=<?= $b['id'] ?>" class="btn-action btn-details">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if ($status !== 'cancelled' && $filter_class === 'upcoming'): ?>
                                <button type="button" class="btn-action btn-cancel" data-bs-toggle="modal" data-bs-target="#cancelModal<?= $b['id'] ?>">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cancel Confirmation Modal for this booking -->
                    <?php if ($status !== 'cancelled' && $filter_class === 'upcoming'): ?>
                    <div class="modal fade" id="cancelModal<?= $b['id'] ?>" tabindex="-1" aria-labelledby="cancelModalLabel<?= $b['id'] ?>" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0">
                                <div class="modal-header border-0 bg-warning text-white">
                                    <h5 class="modal-title" id="cancelModalLabel<?= $b['id'] ?>">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Cancel Booking
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <div class="text-center mb-4">
                                        <div class="mb-3">
                                            <i class="fas fa-plane-slash fa-3x text-warning"></i>
                                        </div>
                                        <h4 class="fw-bold mb-3">Cancel Booking #<?= $b['id'] ?>?</h4>
                                        <p class="text-muted mb-4">
                                            Are you sure you want to cancel your booking for 
                                            <strong><?= htmlspecialchars($b['destination_title']) ?></strong>?
                                        </p>
                                        
                                        <!-- Refund Information -->
                                        <div class="alert alert-warning mb-4">
                                            <?php if ($is_more_than_7_days): ?>
                                            <p class="mb-0">
                                                <i class="fas fa-check-circle me-2"></i>
                                                You'll receive a <strong>100% refund</strong> ($<?= number_format($b['total'], 2) ?>) as cancellation is made 
                                                more than 7 days before departure.
                                            </p>
                                            <?php else: ?>
                                            <p class="mb-0">
                                                <i class="fas fa-info-circle me-2"></i>
                                                You'll receive an <strong>80% refund</strong> ($<?= number_format($b['total'] * 0.8, 2) ?>) as cancellation is made 
                                                within 7 days of departure.
                                            </p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Important Notes -->
                                        <div class="small text-muted">
                                            <p class="mb-2"><i class="fas fa-clock me-2"></i>Refunds take 5-7 business days</p>
                                            <p class="mb-0"><i class="fas fa-envelope me-2"></i>You'll receive an email confirmation</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer border-0">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                                        <i class="fas fa-arrow-left me-2"></i>Keep Booking
                                    </button>
                                    <a href="cancel_booking.php?id=<?= $b['id'] ?>" class="btn btn-warning" id="confirmCancel<?= $b['id'] ?>">
                                        <i class="fas fa-times me-2"></i>Yes, Cancel Booking
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- FOOTER (from homepage) -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="mb-3 brand-font">TravelGo</h4>
                    <p class="opacity-75">Making travel dreams a reality since 2010. Premium experiences at affordable prices.</p>
                    <div class="social-icons mt-4">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5 class="mb-3">Quick Links</h5>
                    <div class="footer-links">
                        <a href="index.php">Home</a>
                        <a href="destinations.php">Destinations</a>
                        <a href="packages.php">Packages</a>
                        <a href="about.php">About Us</a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="mb-3">Support</h5>
                    <div class="footer-links">
                        <a href="contact.php">Contact Us</a>
                        <a href="faq.php">FAQ</a>
                        <a href="privacy.php">Privacy Policy</a>
                        <a href="terms.php">Terms & Conditions</a>
                    </div>
                </div>
                
                <div class="col-lg-3 mb-4">
                    <h5 class="mb-3">Newsletter</h5>
                    <p class="opacity-75 mb-3">Subscribe for exclusive deals and travel tips.</p>
                    <div class="input-group">
                        <input type="email" class="form-control" placeholder="Your email">
                        <button class="btn btn-primary" type="button">Subscribe</button>
                    </div>
                </div>
            </div>
            
            <hr class="opacity-25 mt-4 mb-4">
            
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="opacity-75 mb-0">&copy; 2024 TravelGo. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="opacity-75 mb-0"><i class="fas fa-credit-card me-2"></i>Secure payments | <i class="fas fa-shield-alt ms-2 me-2"></i>Protected by SSL</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter bookings
        document.addEventListener('DOMContentLoaded', function() {
            const filterButtons = document.querySelectorAll('.filter-btn');
            const bookingCards = document.querySelectorAll('.booking-card');
            const loadingSpinner = document.getElementById('loadingSpinner');
            
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active class from all buttons
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    const filter = this.getAttribute('data-filter');
                    
                    // Show/hide cards based on filter
                    bookingCards.forEach(card => {
                        if (filter === 'all') {
                            card.style.display = 'block';
                        } else {
                            const status = card.getAttribute('data-status');
                            if (status === filter) {
                                card.style.display = 'block';
                            } else {
                                card.style.display = 'none';
                            }
                        }
                        
                        // Add fade animation
                        setTimeout(() => {
                            card.style.opacity = card.style.display === 'none' ? '0' : '1';
                        }, 10);
                    });
                });
            });
            
            // Add hover effect to booking cards
            bookingCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px)';
                    this.style.boxShadow = '0 20px 60px rgba(0, 0, 0, 0.15)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 8px 30px rgba(0, 0, 0, 0.08)';
                });
            });
            
            // Image hover effect
            const bookingImages = document.querySelectorAll('.booking-image');
            bookingImages.forEach(img => {
                img.parentElement.addEventListener('mouseenter', function() {
                    img.style.transform = 'scale(1.05)';
                });
                
                img.parentElement.addEventListener('mouseleave', function() {
                    img.style.transform = 'scale(1)';
                });
            });
            
            // Enhanced modal animation
            const cancelButtons = document.querySelectorAll('[data-bs-target^="#cancelModal"]');
            
            cancelButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const modalId = this.getAttribute('data-bs-target');
                    const modal = document.querySelector(modalId);
                    
                    // Add animation
                    const modalContent = modal.querySelector('.modal-content');
                    modalContent.style.transform = 'scale(0.9)';
                    modalContent.style.opacity = '0';
                    modalContent.style.transition = 'all 0.3s ease';
                    
                    // Trigger animation after modal is shown
                    setTimeout(() => {
                        modalContent.style.transform = 'scale(1)';
                        modalContent.style.opacity = '1';
                    }, 50);
                });
            });
            
            // Auto-dismiss notifications after 5 seconds
            const alerts = document.querySelectorAll('.notification-alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    if (alert.classList.contains('show')) {
                        const bsAlert = new bootstrap.Alert(alert);
                        bsAlert.close();
                    }
                }, 5000);
            });
            
            // Auto-hide modals when clicked outside
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                modal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        const bsModal = bootstrap.Modal.getInstance(this);
                        bsModal.hide();
                    }
                });
            });
            
            // Handle cancel confirmation with loading spinner
            const cancelLinks = document.querySelectorAll('a[id^="confirmCancel"]');
            cancelLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const cancelUrl = this.href;
                    
                    // Show loading spinner
                    loadingSpinner.style.display = 'flex';
                    
                    // Extract booking ID from URL
                    const urlParams = new URLSearchParams(new URL(cancelUrl).search);
                    const bookingId = urlParams.get('id');
                    
                    // Get modal instance and hide it
                    const modalElement = document.getElementById('cancelModal' + bookingId);
                    const modal = bootstrap.Modal.getInstance(modalElement);
                    if (modal) {
                        modal.hide();
                    }
                    
                    // Proceed with cancellation
                    setTimeout(() => {
                        window.location.href = cancelUrl;
                    }, 500);
                });
            });
            
            // Remove loading spinner when page is fully loaded
            window.addEventListener('load', function() {
                setTimeout(() => {
                    loadingSpinner.style.display = 'none';
                }, 300);
            });
            
            // Navbar scroll effect
            const navbar = document.querySelector('.navbar');
            window.addEventListener('scroll', function() {
                if (window.scrollY > 50) {
                    navbar.style.padding = '0.5rem 0';
                    navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.1)';
                } else {
                    navbar.style.padding = '1rem 0';
                    navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.08)';
                }
            });
        });
        
        // Function to confirm cancellation
        function confirmCancellation() {
            return confirm("Are you sure you want to cancel this booking? This action cannot be undone.");
        }
    </script>
</body>
</html>