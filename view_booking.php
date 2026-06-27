<?php
require 'db.php';
session_start();

// User must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = (int) ($_GET['id'] ?? 0);

// 1️⃣ Fetch booking + destination
$sql = "
SELECT b.*, d.title AS destination_title, d.image AS destination_image, d.description AS destination_description
FROM bookings b
JOIN destinations d ON b.destination_id = d.id
WHERE b.id = ? AND b.user_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

// Redirect if booking not found or not owned by user
if (!$booking) {
    header("Location: my_bookings.php");
    exit();
}

// 2️⃣ Fetch payment details
$sql2 = "SELECT * FROM payments WHERE booking_id = ?";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $booking_id);
$stmt2->execute();
$payment = $stmt2->get_result()->fetch_assoc();

// Calculate trip duration
$date_start = new DateTime($booking['date_start']);
$date_end = new DateTime($booking['date_end']);
$duration = $date_start->diff($date_end)->days + 1;

// Format dates nicely
$formatted_start = date('F d, Y', strtotime($booking['date_start']));
$formatted_end = date('F d, Y', strtotime($booking['date_end']));
$booking_date = date('F d, Y \a\t h:i A', strtotime($booking['created_at']));

// Function to escape output
function e($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details - TravelGo</title>
    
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

        /* NAVBAR (from homepage) */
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

        /* PROFILE DROPDOWN (from homepage) */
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

        .booking-details-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
            margin-top: 20px;
            flex: 1;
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
        
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .booking-title h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .booking-title p {
            color: #718096;
            font-size: 1.1rem;
        }
        
        .booking-badge {
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }
        
        .status-confirmed {
            background: linear-gradient(135deg, #d1fae5, #10b981);
            color: white;
        }
        
        .status-pending {
            background: linear-gradient(135deg, #fef3c7, #f59e0b);
            color: white;
        }
        
        .status-cancelled {
            background: linear-gradient(135deg, #fee2e2, #ef4444);
            color: white;
        }
        
        .status-completed {
            background: linear-gradient(135deg, #e0f2fe, #3b82f6);
            color: white;
        }
        
        .booking-content {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 40px;
        }
        
        @media (max-width: 992px) {
            .booking-content {
                grid-template-columns: 1fr;
            }
        }
        
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 40px;
        }
        
        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        .booking-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(0,0,0,0.03);
        }
        
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 25px;
            color: var(--dark);
            position: relative;
            padding-bottom: 10px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--gradient-accent);
            border-radius: 3px;
        }
        
        .destination-image {
            width: 100%;
            height: 350px;
            object-fit: cover;
            border-radius: 15px;
            margin-bottom: 25px;
            transition: transform 0.5s;
        }
        
        .destination-image:hover {
            transform: scale(1.02);
        }
        
        .destination-description {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #718096;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 10px;
            transition: transform 0.3s;
        }
        
        .info-item:hover {
            transform: translateY(-5px);
        }
        
        .info-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: white;
            font-size: 1.2rem;
        }
        
        .info-content h4 {
            font-size: 0.9rem;
            margin-bottom: 5px;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .info-content p {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
            margin-top: 20px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--gradient-primary);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 25px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -26px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--primary);
            border: 3px solid white;
            box-shadow: 0 0 0 3px var(--primary);
        }
        
        .timeline-date {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .timeline-content {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
        }
        
        .payment-details {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border-radius: 15px;
            padding: 25px;
            border: 2px solid var(--primary);
        }
        
        .payment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        
        .payment-item:last-child {
            border-bottom: none;
        }
        
        .payment-label {
            color: #718096;
            font-weight: 500;
        }
        
        .payment-value {
            font-weight: 600;
            color: var(--dark);
        }
        
        .payment-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0 0;
            margin-top: 20px;
            border-top: 2px solid #e2e8f0;
        }
        
        .total-label {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        .total-amount {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .booking-actions {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .btn-action {
            padding: 15px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary-action {
            background: var(--gradient-primary);
            color: white;
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }
        
        .btn-primary-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(67, 97, 238, 0.4);
            color: white;
        }
        
        .btn-secondary-action {
            background-color: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .btn-secondary-action:hover {
            background-color: #f8f9fa;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            color: var(--primary);
        }
        
        .btn-danger-action {
            background-color: white;
            color: #ef4444;
            border: 2px solid #ef4444;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .btn-danger-action:hover {
            background-color: #ef4444;
            color: white;
            transform: translateY(-3px);
        }
        
        .important-info {
            background: linear-gradient(135deg, #fff7ed, #fed7aa);
            border-radius: 15px;
            padding: 25px;
            border-left: 5px solid #ff9e00;
        }
        
        .important-info h4 {
            color: #ff9e00;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .important-info ul {
            padding-left: 20px;
            margin-bottom: 0;
        }
        
        .important-info li {
            margin-bottom: 10px;
            color: #718096;
        }
        
        .important-info li:last-child {
            margin-bottom: 0;
        }
        
        .contact-support {
            text-align: center;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 15px;
            margin-top: 30px;
        }
        
        .contact-support h4 {
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .contact-support p {
            color: #718096;
            margin-bottom: 15px;
        }
        
        .btn-support {
            background: linear-gradient(to right, #ff9e00, #ff7b00);
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-support:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 158, 0, 0.3);
        }
        
        .confirmation-badge {
            background-color: #e6f7f5;
            color: #38b2ac;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            margin-top: 15px;
        }
        
        .confirmation-badge i {
            margin-right: 8px;
        }
        
        .no-payment {
            text-align: center;
            padding: 30px;
            background-color: #f8f9fa;
            border-radius: 15px;
            border: 2px dashed #e2e8f0;
        }
        
        .no-payment-icon {
            width: 80px;
            height: 80px;
            background-color: #e0f2fe;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 35px;
            color: var(--primary);
        }
        
        .no-payment h4 {
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .no-payment p {
            color: #718096;
            margin-bottom: 20px;
        }
        
        .qr-code {
            width: 150px;
            height: 150px;
            background-color: #f8f9fa;
            border-radius: 10px;
            margin: 20px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e2e8f0;
        }
        
        .qr-code span {
            color: #718096;
            font-size: 0.8rem;
        }
        
        @media print {
            .btn-action, .back-btn, .navbar, .footer {
                display: none !important;
            }
            
            body {
                background: white !important;
            }
            
            .booking-card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
        }
        
        @media (max-width: 576px) {
            .booking-title h1 {
                font-size: 2rem;
            }
            
            .booking-card {
                padding: 20px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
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
    </style>
</head>

<body>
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
    
    <div class="booking-details-container">
        <!-- Back Button -->
        <a href="my_bookings.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to My Bookings
        </a>
        
        <!-- Booking Header -->
        <div class="booking-header">
            <div class="booking-title">
                <h1>Booking Details</h1>
                <p>Booking ID: #<?= str_pad($booking['id'], 6, '0', STR_PAD_LEFT) ?></p>
            </div>
            <span class="booking-badge status-<?= strtolower($booking['status']) ?>">
                <?= $booking['status'] ?>
            </span>
        </div>
        
        <!-- Main Content -->
        <div class="booking-content">
            <!-- Left Column: Main Content -->
            <div class="main-content">
                <!-- Destination Information -->
                <div class="booking-card">
                    <h2 class="section-title">Destination</h2>
                    <img src="<?= e($booking['destination_image'] ?: 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80') ?>" 
                         alt="<?= e($booking['destination_title']) ?>" 
                         class="destination-image">
                    <h3 class="mb-3"><?= e($booking['destination_title']) ?></h3>
                    <div class="destination-description">
                        <?= nl2br(e($booking['destination_description'])) ?>
                    </div>
                </div>
                
                <!-- Trip Information -->
                <div class="booking-card">
                    <h2 class="section-title">Trip Information</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="info-content">
                                <h4>Booking Date</h4>
                                <p><?= $booking_date ?></p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-user-friends"></i>
                            </div>
                            <div class="info-content">
                                <h4>Travelers</h4>
                                <p><?= $booking['travelers'] ?> Person<?= $booking['travelers'] > 1 ? 's' : '' ?></p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="info-content">
                                <h4>Trip Duration</h4>
                                <p><?= $duration ?> Day<?= $duration > 1 ? 's' : '' ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Trip Timeline -->
                    <div class="timeline mt-4">
                        <div class="timeline-item">
                            <div class="timeline-date"><?= $formatted_start ?></div>
                            <div class="timeline-content">
                                <strong>Departure</strong>
                                <p>Your journey begins from your selected departure location</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item">
                            <div class="timeline-date"><?= $formatted_end ?></div>
                            <div class="timeline-content">
                                <strong>Return</strong>
                                <p>End of your travel adventure</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Sidebar -->
            <div class="sidebar">
                <!-- Payment Details -->
                <div class="booking-card">
                    <h2 class="section-title">Payment Details</h2>
                    
                    <?php if ($payment): ?>
                        <div class="payment-details">
                            <div class="payment-item">
                                <span class="payment-label">Payment ID</span>
                                <span class="payment-value">#<?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?></span>
                            </div>
                            <div class="payment-item">
                                <span class="payment-label">Amount Paid</span>
                                <span class="payment-value">$<?= number_format($payment['amount'], 2) ?></span>
                            </div>
                            <div class="payment-item">
                                <span class="payment-label">Payment Method</span>
                                <span class="payment-value"><?= e($payment['method']) ?></span>
                            </div>
                            <div class="payment-item">
                                <span class="payment-label">Payment Date</span>
                                <span class="payment-value"><?= date('F d, Y', strtotime($payment['created_at'])) ?></span>
                            </div>
                            <div class="payment-item">
                                <span class="payment-label">Payment Status</span>
                                <span class="payment-value">
                                    <?php if ($payment['status'] == "Paid"): ?>
                                        <span class="badge bg-success">Paid</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?= $payment['status'] ?></span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="payment-total">
                                <span class="total-label">Total Amount</span>
                                <span class="total-amount">$<?= number_format($booking['total'], 2) ?></span>
                            </div>
                        </div>
                        
                        <div class="confirmation-badge">
                            <i class="fas fa-shield-alt"></i> Payment Secured with SSL Encryption
                        </div>
                    <?php else: ?>
                        <div class="no-payment">
                            <div class="no-payment-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <h4>No Payment Found</h4>
                            <p>Payment information for this booking is not available.</p>
                            <a href="#" class="btn btn-outline-primary">
                                <i class="fas fa-credit-card me-2"></i> Make Payment
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Booking Actions -->
                <div class="booking-actions">
                    <a href="#" class="btn-action btn-primary-action" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Booking Details
                    </a>
                </div>
                
                <!-- Important Information -->
                <div class="important-info">
                    <h4><i class="fas fa-exclamation-circle"></i> Important Information</h4>
                    <ul>
                        <li>Please carry a printed copy of this booking confirmation</li>
                        <li>Check-in time at hotels is typically 2:00 PM</li>
                        <li>Valid government ID required at all checkpoints</li>
                        <li>Cancellation policy: Free cancellation up to 48 hours before departure</li>
                        <li>Contact us for any special requirements or assistance</li>
                    </ul>
                </div>
                
                <!-- Contact Support -->
                <div class="contact-support">
                    <h4><i class="fas fa-headset me-2"></i>Need Help?</h4>
                    <p>Our customer support team is available 24/7 to assist you with any questions or concerns about your booking.</p>
                    <a href="contact.php" class="btn-support">
                        <i class="fas fa-comments me-2"></i> Contact Support
                    </a>
                </div>
            </div>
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
                    <p class="opacity-75 mb-0">&copy; 2024 TravelGo. All rights reserved. | Booking ID: #<?= str_pad($booking['id'], 6, '0', STR_PAD_LEFT) ?></p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="opacity-75 mb-0"><i class="fas fa-credit-card me-2"></i>Secure payments | <i class="fas fa-shield-alt ms-2 me-2"></i>Protected by SSL</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add animation to timeline items
        document.addEventListener('DOMContentLoaded', function() {
            const timelineItems = document.querySelectorAll('.timeline-item');
            timelineItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    item.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    item.style.opacity = '1';
                    item.style.transform = 'translateX(0)';
                }, 200 * index);
            });
            
            // Add hover effect to info items
            const infoItems = document.querySelectorAll('.info-item');
            infoItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 10px 20px rgba(0,0,0,0.1)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                });
            });
            
            // Print functionality
            const printBtn = document.querySelector('.btn-primary-action');
            if (printBtn) {
                printBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.print();
                });
            }
            
            // Confirmation for cancel action
            const cancelBtn = document.querySelector('.btn-danger-action');
            if (cancelBtn) {
                cancelBtn.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to cancel this booking? This action cannot be undone.')) {
                        e.preventDefault();
                    }
                });
            }
            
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
        
        // Generate simple QR code placeholder
        function generateQRCode() {
            const qrContainer = document.querySelector('.qr-code span');
            const bookingId = '<?= $booking["id"] ?>';
            const userId = '<?= $user_id ?>';
            const qrData = `TRAVELGO-BOOKING-${bookingId}-${userId}`;
            
            // Simple text representation for demo
            if (qrContainer) {
                qrContainer.textContent = qrData.substring(0, 10) + '...';
            }
        }
        
        // Initialize QR code
        generateQRCode();
    </script>
</body>
</html>