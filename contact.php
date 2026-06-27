<?php
require 'db.php';
session_start();

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Basic validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        // Save to database
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, status) VALUES (?, ?, ?, ?, 'new')");
        $stmt->bind_param("ssss", $name, $email, $subject, $message);
        
        if ($stmt->execute()) {
            $success_message = "Thank you for your message! We'll get back to you within 24-48 hours.";
            
            // Clear form
            $_POST = [];
        } else {
            $error_message = "Something went wrong. Please try again.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | TravelGo ✈️ | We're Here to Help</title>
    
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

        /* CONTACT HERO */
        .contact-hero {
            position: relative;
            min-height: 50vh;
            display: flex;
            align-items: center;
            overflow: hidden;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.5)), 
                        url('https://images.unsplash.com/photo-1488646953014-85cb44e25828?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80') center/cover no-repeat;
           
            margin-bottom: 5rem;
        }

        .contact-hero-content {
            position: relative;
            z-index: 2;
            color: white;
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
        }

        .contact-hero-title {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .contact-hero-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            line-height: 1.6;
        }

        /* SECTION STYLES */
        section {
            padding: 5rem 0;
        }

        .section-title {
            position: relative;
            margin-bottom: 3rem;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 80px;
            height: 4px;
            background: var(--gradient-accent);
            border-radius: 2px;
        }

        /* CONTACT CARDS */
        .contact-card {
            background: white;
            border-radius: var(--border-radius-md);
            padding: 3rem 2rem;
            box-shadow: var(--shadow-md);
            text-align: center;
            height: 100%;
            transition: transform 0.3s ease;
            border-top: 5px solid var(--primary);
        }

        .contact-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }

        .contact-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin: 0 auto 1.5rem;
        }

        .contact-info h4 {
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .contact-info p {
            color: #666;
            margin-bottom: 0.5rem;
        }

        .contact-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .contact-link:hover {
            color: var(--secondary);
            text-decoration: underline;
        }

        /* CONTACT FORM */
        .contact-form-container {
            background: white;
            border-radius: var(--border-radius-md);
            padding: 4rem;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .contact-form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--gradient-primary);
        }

        .form-control, .form-select {
            padding: 0.8rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        /* BUTTONS */
        .btn-primary {
            background: var(--gradient-primary);
            border: none;
            border-radius: 50px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.3);
        }

        .btn-outline-primary {
            border-radius: 50px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            border-width: 2px;
            transition: all 0.3s ease;
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.2);
        }

        /* FAQ SECTION */
        .faq-card {
            background: white;
            border-radius: var(--border-radius-sm);
            padding: 2rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .faq-card:hover {
            border-left-color: var(--primary);
            box-shadow: var(--shadow-md);
        }

        .faq-question {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .faq-answer {
            color: #666;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }

        .faq-card.active .faq-answer {
            max-height: 500px;
            margin-top: 1rem;
        }

        .faq-toggle {
            transition: transform 0.3s ease;
        }

        .faq-card.active .faq-toggle {
            transform: rotate(180deg);
        }

        /* MAP SECTION */
        .map-container {
            border-radius: var(--border-radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            height: 400px;
        }

        .map-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            padding: 2rem;
        }

        /* MESSAGES */
        .alert-success {
            background: linear-gradient(135deg, #38b2ac, #319795);
            color: white;
            border: none;
            border-radius: var(--border-radius-sm);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .alert-danger {
            background: linear-gradient(135deg, #f56565, #e53e3e);
            color: white;
            border: none;
            border-radius: var(--border-radius-sm);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        /* OFFICE INFO */
        .office-card {
            background: white;
            border-radius: var(--border-radius-md);
            padding: 2.5rem;
            box-shadow: var(--shadow-md);
            height: 100%;
            transition: transform 0.3s ease;
        }

        .office-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .office-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .office-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-right: 1rem;
        }

        /* RESPONSE TIME */
        .response-time {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border-radius: var(--border-radius-md);
            padding: 2rem;
            text-align: center;
            border: 2px solid #bae6fd;
        }

        .response-icon {
            width: 60px;
            height: 60px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin: 0 auto 1rem;
        }

        /* FOOTER */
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

        /* ANIMATIONS */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeUp 0.8s ease-out;
        }

        .scroll-animate {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .scroll-animate.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .contact-hero-title {
                font-size: 2.5rem;
            }
            
            .contact-form-container {
                padding: 2rem;
            }
            
            .contact-card {
                padding: 2rem 1rem;
            }
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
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
                <li class="nav-item"><a class="nav-link active" href="contact.php">Contact</a></li>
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

<!-- CONTACT HERO -->
<section class="contact-hero">
    <div class="container">
        <div class="contact-hero-content fade-in">
            <h1 class="contact-hero-title">Get in Touch</h1>
            <p class="contact-hero-subtitle">We're here to help you plan your perfect journey. Reach out to us with any questions or concerns - our travel experts are ready to assist you.</p>
            <div class="mt-4">
                <a href="#contact-form" class="btn btn-light btn-lg me-3"><i class="fas fa-envelope me-2"></i>Send Message</a>
                <a href="#contact-info" class="btn btn-outline-light btn-lg"><i class="fas fa-phone me-2"></i>Contact Info</a>
            </div>
        </div>
    </div>
</section>

<!-- CONTACT INFO CARDS -->
<section id="contact-info" class="container">
    <div class="row g-4">
        <div class="col-md-4 scroll-animate">
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="contact-info">
                    <h4>Visit Our Office</h4>
                    <p>123 Travel Street, Suite 100</p>
                    <p>New York, NY 10001</p>
                    <p>United States</p>
                    <a href="#map" class="contact-link">Get Directions <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <div class="contact-info">
                    <h4>Call Us</h4>
                    <p>+1 (555) 123-4567</p>
                    <p>+1 (555) 987-6543</p>
                    <p class="text-muted">Mon-Fri: 9AM-6PM EST</p>
                    <a href="tel:+15551234567" class="contact-link">Call Now <i class="fas fa-phone ms-1"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="contact-info">
                    <h4>Email Us</h4>
                    <p>info@travelgo.com</p>
                    <p>support@travelgo.com</p>
                    <p class="text-muted">24/7 Support Available</p>
                    <a href="mailto:info@travelgo.com" class="contact-link">Send Email <i class="fas fa-paper-plane ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CONTACT FORM SECTION -->
<section class="container">
    <div class="row align-items-center">
        <div class="col-lg-6 mb-5 mb-lg-0 scroll-animate">
            <div class="contact-form-container">
                <h2 class="section-title mb-4">Send Us a Message</h2>
                
                <?php if ($success_message): ?>
                    <div class="alert alert-success mb-4">
                        <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($success_message) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger mb-4">
                        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error_message) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="contact-form">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                        
                        <div class="col-12">
                            <label for="subject" class="form-label">Subject *</label>
                            <select class="form-select" id="subject" name="subject" required>
                                <option value="">Select a subject</option>
                                <option value="Booking Inquiry" <?= (($_POST['subject'] ?? '') == 'Booking Inquiry') ? 'selected' : '' ?>>Booking Inquiry</option>
                                <option value="Package Information" <?= (($_POST['subject'] ?? '') == 'Package Information') ? 'selected' : '' ?>>Package Information</option>
                                <option value="Payment Issue" <?= (($_POST['subject'] ?? '') == 'Payment Issue') ? 'selected' : '' ?>>Payment Issue</option>
                                <option value="Cancellation Request" <?= (($_POST['subject'] ?? '') == 'Cancellation Request') ? 'selected' : '' ?>>Cancellation Request</option>
                                <option value="Feedback" <?= (($_POST['subject'] ?? '') == 'Feedback') ? 'selected' : '' ?>>Feedback</option>
                                <option value="Other" <?= (($_POST['subject'] ?? '') == 'Other') ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label for="message" class="form-label">Your Message *</label>
                            <textarea class="form-control" id="message" name="message" rows="6" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-paper-plane me-2"></i> Send Message
                            </button>
                        </div>
                        
                        <div class="col-12 mt-3">
                            <p class="text-muted small mb-0">
                                <i class="fas fa-info-circle me-1"></i> We typically respond within 24-48 hours.
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="col-lg-6 scroll-animate">
            <div class="ps-lg-5">
                <h3 class="mb-4">Why Choose TravelGo Support?</h3>
                <div class="response-time mb-5">
                    <div class="response-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h4 class="mb-2">Quick Response Time</h4>
                    <p class="mb-0">Average response time: <strong>2-4 hours</strong> during business hours</p>
                </div>
                
                <div class="office-card mb-4">
                    <div class="office-header">
                        <div class="office-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <div>
                            <h4 class="mb-1">24/7 Customer Support</h4>
                            <p class="text-muted mb-0">Always here when you need us</p>
                        </div>
                    </div>
                    <p>Our dedicated support team is available around the clock to assist with any travel emergencies, booking changes, or questions you may have during your journey.</p>
                </div>
                
                <div class="office-card">
                    <div class="office-header">
                        <div class="office-icon">
                            <i class="fas fa-language"></i>
                        </div>
                        <div>
                            <h4 class="mb-1">Multilingual Support</h4>
                            <p class="text-muted mb-0">We speak your language</p>
                        </div>
                    </div>
                    <p>Our team provides support in English, Spanish, French, German, and Mandarin to ensure clear communication with travelers from around the world.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MAP SECTION -->
<section class="container" id="map">
    <h2 class="text-center section-title scroll-animate">Find Our Office</h2>
    <p class="text-center text-muted mb-5 scroll-animate">Visit us at our headquarters or schedule a meeting</p>
    
    <div class="map-container scroll-animate">
        <!-- Google Maps Embed (Replace with actual embed code) -->
        <div class="map-placeholder">
            <i class="fas fa-map-marked-alt fa-3x mb-3"></i>
            <h3 class="mb-2">TravelGo Headquarters</h3>
            <p class="mb-0">123 Travel Street, New York, NY 10001</p>
            <p>Open in Google Maps for directions</p>
            <a href="https://maps.google.com/?q=123+Travel+Street+New+York+NY+10001" 
               target="_blank" 
               class="btn btn-light mt-3">
                <i class="fas fa-external-link-alt me-2"></i> Open in Maps
            </a>
        </div>
    </div>
</section>

<!-- GLOBAL OFFICES -->
<section class="container">
    <h2 class="text-center section-title scroll-animate">Our Global Offices</h2>
    <p class="text-center text-muted mb-5 scroll-animate">We're here to serve you worldwide</p>
    
    <div class="row g-4">
        <div class="col-md-4 scroll-animate">
            <div class="office-card">
                <div class="office-header">
                    <div class="office-icon" style="background: linear-gradient(135deg, #3a0ca3, #4361ee);">
                        <i class="fas fa-flag-usa"></i>
                    </div>
                    <div>
                        <h4 class="mb-1">New York, USA</h4>
                        <p class="text-muted mb-0">Headquarters</p>
                    </div>
                </div>
                <p class="mb-2"><i class="fas fa-map-marker-alt text-primary me-2"></i> 123 Travel Street, NY 10001</p>
                <p class="mb-2"><i class="fas fa-phone text-primary me-2"></i> +1 (555) 123-4567</p>
                <p class="mb-0"><i class="fas fa-clock text-primary me-2"></i> Mon-Fri: 9AM-6PM EST</p>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="office-card">
                <div class="office-header">
                    <div class="office-icon" style="background: linear-gradient(135deg, #f72585, #b5179e);">
                        <i class="fas fa-flag"></i>
                    </div>
                    <div>
                        <h4 class="mb-1">London, UK</h4>
                        <p class="text-muted mb-0">European Office</p>
                    </div>
                </div>
                <p class="mb-2"><i class="fas fa-map-marker-alt text-primary me-2"></i> 45 Travel Lane, London W1</p>
                <p class="mb-2"><i class="fas fa-phone text-primary me-2"></i> +44 20 1234 5678</p>
                <p class="mb-0"><i class="fas fa-clock text-primary me-2"></i> Mon-Fri: 9AM-5PM GMT</p>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="office-card">
                <div class="office-header">
                    <div class="office-icon" style="background: linear-gradient(135deg, #38b2ac, #319795);">
                        <i class="fas fa-flag"></i>
                    </div>
                    <div>
                        <h4 class="mb-1">Singapore</h4>
                        <p class="text-muted mb-0">Asia-Pacific Office</p>
                    </div>
                </div>
                <p class="mb-2"><i class="fas fa-map-marker-alt text-primary me-2"></i> 78 Travel Road, Singapore</p>
                <p class="mb-2"><i class="fas fa-phone text-primary me-2"></i> +65 6123 4567</p>
                <p class="mb-0"><i class="fas fa-clock text-primary me-2"></i> Mon-Fri: 9AM-6PM SGT</p>
            </div>
        </div>
    </div>
</section>

<!-- FAQ SECTION -->
<section class="container">
    <h2 class="text-center section-title scroll-animate">Frequently Asked Questions</h2>
    <p class="text-center text-muted mb-5 scroll-animate">Quick answers to common questions</p>
    
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="faq-card scroll-animate">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>How quickly will I receive a response to my inquiry?</span>
                    <i class="fas fa-chevron-down faq-toggle"></i>
                </div>
                <div class="faq-answer">
                    <p>We typically respond to all inquiries within 2-4 hours during business hours (9AM-6PM EST, Monday-Friday). For urgent matters, please call our 24/7 emergency hotline at +1 (555) 987-6543.</p>
                </div>
            </div>
            
            <div class="faq-card scroll-animate">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>What information should I include in my message?</span>
                    <i class="fas fa-chevron-down faq-toggle"></i>
                </div>
                <div class="faq-answer">
                    <p>Please include your full name, booking reference (if applicable), travel dates, and a detailed description of your question or concern. This helps us provide you with the most accurate and timely assistance.</p>
                </div>
            </div>
            
            <div class="faq-card scroll-animate">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>Can I schedule an in-person consultation?</span>
                    <i class="fas fa-chevron-down faq-toggle"></i>
                </div>
                <div class="faq-answer">
                    <p>Yes! We offer in-person consultations at all our office locations. Please contact our office directly to schedule an appointment. We also offer virtual consultations via video call for your convenience.</p>
                </div>
            </div>
            
            <div class="faq-card scroll-animate">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>What languages do you support?</span>
                    <i class="fas fa-chevron-down faq-toggle"></i>
                </div>
                <div class="faq-answer">
                    <p>Our support team is fluent in English, Spanish, French, German, and Mandarin. We can arrange for translation services for other languages if needed.</p>
                </div>
            </div>
            
            <div class="faq-card scroll-animate">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>Do you provide emergency support during travel?</span>
                    <i class="fas fa-chevron-down faq-toggle"></i>
                </div>
                <div class="faq-answer">
                    <p>Yes, we offer 24/7 emergency support for all our travelers. Our emergency hotline (+1-555-987-6543) is staffed round the clock to assist with any travel emergencies, medical issues, or urgent changes to your itinerary.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA SECTION -->
<section class="container">
    <div class="cta-box bg-primary text-white rounded-4 p-5 text-center scroll-animate" style="background: var(--gradient-primary);">
        <h2 class="mb-3">Still Have Questions?</h2>
        <p class="mb-4 fs-5">Don't hesitate to reach out. Our team is ready to help you plan your perfect journey.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="tel:+15551234567" class="btn btn-light btn-lg px-4">
                <i class="fas fa-phone me-2"></i> Call Now
            </a>
            <a href="#contact-form" class="btn btn-outline-light btn-lg px-4">
                <i class="fas fa-envelope me-2"></i> Send Message
            </a>
            <a href="packages.php" class="btn btn-outline-light btn-lg px-4">
                <i class="fas fa-gift me-2"></i> Browse Packages
            </a>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer mt-5">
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
                    <a href="contact.php">Contact Us</a>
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

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Contact Form Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Scroll animation
        const scrollElements = document.querySelectorAll('.scroll-animate');
        
        const elementInView = (el, dividend = 1) => {
            const elementTop = el.getBoundingClientRect().top;
            return (
                elementTop <= (window.innerHeight || document.documentElement.clientHeight) / dividend
            );
        };
        
        const displayScrollElement = (element) => {
            element.classList.add('visible');
        };
        
        const handleScrollAnimation = () => {
            scrollElements.forEach((el) => {
                if (elementInView(el, 1.25)) {
                    displayScrollElement(el);
                }
            });
        };
        
        window.addEventListener('scroll', () => {
            handleScrollAnimation();
        });
        
        // Initial check
        handleScrollAnimation();
        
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

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if(targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if(targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 100,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Form validation
        const contactForm = document.getElementById('contact-form');
        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                const name = document.getElementById('name').value.trim();
                const email = document.getElementById('email').value.trim();
                const subject = document.getElementById('subject').value;
                const message = document.getElementById('message').value.trim();
                
                if (!name || !email || !subject || !message) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                    return false;
                }
                
                if (!isValidEmail(email)) {
                    e.preventDefault();
                    alert('Please enter a valid email address.');
                    return false;
                }
                
                // Show loading state
                const submitBtn = contactForm.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Sending...';
                submitBtn.disabled = true;
                
                // Re-enable button after 3 seconds (in case submission fails)
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 3000);
            });
        }
    });
    
    function toggleFAQ(element) {
        const faqCard = element.closest('.faq-card');
        faqCard.classList.toggle('active');
    }
    
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
</script>
</body>
</html>