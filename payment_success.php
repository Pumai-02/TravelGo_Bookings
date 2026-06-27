<?php
session_start();
require 'db.php';

if (!isset($_SESSION['payment_success'])) {
    header("Location: index.php");
    exit();
}

$p = $_SESSION['payment_success'];

// Clear after displaying
unset($_SESSION['payment_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed | TravelGo ✈️</title>
    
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
            --success: #38b2ac;
            --gradient-primary: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            --gradient-accent: linear-gradient(135deg, #f72585 0%, #b5179e 100%);
            --gradient-success: linear-gradient(135deg, #38b2ac 0%, #319795 100%);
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
            min-height: 100vh;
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

        /* SUCCESS CONTAINER */
        .success-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Success Header */
        .success-header {
            background: var(--gradient-success);
            border-radius: var(--border-radius-lg);
            padding: 60px 40px;
            margin-bottom: 40px;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .success-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .success-header::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .success-icon {
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 50%;
            margin: 0 auto 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
        }

        .success-icon i {
            font-size: 60px;
            color: var(--success);
        }

        .success-header h1 {
            font-size: 3rem;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        /* Confetti Animation */
        .confetti {
            position: absolute;
            width: 15px;
            height: 15px;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 50%;
            animation: confetti-fall 3s linear infinite;
        }

        @keyframes confetti-fall {
            0% {
                transform: translateY(-100px) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(500px) rotate(720deg);
                opacity: 0;
            }
        }

        /* Receipt Card */
        .receipt-card {
            background: white;
            border-radius: var(--border-radius-md);
            padding: 40px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 30px;
        }

        .receipt-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .booking-id {
            background: var(--gradient-accent);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .total-amount {
            font-size: 3rem;
            font-weight: 700;
            color: var(--success);
            text-align: center;
            margin: 20px 0;
        }

        /* Details Grid */
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .detail-card {
            background: #f8f9fa;
            border-radius: var(--border-radius-sm);
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .detail-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .detail-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 1.5rem;
        }

        /* Next Steps */
        .next-steps {
            background: var(--gradient-primary);
            color: white;
            border-radius: var(--border-radius-md);
            padding: 40px;
            margin: 40px 0;
        }

        .timeline {
            position: relative;
            padding-left: 40px;
            margin-top: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 3px;
            background: rgba(255, 255, 255, 0.3);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -40px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: white;
            border: 3px solid var(--success);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin: 40px 0;
        }

        .btn {
            padding: 15px 30px;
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
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.3);
        }

        .btn-outline {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.2);
        }

        /* Download Options */
        .download-options {
            background: white;
            border-radius: var(--border-radius-md);
            padding: 30px;
            margin-top: 30px;
            box-shadow: var(--shadow-md);
            text-align: center;
        }

        .download-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .download-btn {
            padding: 10px 20px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: white;
            color: #666;
            transition: all 0.3s;
        }

        .download-btn:hover {
            background: #f8f9fa;
            border-color: var(--primary);
            color: var(--primary);
        }

        /* Countdown */
        .countdown {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            text-align: center;
            margin: 20px 0;
        }

        /* FOOTER - Same as home page */
        .footer {
            background: var(--dark);
            color: white;
            padding: 4rem 0 2rem;
            margin-top: 50px;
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
            .success-header {
                padding: 40px 20px;
            }
            
            .success-header h1 {
                font-size: 2.2rem;
            }
            
            .receipt-card {
                padding: 25px 20px;
            }
            
            .total-amount {
                font-size: 2.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .details-grid {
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

<!-- SUCCESS CONTAINER -->
<div class="success-container">
    <!-- Success Header -->
    <div class="success-header">
        <!-- Confetti Animation -->
        <div class="confetti" style="left: 10%; animation-delay: 0s;"></div>
        <div class="confetti" style="left: 20%; animation-delay: 0.5s;"></div>
        <div class="confetti" style="left: 30%; animation-delay: 1s;"></div>
        <div class="confetti" style="left: 40%; animation-delay: 1.5s;"></div>
        <div class="confetti" style="left: 60%; animation-delay: 2s;"></div>
        <div class="confetti" style="left: 70%; animation-delay: 2.5s;"></div>
        <div class="confetti" style="left: 80%; animation-delay: 0.8s;"></div>
        <div class="confetti" style="left: 90%; animation-delay: 1.8s;"></div>
        
        <!-- Success Icon -->
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h1>Booking Confirmed!</h1>
        <p class="fs-5 mb-0 opacity-90">Your travel adventure is officially booked and confirmed</p>
    </div>

    <!-- Thank You Message -->
    <div class="text-center mb-5">
        <h2 class="mb-3">Thank You for Choosing TravelGo!</h2>
        <p class="text-muted fs-5">
            Your booking #<?= htmlspecialchars($p['booking_id']) ?> has been successfully processed. 
            A confirmation email has been sent to your registered email address.
        </p>
    </div>

    <!-- Receipt Card -->
    <div class="receipt-card">
        <div class="receipt-header">
            <div>
                <h3 class="mb-2">Booking Receipt</h3>
                <p class="text-muted mb-0"><?= date('F j, Y') ?></p>
            </div>
            <div class="booking-id">#<?= htmlspecialchars($p['booking_id']) ?></div>
        </div>
        
        <!-- Details Grid -->
        <div class="details-grid">
            <div class="detail-card">
                <div class="detail-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h5 class="mb-2">Destination</h5>
                <p class="mb-0 fw-bold"><?= htmlspecialchars($p['title']) ?></p>
            </div>
            
            <div class="detail-card">
                <div class="detail-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h5 class="mb-2">Travelers</h5>
                <p class="mb-0 fw-bold"><?= htmlspecialchars($p['travelers']) ?> person(s)</p>
            </div>
            
            <div class="detail-card">
                <div class="detail-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <h5 class="mb-2">Travel Dates</h5>
                <p class="mb-0 fw-bold">
                    <?= date('M d, Y', strtotime($p['date_start'])) ?> - 
                    <?= date('M d, Y', strtotime($p['date_end'])) ?>
                </p>
            </div>
            
            <div class="detail-card">
                <div class="detail-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <h5 class="mb-2">Payment Reference</h5>
                <p class="mb-0 fw-bold">#PAY-<?= str_pad($p['booking_id'], 6, '0', STR_PAD_LEFT) ?></p>
            </div>
        </div>
        
        <!-- Total Amount -->
        <div class="text-center border-top pt-4">
            <p class="text-muted mb-2">Total Amount Paid</p>
            <div class="total-amount">$<?= number_format($p['total'], 2) ?></div>
            <p class="text-success fw-bold mb-0">
                <i class="fas fa-check-circle me-2"></i>Payment Completed Successfully
            </p>
        </div>
    </div>

    <!-- Next Steps -->
    <div class="next-steps">
        <h3 class="mb-4">
            <i class="fas fa-road me-2"></i>What's Next?
        </h3>
        
        <div class="timeline">
            <div class="timeline-item">
                <h5 class="fw-bold mb-2">Confirmation Email</h5>
                <p class="mb-0 opacity-90">You'll receive a detailed itinerary within 24 hours</p>
            </div>
            
            <div class="timeline-item">
                <h5 class="fw-bold mb-2">Pre-Travel Preparation</h5>
                <p class="mb-0 opacity-90">Check visa requirements and travel advisories</p>
            </div>
            
            <div class="timeline-item">
                <h5 class="fw-bold mb-2">Departure Day</h5>
                <p class="mb-0 opacity-90">Arrive at the airport 3 hours before your flight</p>
            </div>
        </div>
        
        <div class="mt-4 p-3" style="background: rgba(255, 255, 255, 0.2); border-radius: 10px;">
            <div class="d-flex align-items-center">
                <i class="fas fa-envelope fa-2x me-3"></i>
                <div>
                    <h6 class="fw-bold mb-1">Need Assistance?</h6>
                    <p class="mb-0 opacity-90">Contact our support team at support@travelgo.com</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <a href="my_bookings.php" class="btn btn-primary btn-lg">
            <i class="fas fa-suitcase me-2"></i>View My Bookings
        </a>
        <a href="index.php" class="btn btn-outline btn-lg">
            <i class="fas fa-home me-2"></i>Back to Home
        </a>
        <a href="destinations.php" class="btn btn-outline btn-lg">
            <i class="fas fa-globe-americas me-2"></i>Book Another Trip
        </a>
    </div>

    <!-- Auto Redirect Countdown -->
    <div class="text-center mt-4">
        <p class="text-muted">
            <i class="fas fa-clock me-2"></i>
            You will be redirected to your bookings in <span id="countdown" class="fw-bold">10</span> seconds
        </p>
    </div>

    <!-- Download Options -->
    <div class="download-options">
        <h5 class="mb-3">
            <i class="fas fa-download me-2"></i>Download Your Booking Confirmation
        </h5>
        <div class="download-buttons">
            <button class="download-btn" onclick="window.print()">
                <i class="fas fa-print me-2"></i>Print Receipt
            </button>
            <button class="download-btn" id="savePdf">
                <i class="fas fa-file-pdf me-2"></i>Save as PDF
            </button>
            <button class="download-btn" id="emailCopy">
                <i class="fas fa-envelope me-2"></i>Email Copy
            </button>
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
    // Countdown timer for auto-redirect
    let countdown = 10;
    const countdownElement = document.getElementById('countdown');
    
    const countdownInterval = setInterval(() => {
        countdown--;
        countdownElement.textContent = countdown;
        
        if (countdown <= 0) {
            clearInterval(countdownInterval);
            window.location.href = 'my_bookings.php';
        }
    }, 1000);
    
    // Generate confetti
    function createConfetti() {
        for (let i = 0; i < 15; i++) {
            setTimeout(() => {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.animationDelay = Math.random() * 3 + 's';
                confetti.style.background = `hsl(${Math.random() * 360}, 100%, 65%)`;
                document.querySelector('.success-header').appendChild(confetti);
                
                // Remove after animation
                setTimeout(() => {
                    confetti.remove();
                }, 3000);
            }, i * 150);
        }
    }
    
    // Create initial confetti
    createConfetti();
    
    // Create more confetti every 5 seconds
    setInterval(createConfetti, 5000);
    
    // Save as PDF function
    document.getElementById('savePdf').addEventListener('click', function() {
        alert('PDF download feature would be implemented here. For now, please use the print function.');
    });
    
    // Email copy function
    document.getElementById('emailCopy').addEventListener('click', function() {
        alert('A copy of your booking confirmation will be emailed to you.');
    });
    
    // Print receipt function
    document.querySelector('.download-btn').addEventListener('click', function(e) {
        if (e.target.closest('.download-btn').innerText.includes('Print')) {
            window.print();
        }
    });
    
    // Add celebration sound (optional)
    function playCelebrationSound() {
        // This is a simple beep sound
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 523.25; // C5
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.5);
        } catch (e) {
            console.log('Audio context not supported');
        }
    }
    
    // Play celebration sound on page load
    window.addEventListener('load', function() {
        setTimeout(playCelebrationSound, 500);
    });
</script>
</body>
</html>