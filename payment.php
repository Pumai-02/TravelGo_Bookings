<?php
session_start();
require 'db.php';

// User must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Validate booking data
if (!isset($_SESSION['booking'])) {
    header("Location: destinations.php");
    exit();
}

$b = $_SESSION['booking']; // contains destination_id, total, title, date, travelers

// Process payment form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $method = $_POST['payment_method'] ?? 'Credit Card';
    $user_id = $_SESSION['user_id'];
    $destination_id = $b['destination_id'];
    $travelers = $b['travelers'];
    $total = $b['total'];
    $status = "confirmed";
    $start = $b['date_start'];
    $end = $b['date_end'];

    // 1️⃣ Insert booking
    $sql = "INSERT INTO bookings (user_id, destination_id, travelers, total, date_start, date_end, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiidsss", $user_id, $destination_id, $travelers, $total, $start, $end, $status);
    $stmt->execute();

    $booking_id = $stmt->insert_id; // NEW BOOKING ID

    // 2️⃣ Insert payment
    $sql2 = "INSERT INTO payments (booking_id, user_id, amount, method, status)
             VALUES (?, ?, ?, ?, 'completed')";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("iids", $booking_id, $user_id, $total, $method);
    $stmt2->execute();

    $payment_id = $stmt2->insert_id;

    // 3️⃣ Store summary for success page
    $_SESSION['payment_success'] = [
        'booking_id' => $booking_id,
        'payment_id' => $payment_id,
        'title' => $b['title'],
        'travelers' => $travelers,
        'date_start' => $start,
        'date_end' => $end,
        'total' => $total
    ];

    // Remove booking session
    unset($_SESSION['booking']);

    // Redirect to success page
    header("Location: payment_success.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Payment | TravelGo ✈️</title>
    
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

        /* PAYMENT CONTAINER */
        .payment-container {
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

        /* Payment Header */
        .payment-header {
            background: var(--gradient-primary);
            border-radius: var(--border-radius-md);
            padding: 40px;
            margin-bottom: 30px;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .payment-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .payment-header h1 {
            font-size: 2.8rem;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .payment-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        /* Payment Grid */
        .payment-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 992px) {
            .payment-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Summary Card */
        .summary-card {
            background: white;
            border-radius: var(--border-radius-md);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            height: 100%;
        }

        .summary-title {
            font-size: 1.5rem;
            margin-bottom: 25px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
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

        /* Payment Form Card */
        .payment-form-card {
            background: white;
            border-radius: var(--border-radius-md);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            height: 100%;
        }

        .form-title {
            font-size: 1.5rem;
            margin-bottom: 25px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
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

        .input-with-icon {
            position: relative;
        }

        .input-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
        }

        /* Payment Method Options */
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .payment-method-btn {
            background: #f8f9fa;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .payment-method-btn:hover {
            border-color: var(--primary);
            background: rgba(67, 97, 238, 0.05);
        }

        .payment-method-btn.active {
            background: var(--gradient-primary);
            color: white;
            border-color: var(--primary);
        }

        .payment-method-icon {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        /* Security Badge */
        .security-badge {
            background: linear-gradient(135deg, #38b2ac, #319795);
            color: white;
            border-radius: var(--border-radius-sm);
            padding: 15px 20px;
            margin: 25px 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* Pay Button */
        .pay-button {
            background: var(--gradient-primary);
            border: none;
            border-radius: 10px;
            padding: 18px 30px;
            font-weight: 600;
            font-size: 1.1rem;
            color: white;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .pay-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.4);
        }

        /* Alternative Payments */
        .alternative-payments {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e2e8f0;
        }

        .alternative-payments p {
            color: #666;
            margin-bottom: 15px;
        }

        .alt-payment-btns {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .alt-payment-btn {
            padding: 8px 20px;
            border: 1px solid #e2e8f0;
            border-radius: 50px;
            background: white;
            color: #666;
            transition: all 0.3s;
        }

        .alt-payment-btn:hover {
            background: #f8f9fa;
            border-color: var(--primary);
            color: var(--primary);
        }

        /* Step Indicator */
        .step-indicator {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 30px 0;
            flex-wrap: wrap;
            gap: 10px;
        }

        .step {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #adb5bd;
        }

        .step.active {
            color: var(--primary);
        }

        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .step.active .step-circle {
            background: var(--gradient-primary);
            color: white;
        }

        .step-line {
            width: 60px;
            height: 3px;
            background: #e9ecef;
        }

        .step.active + .step .step-line {
            background: var(--primary);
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
            .payment-header {
                padding: 30px 20px;
            }
            
            .payment-header h1 {
                font-size: 2.2rem;
            }
            
            .summary-card,
            .payment-form-card {
                padding: 25px 20px;
            }
            
            .step-indicator {
                flex-direction: column;
                gap: 15px;
            }
            
            .step-line {
                width: 3px;
                height: 40px;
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

<!-- PAYMENT CONTAINER -->
<div class="payment-container">
    <!-- Back Button -->
    <a href="book.php?id=<?= $b['destination_id'] ?>" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Booking
    </a>
    
    <!-- Payment Header -->
    <div class="payment-header">
        <h1>Secure Payment</h1>
        <p>Complete your booking with confidence - Your payment is encrypted and secure</p>
    </div>
    
    <!-- Payment Grid -->
    <div class="payment-grid">
        <!-- Booking Summary Card -->
        <div class="summary-card">
            <h3 class="summary-title">
                <i class="fas fa-receipt"></i>
                Booking Summary
            </h3>
            
            <div class="summary-item">
                <span class="summary-label">Destination:</span>
                <span class="summary-value"><?= htmlspecialchars($b['title']) ?></span>
            </div>
            
            <div class="summary-item">
                <span class="summary-label">Location:</span>
                <span class="summary-value"><?= htmlspecialchars($b['location'] ?? 'Various Locations') ?></span>
            </div>
            
            <div class="summary-item">
                <span class="summary-label">Travel Dates:</span>
                <span class="summary-value">
                    <?= date('M d, Y', strtotime($b['date_start'])) ?> - 
                    <?= date('M d, Y', strtotime($b['date_end'])) ?>
                </span>
            </div>
            
            <div class="summary-item">
                <span class="summary-label">Travelers:</span>
                <span class="summary-value"><?= htmlspecialchars($b['travelers']) ?> person(s)</span>
            </div>
            
            <hr style="border-color: #e2e8f0; margin: 20px 0;">
            
            <div class="summary-item">
                <span class="summary-label">Price per person:</span>
                <span class="summary-value">$<?= number_format($b['price'], 2) ?></span>
            </div>
            
            <div class="summary-item">
                <span class="summary-label">Subtotal:</span>
                <span class="summary-value">$<?= number_format($b['total'], 2) ?></span>
            </div>
            
            <div class="summary-item">
                <span class="summary-label">Tax & Fees:</span>
                <span class="summary-value">$0.00</span>
            </div>
            
            <hr style="border-color: #e2e8f0; margin: 20px 0;">
            
            <div class="summary-item">
                <span class="summary-label">Total Amount:</span>
                <span class="summary-value summary-total">$<?= number_format($b['total'], 2) ?></span>
            </div>
        </div>
        
        <!-- Payment Form Card -->
        <div class="payment-form-card">
            <h3 class="form-title">
                <i class="fas fa-credit-card"></i>
                Payment Details
            </h3>
            
            <form method="POST" id="paymentForm">
                <!-- Hidden payment method -->
                <input type="hidden" name="payment_method" id="paymentMethod" value="Credit Card">
                
                <!-- Payment Method Options -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-wallet"></i>
                        Select Payment Method
                    </label>
                    <div class="payment-methods">
                        <div class="payment-method-btn active" data-method="Credit Card">
                            <div class="payment-method-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <div>Credit Card</div>
                        </div>
                        <div class="payment-method-btn" data-method="Debit Card">
                            <div class="payment-method-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <div>Debit Card</div>
                        </div>
                        <div class="payment-method-btn" data-method="PayPal">
                            <div class="payment-method-icon">
                                <i class="fab fa-paypal"></i>
                            </div>
                            <div>PayPal</div>
                        </div>
                    </div>
                </div>
                
                <!-- Card Details -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-user"></i>
                        Cardholder Name
                    </label>
                    <div class="input-with-icon">
                        <input type="text" class="form-control" name="cardname" placeholder="John Doe" required>
                        <i class="fas fa-user input-icon"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-credit-card"></i>
                        Card Number
                    </label>
                    <div class="input-with-icon">
                        <input type="text" class="form-control" name="cardnumber" maxlength="19" 
                               placeholder="1234 5678 9012 3456" required>
                        <i class="fas fa-credit-card input-icon"></i>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-calendar"></i>
                                Expiry Date (MM/YY)
                            </label>
                            <div class="input-with-icon">
                                <input type="text" class="form-control" name="expiry" placeholder="12/30" required>
                                <i class="fas fa-calendar input-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-lock"></i>
                                CVV
                            </label>
                            <div class="input-with-icon">
                                <input type="text" class="form-control" maxlength="4" name="cvv" 
                                       placeholder="123" required>
                                <i class="fas fa-lock input-icon"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Security Badge -->
                <div class="security-badge">
                    <i class="fas fa-shield-alt fa-2x"></i>
                    <div>
                        <h5 class="mb-1">Secure Payment Guaranteed</h5>
                        <p class="mb-0">Your payment information is encrypted and secure.</p>
                    </div>
                </div>
                
                <!-- Pay Button -->
                <button type="submit" class="pay-button">
                    <i class="fas fa-lock"></i>
                    Pay Securely $<?= number_format($b['total'], 2) ?>
                </button>
            </form>
            
            <!-- Alternative Payments -->
            <div class="alternative-payments">
                <p>Or pay with</p>
                <div class="alt-payment-btns">
                    <button type="button" class="alt-payment-btn">
                        <i class="fab fa-cc-paypal me-2"></i>PayPal
                    </button>
                    <button type="button" class="alt-payment-btn">
                        <i class="fab fa-google-pay me-2"></i>Google Pay
                    </button>
                    <button type="button" class="alt-payment-btn">
                        <i class="fab fa-apple me-2"></i>Apple Pay
                    </button>
                </div>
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
    // Payment method selection
    document.querySelectorAll('.payment-method-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active class from all buttons
            document.querySelectorAll('.payment-method-btn').forEach(b => {
                b.classList.remove('active');
            });
            
            // Add active class to clicked button
            this.classList.add('active');
            
            // Update hidden input
            const method = this.getAttribute('data-method');
            document.getElementById('paymentMethod').value = method;
        });
    });
    
    // Format card number with spaces
    document.querySelector('input[name="cardnumber"]').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
        let formatted = value.replace(/(\d{4})/g, '$1 ').trim();
        e.target.value = formatted.substring(0, 19);
    });
    
    // Format expiry date
    document.querySelector('input[name="expiry"]').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length >= 2) {
            value = value.substring(0, 2) + '/' + value.substring(2, 4);
        }
        e.target.value = value.substring(0, 5);
    });
    
    // Only allow numbers for CVV
    document.querySelector('input[name="cvv"]').addEventListener('input', function(e) {
        e.target.value = e.target.value.replace(/\D/g, '');
    });
    
    // Form validation
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        const cardNumber = document.querySelector('input[name="cardnumber"]').value;
        const expiry = document.querySelector('input[name="expiry"]').value;
        const cvv = document.querySelector('input[name="cvv"]').value;
        
        // Basic validation
        if (cardNumber.replace(/\s/g, '').length < 16) {
            e.preventDefault();
            alert('Please enter a valid 16-digit card number');
            return false;
        }
        
        if (!/^\d{2}\/\d{2}$/.test(expiry)) {
            e.preventDefault();
            alert('Please enter a valid expiry date in MM/YY format');
            return false;
        }
        
        if (cvv.length < 3) {
            e.preventDefault();
            alert('Please enter a valid CVV (3-4 digits)');
            return false;
        }
        
        // Show loading state
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Processing...';
        submitBtn.disabled = true;
        
        // Re-enable button after 3 seconds (in case submission fails)
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 3000);
    });
</script>
</body>
</html>