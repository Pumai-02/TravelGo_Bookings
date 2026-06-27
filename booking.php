<?php
require 'db.php';
session_start();

// User must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Escape helper
function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// Destination ID
$id = (int) ($_GET['id'] ?? 0);

// Fetch destination
$stmt = $conn->prepare("SELECT * FROM destinations WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();

if (!$d) {
    header("Location: destinations.php");
    exit();
}

$error = "";

// Handle booking → redirect to payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $travelers = max(1, (int) $_POST['travelers']);
    $start     = $_POST['date_start'];
    $end       = $_POST['date_end'];

    if (!$start || !$end) {
        $error = "Please select travel dates.";
    } elseif ($end < $start) {
        $error = "End date cannot be before start date.";
    } else {

        // Booking totals
        $total = $d['price'] * $travelers;

        // Save booking data in session (payment will use this)
        $_SESSION['booking'] = [
            "user_id"       => $_SESSION['user_id'],
            "destination_id"=> $id,
            "title"         => $d['title'],
            "price"         => $d['price'],
            "travelers"     => $travelers,
            "total"         => $total,
            "date_start"    => $start,
            "date_end"      => $end,
            "image"         => $d['image'],
            "location"      => $d['location']
        ];

        // Redirect to payment page
        header("Location: payment.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?= e($d['title']) ?> | TravelGo ✈️</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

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
        }

        h1, h2, h3, h4, h5, .brand-font {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }

        /* NAVBAR - Same as home page */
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

        .nav-link:hover, .nav-link.active {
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

        /* MAIN CONTENT */
        .book-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Back Button */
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

        /* Destination Hero */
        .destination-hero {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }

        @media (max-width: 992px) {
            .destination-hero {
                grid-template-columns: 1fr;
            }
        }

        .destination-image {
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            height: 400px;
        }

        .destination-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .destination-image:hover img {
            transform: scale(1.05);
        }

        .destination-info {
            padding: 20px 0;
        }

        .destination-title {
            font-size: 2.8rem;
            margin-bottom: 10px;
            color: var(--dark);
            line-height: 1.2;
        }

        .destination-location {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .destination-location i {
            color: var(--primary);
        }

        .destination-price {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
        }

        .destination-price small {
            font-size: 1rem;
            color: #666;
            font-weight: 400;
        }

        .destination-description {
            color: #666;
            line-height: 1.7;
            margin-bottom: 25px;
            font-size: 1.05rem;
        }

        /* Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .feature-card {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius-md);
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(0,0,0,0.03);
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .feature-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.5rem;
            color: white;
        }

        .feature-card h4 {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .feature-card p {
            color: #666;
            font-size: 0.95rem;
            margin: 0;
        }

        /* Booking Form */
        .booking-form-container {
            background: white;
            border-radius: var(--border-radius-lg);
            padding: 40px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 40px;
        }

        .form-title {
            font-size: 1.8rem;
            margin-bottom: 30px;
            color: var(--dark);
            position: relative;
            padding-bottom: 15px;
        }

        .form-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--gradient-accent);
            border-radius: 3px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-label i {
            color: var(--primary);
        }

        .form-control {
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        /* Travelers Selector */
        .travelers-selector {
            display: flex;
            align-items: center;
            gap: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px 20px;
        }

        .travelers-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--gradient-primary);
            color: white;
            border: none;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .travelers-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .travelers-display {
            flex: 1;
            text-align: center;
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
        }

        /* Date Inputs */
        .date-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .date-inputs {
                grid-template-columns: 1fr;
            }
        }

        /* Price Summary */
        .price-summary {
            background: var(--gradient-primary);
            border-radius: var(--border-radius-md);
            padding: 30px;
            margin: 30px 0;
            text-align: center;
            color: white;
            box-shadow: var(--shadow-md);
        }

        .price-summary h4 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        .total-price {
            font-size: 3rem;
            font-weight: 700;
            margin: 10px 0;
        }

        .price-breakdown {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        @media (max-width: 576px) {
            .action-buttons {
                flex-direction: column;
            }
        }

        .btn {
            padding: 14px 28px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            flex: 2;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.3);
        }

        .btn-outline {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            flex: 1;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.2);
        }

        /* Error Alert */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-danger {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }

        /* Modal Styles */
        .modal-content {
            border-radius: var(--border-radius-md);
            border: none;
            box-shadow: var(--shadow-xl);
        }

        .modal-header {
            background: var(--gradient-primary);
            color: white;
            border-bottom: none;
            padding: 25px 30px;
            border-radius: var(--border-radius-md) var(--border-radius-md) 0 0;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .btn-close-white {
            filter: invert(1) grayscale(100%) brightness(200%);
        }

        .modal-body {
            padding: 30px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .summary-label {
            color: #666;
            font-weight: 500;
        }

        .summary-value {
            font-weight: 600;
            color: var(--dark);
        }

        .summary-total {
            font-size: 1.8rem;
            color: var(--primary);
            font-weight: 700;
        }

        .modal-footer {
            border-top: 1px solid #e2e8f0;
            padding: 20px 30px;
        }

        /* FOOTER - Same as home page */
        .footer {
            background: var(--dark);
            color: white;
            padding: 4rem 0 2rem;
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

        /* Responsive */
        @media (max-width: 768px) {
            .book-container {
                padding: 20px 15px;
            }

            .destination-title {
                font-size: 2.2rem;
            }

            .destination-price {
                font-size: 2rem;
            }

            .booking-form-container {
                padding: 25px;
            }

            .total-price {
                font-size: 2.5rem;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<!-- NAVBAR - Same as home page -->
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
                        $pic = $_SESSION['profile_pic'] ?? "";
                        $uploadPath = "uploads/profile_pics/" . $pic;
                        $defaultImage = "assets/default_user.png";
                        $profileImage = (!empty($pic) && file_exists($uploadPath))
                                        ? $uploadPath
                                        : $defaultImage;
                    ?>
                    
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                            <img src="<?= htmlspecialchars($profileImage) ?>" 
                                 class="rounded-circle me-2" 
                                 width="40" height="40">
                            <span class="d-none d-md-inline">Hi, 
                                <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>
                            </span>
                        </a>
                        
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="user/user_profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="my_bookings.php"><i class="fas fa-suitcase me-2"></i>My Bookings</a></li>
                            <li><a class="dropdown-item" href="my_payments.php"><i class="fas fa-credit-card me-2"></i>My Payments</a></li>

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

<!-- MAIN CONTENT -->
<div class="book-container">
    <!-- Back Button -->
    <a href="destinations.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Destinations
    </a>
    
    <!-- Destination Hero -->
    <div class="destination-hero">
        <div class="destination-image">
            <?php if (!empty($d['image'])): ?>
                <img src="<?= e($d['image']) ?>" alt="<?= e($d['title']) ?>">
            <?php else: ?>
                <div style="width: 100%; height: 100%; background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                    <i class="fas fa-globe-americas"></i>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="destination-info">
            <h1 class="destination-title"><?= e($d['title']) ?></h1>
            
            <div class="destination-location">
                <i class="fas fa-map-marker-alt"></i>
                <span><?= e($d['location'] ?? 'Various Locations') ?></span>
            </div>
            
            <div class="destination-price">
                $<?= e($d['price']) ?>
                <small>per person</small>
            </div>
            
            <?php if (!empty($d['description'])): ?>
                <p class="destination-description">
                    <?= e($d['description']) ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Features Grid -->
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h4>Flexible Dates</h4>
            <p>Choose your preferred travel dates</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h4>Secure Booking</h4>
            <p>SSL encrypted payment process</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fas fa-headset"></i>
            </div>
            <h4>24/7 Support</h4>
            <p>Dedicated customer support team</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fas fa-undo"></i>
            </div>
            <h4>Easy Cancellation</h4>
            <p>Free cancellation within 24 hours</p>
        </div>
    </div>
    
    <!-- Error Alert -->
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>
    
    <!-- Booking Form -->
    <div class="booking-form-container">
        <h2 class="form-title">Book Your Trip</h2>
        
        <form method="POST" id="bookingForm">
            <!-- Travelers -->
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-users"></i>
                    Number of Travelers
                </label>
                <div class="travelers-selector">
                    <button type="button" class="travelers-btn" id="decreaseTravelers">
                        <i class="fas fa-minus"></i>
                    </button>
                    <div class="travelers-display" id="travelersDisplay">1</div>
                    <button type="button" class="travelers-btn" id="increaseTravelers">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                <input type="hidden" name="travelers" id="travelersInput" value="1" required>
            </div>
            
            <!-- Dates -->
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-calendar-alt"></i>
                    Travel Dates
                </label>
                <div class="date-inputs">
                    <div>
                        <label class="form-label">Start Date</label>
                        <input type="date" name="date_start" class="form-control" 
                               id="dateStart" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div>
                        <label class="form-label">End Date</label>
                        <input type="date" name="date_end" class="form-control" 
                               id="dateEnd" min="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
            </div>
            
            <!-- Price Summary -->
            <div class="price-summary">
                <h4>Total Price</h4>
                <div class="total-price" id="totalPrice">$<?= e($d['price']) ?></div>
                <div class="price-breakdown" id="priceBreakdown">
                    1 traveler × $<?= e($d['price']) ?>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="destinations.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Cancel
                </a>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#summaryModal">
                    <i class="fas fa-check-circle"></i> Review & Book
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Booking Summary Modal -->
<div class="modal fade" id="summaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-file-alt me-2"></i>
                    Booking Summary
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body">
                <!-- Destination Summary -->
                <div class="summary-item">
                    <span class="summary-label">Destination:</span>
                    <span class="summary-value"><?= e($d['title']) ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Location:</span>
                    <span class="summary-value"><?= e($d['location'] ?? 'N/A') ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Price per person:</span>
                    <span class="summary-value">$<?= e($d['price']) ?></span>
                </div>
                
                <hr style="border-color: #e2e8f0; margin: 1.5rem 0;">
                
                <!-- Booking Details -->
                <div class="summary-item">
                    <span class="summary-label">Travelers:</span>
                    <span class="summary-value" id="summaryTravelers">1</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Start Date:</span>
                    <span class="summary-value" id="summaryStart">Not selected</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">End Date:</span>
                    <span class="summary-value" id="summaryEnd">Not selected</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Duration:</span>
                    <span class="summary-value" id="summaryDuration">-</span>
                </div>
                
                <hr style="border-color: #e2e8f0; margin: 1.5rem 0;">
                
                <!-- Total Price -->
                <div class="summary-item">
                    <span class="summary-label">Total Price:</span>
                    <span class="summary-value summary-total" id="summaryTotal">$<?= e($d['price']) ?></span>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">
                    <i class="fas fa-edit me-2"></i> Edit Details
                </button>
                <button type="submit" form="bookingForm" class="btn btn-primary">
                    <i class="fas fa-credit-card me-2"></i> Proceed to Payment
                </button>
            </div>
        </div>
    </div>
</div>

<!-- FOOTER - Same as home page -->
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
                <p class="opacity-75 mb-0">
                    <i class="fas fa-credit-card me-2"></i>Secure payments | 
                    <i class="fas fa-shield-alt ms-2 me-2"></i>Protected by SSL
                </p>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Configuration
    const pricePerPerson = <?= $d['price'] ?>;
    let travelers = 1;
    
    // Elements
    const travelersDisplay = document.getElementById('travelersDisplay');
    const travelersInput = document.getElementById('travelersInput');
    const totalPriceElement = document.getElementById('totalPrice');
    const priceBreakdown = document.getElementById('priceBreakdown');
    
    const summaryTravelers = document.getElementById('summaryTravelers');
    const summaryStart = document.getElementById('summaryStart');
    const summaryEnd = document.getElementById('summaryEnd');
    const summaryDuration = document.getElementById('summaryDuration');
    const summaryTotal = document.getElementById('summaryTotal');
    
    const dateStart = document.getElementById('dateStart');
    const dateEnd = document.getElementById('dateEnd');
    
    // Set default dates
    const today = new Date();
    const nextWeek = new Date(today);
    nextWeek.setDate(today.getDate() + 7);
    
    if (!dateStart.value) {
        dateStart.valueAsDate = nextWeek;
    }
    
    if (!dateEnd.value) {
        const defaultEnd = new Date(nextWeek);
        defaultEnd.setDate(defaultEnd.getDate() + 3);
        dateEnd.valueAsDate = defaultEnd;
    }
    
    // Travelers Controls
    document.getElementById('increaseTravelers').addEventListener('click', () => {
        travelers = Math.min(20, travelers + 1);
        updateBooking();
    });
    
    document.getElementById('decreaseTravelers').addEventListener('click', () => {
        travelers = Math.max(1, travelers - 1);
        updateBooking();
    });
    
    // Update booking details
    function updateBooking() {
        // Update display
        travelersDisplay.textContent = travelers;
        travelersInput.value = travelers;
        
        // Calculate total
        const total = travelers * pricePerPerson;
        totalPriceElement.textContent = '$' + total.toLocaleString();
        
        // Update breakdown
        priceBreakdown.textContent = `${travelers} traveler${travelers > 1 ? 's' : ''} × $${pricePerPerson.toLocaleString()}`;
        
        // Update modal summary
        updateSummaryModal();
    }
    
    // Calculate duration between dates
    function calculateDuration(start, end) {
        if (!start || !end) return 0;
        
        const startDate = new Date(start);
        const endDate = new Date(end);
        const diffTime = Math.abs(endDate - startDate);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        return diffDays;
    }
    
    // Format date for display
    function formatDate(dateString) {
        if (!dateString) return 'Not selected';
        
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return new Date(dateString).toLocaleDateString('en-US', options);
    }
    
    // Update summary modal
    function updateSummaryModal() {
        const total = travelers * pricePerPerson;
        const startDate = dateStart.value;
        const endDate = dateEnd.value;
        const duration = calculateDuration(startDate, endDate);
        
        summaryTravelers.textContent = travelers;
        summaryStart.textContent = formatDate(startDate);
        summaryEnd.textContent = formatDate(endDate);
        summaryDuration.textContent = duration > 0 ? `${duration} days` : '-';
        summaryTotal.textContent = '$' + total.toLocaleString();
    }
    
    // Event listeners for date changes
    dateStart.addEventListener('change', updateSummaryModal);
    dateEnd.addEventListener('change', updateSummaryModal);
    
    // Initialize
    updateBooking();
    
    // Update modal when it opens
    document.getElementById('summaryModal').addEventListener('show.bs.modal', updateSummaryModal);
    
    // Set minimum end date based on start date
    dateStart.addEventListener('change', function() {
        const minDate = new Date(this.value);
        minDate.setDate(minDate.getDate() + 1);
        dateEnd.min = minDate.toISOString().split('T')[0];
        
        if (dateEnd.value && new Date(dateEnd.value) < minDate) {
            dateEnd.value = minDate.toISOString().split('T')[0];
        }
    });
    
    // Validate end date
    dateEnd.addEventListener('change', function() {
        if (dateStart.value && this.value < dateStart.value) {
            alert('End date cannot be before start date');
            const minDate = new Date(dateStart.value);
            minDate.setDate(minDate.getDate() + 1);
            this.value = minDate.toISOString().split('T')[0];
        }
    });
</script>
</body>
</html>