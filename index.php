<?php
require 'db.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TravelGo ✈️ | Discover Your Next Adventure</title>
    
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

        /* HERO SECTION */
        .hero {
            position: relative;
            min-height: 90vh;
            display: flex;
            align-items: center;
            overflow: hidden;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.5)), 
                        url('assets/herob1.jpg') center/cover no-repeat fixed;
           
        }

        .hero-content {
            position: relative;
            z-index: 2;
            color: white;
            max-width: 700px;
            animation: fadeUp 1s ease-out 0.5s both;
        }

        .hero-title {
            font-size: 4rem;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            position: relative;
            display: inline-block;
        }

        .hero-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 100px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 2rem;
            line-height: 1.6;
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

        .btn-primary::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }

        .btn-primary:focus:not(:active)::after {
            animation: ripple 1s ease-out;
        }

        .btn-outline-light {
            border-radius: 50px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            border-width: 2px;
            transition: all 0.3s ease;
        }

        .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(255, 255, 255, 0.1);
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
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--gradient-accent);
            border-radius: 2px;
        }

        /* DESTINATION CARDS */
        .destination-card {
            border: none;
            border-radius: var(--border-radius-md);
            overflow: hidden;
            background: white;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: var(--shadow-sm);
            height: 100%;
        }

        .destination-card:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: var(--shadow-lg);
        }

        .card-img-container {
            height: 250px;
            overflow: hidden;
            position: relative;
        }

        .card-img-top {
            height: 100%;
            width: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .destination-card:hover .card-img-top {
            transform: scale(1.1);
        }

        .card-img-overlay {
            background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 1.5rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .destination-card:hover .card-img-overlay {
            opacity: 1;
        }

        .price-tag {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--gradient-accent);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            box-shadow: 0 4px 15px rgba(247, 37, 133, 0.3);
        }

        .rating {
            color: #FFD700;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        /* FEATURES SECTION */
        .feature-card {
            background: white;
            padding: 2.5rem;
            border-radius: var(--border-radius-md);
            text-align: center;
            transition: all 0.3s ease;
            height: 100%;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(0,0,0,0.03);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-md);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: white;
        }

        /* TESTIMONIALS */
        .testimonial-card {
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-sm);
            position: relative;
            margin: 1rem;
        }

        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: -20px;
            left: 20px;
            font-size: 5rem;
            color: var(--primary);
            opacity: 0.1;
            font-family: 'Playfair Display', serif;
        }

        .testimonial-img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 1rem;
        }

        /* CTA SECTION */
        .cta-section {
            background: var(--gradient-primary);
            color: white;
            padding: 5rem 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('assets/pattern.png') center/cover;
            opacity: 0.1;
        }

        .cta-title {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            position: relative;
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

        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 1;
            }
            20% {
                transform: scale(25, 25);
                opacity: 1;
            }
            100% {
                opacity: 0;
                transform: scale(40, 40);
            }
        }

        .fade-in {
            animation: fadeUp 0.8s ease-out;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero {
                min-height: 70vh;
                clip-path: polygon(0 0, 100% 0, 100% 90%, 0 100%);
            }
            
            .cta-title {
                font-size: 2rem;
            }
        }

        /* SCROLL ANIMATIONS */
        .scroll-animate {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .scroll-animate.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* SEARCH BAR */
        .search-container {
            background: white;
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-lg);
            margin-top: -50px;
            position: relative;
            z-index: 10;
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
                <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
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


<!-- HERO SECTION -->
<section class="hero">
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title">Discover Your Next Adventure</h1>
            <p class="hero-subtitle">Experience the world's most breathtaking destinations with curated travel packages, premium accommodations, and unforgettable experiences tailored just for you.</p>
            
            <div class="d-flex flex-wrap gap-3">
                <a href="destinations.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-compass me-2"></i>Explore Destinations
                </a>
                <a href="packages.php" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-gift me-2"></i>View Packages
                </a>
            </div>
        </div>
    </div>
    
    <!-- Animated Background Elements -->
    <div class="position-absolute top-0 end-0 w-50 h-100" style="background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1));"></div>
</section>

<!-- SEARCH BAR -->
<div class="container">
    <div class="search-container scroll-animate">
        <div class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control form-control-lg" placeholder="Destination">
            </div>
            <div class="col-md-3">
                <input type="date" class="form-control form-control-lg" placeholder="Check-in">
            </div>
            <div class="col-md-3">
                <input type="date" class="form-control form-control-lg" placeholder="Check-out">
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary btn-lg w-100"><i class="fas fa-search me-2"></i>Search</button>
            </div>
        </div>
    </div>
</div>

<!-- FEATURES -->
<section class="container">
    <div class="row g-4">
        <div class="col-md-4 scroll-animate">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h4>Safe Travel</h4>
                <p>Your safety is our priority with verified accommodations and 24/7 support.</p>
            </div>
        </div>
        <div class="col-md-4 scroll-animate">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-tags"></i>
                </div>
                <h4>Best Price</h4>
                <p>Guaranteed best prices with our price match policy and exclusive deals.</p>
            </div>
        </div>
        <div class="col-md-4 scroll-animate">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h4>24/7 Support</h4>
                <p>Round-the-clock customer support for all your travel needs.</p>
            </div>
        </div>
    </div>
</section>

<!-- POPULAR DESTINATIONS -->
<section class="container">
    <h2 class="text-center section-title">Popular Destinations</h2>
    <p class="text-center text-muted mb-5">Handpicked destinations loved by travelers worldwide</p>
    
    <div class="row g-4">
        <!-- CARD 1 -->
        <div class="col-md-4 scroll-animate">
            <div class="destination-card">
                <div class="card-img-container">
                    <img src="assets/d1.jpg" class="card-img-top" alt="Paris">
                    <div class="card-img-overlay">
                        <span class="badge bg-primary">Bestseller</span>
                    </div>
                    <div class="price-tag">From $899</div>
                </div>
                <div class="card-body p-4">
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                        <span class="text-muted ms-2">(4.8)</span>
                    </div>
                    <h5 class="card-title fw-bold">Paris, France</h5>
                    <p class="card-text text-muted mb-3">Experience the romance of the City of Lights with our exclusive packages.</p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-primary fw-bold"><i class="fas fa-clock me-1"></i> 7 Days</span>
                        <a href="destinations.php" class="btn btn-primary">Explore <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 2 -->
        <div class="col-md-4 scroll-animate">
            <div class="destination-card">
                <div class="card-img-container">
                    <img src="assets/d2.jpg" class="card-img-top" alt="Maldives">
                    <div class="card-img-overlay">
                        <span class="badge bg-success">Luxury</span>
                    </div>
                    <div class="price-tag">From $1,299</div>
                </div>
                <div class="card-body p-4">
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <span class="text-muted ms-2">(5.0)</span>
                    </div>
                    <h5 class="card-title fw-bold">Maldives</h5>
                    <p class="card-text text-muted mb-3">Overwater bungalows and crystal clear waters in paradise.</p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-primary fw-bold"><i class="fas fa-clock me-1"></i> 10 Days</span>
                        <a href="destinations.php" class="btn btn-primary">Explore <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 3 -->
        <div class="col-md-4 scroll-animate">
            <div class="destination-card">
                <div class="card-img-container">
                    <img src="assets/d3.jpg" class="card-img-top" alt="Japan">
                    <div class="card-img-overlay">
                        <span class="badge bg-warning">Trending</span>
                    </div>
                    <div class="price-tag">From $1,099</div>
                </div>
                <div class="card-body p-4">
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <span class="text-muted ms-2">(5.0)</span>
                    </div>
                    <h5 class="card-title fw-bold">Tokyo, Japan</h5>
                    <p class="card-text text-muted mb-3">Where ancient tradition meets cutting-edge innovation.</p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-primary fw-bold"><i class="fas fa-clock me-1"></i> 8 Days</span>
                        <a href="destinations.php" class="btn btn-primary">Explore <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="text-center mt-5">
        <a href="destinations.php" class="btn btn-outline-primary btn-lg">
            View All Destinations <i class="fas fa-arrow-right ms-2"></i>
        </a>
    </div>
</section>

<!-- TESTIMONIALS -->
<section class="container">
    <h2 class="text-center section-title">Traveler Stories</h2>
    <p class="text-center text-muted mb-5">See what our travelers say about their experiences</p>
    
    <div class="row g-4">
        <div class="col-md-4 scroll-animate">
            <div class="testimonial-card">
                <div class="d-flex align-items-center mb-3">
                    <img src="https://randomuser.me/api/portraits/women/32.jpg" class="testimonial-img">
                    <div>
                        <h5 class="mb-0">Sarah Johnson</h5>
                        <small class="text-muted">Paris Traveler</small>
                    </div>
                </div>
                <p>"The Paris package was absolutely incredible! Everything was perfectly organized. Can't wait for my next trip with TravelGo!"</p>
                <div class="rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="testimonial-card">
                <div class="d-flex align-items-center mb-3">
                    <img src="https://randomuser.me/api/portraits/men/54.jpg" class="testimonial-img">
                    <div>
                        <h5 class="mb-0">Michael Chen</h5>
                        <small class="text-muted">Japan Explorer</small>
                    </div>
                </div>
                <p>"Tokyo was a dream come true! The attention to detail in the itinerary made all the difference. Highly recommended!"</p>
                <div class="rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star-half-alt"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="testimonial-card">
                <div class="d-flex align-items-center mb-3">
                    <img src="https://randomuser.me/api/portraits/women/67.jpg" class="testimonial-img">
                    <div>
                        <h5 class="mb-0">Emma Wilson</h5>
                        <small class="text-muted">Maldives Visitor</small>
                    </div>
                </div>
                <p>"The Maldives package exceeded all expectations. The private villa was stunning and service was impeccable. 5 stars!"</p>
                <div class="rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA SECTION -->
<section class="cta-section">
    <div class="container position-relative">
        <h2 class="cta-title">Ready for Your Next Adventure?</h2>
        <p class="fs-5 mb-4 opacity-90">Join thousands of satisfied travelers who've found their dream vacations with us.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="packages.php" class="btn btn-light btn-lg px-5">
                <i class="fas fa-gift me-2"></i>Browse Packages
            </a>
            <a href="contact.php" class="btn btn-outline-light btn-lg px-5">
                <i class="fas fa-phone me-2"></i>Contact Us
            </a>
        </div>
        <p class="mt-4 opacity-75"><i class="fas fa-check-circle me-2"></i>Flexible bookings | Best price guarantee | 24/7 support</p>
    </div>
</section>

<!-- FOOTER -->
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

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Scroll Animation -->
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
</script>
</body>
</html>