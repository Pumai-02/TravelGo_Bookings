<?php
require 'db.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | TravelGo ✈️ | Discover Your Next Adventure</title>
    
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

        /* ABOUT HERO */
        .about-hero {
            position: relative;
            min-height: 60vh;
            display: flex;
            align-items: center;
            overflow: hidden;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.5)), 
                        url('https://images.unsplash.com/photo-1488646953014-85cb44e25828?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80') center/cover no-repeat;
           
            margin-bottom: 5rem;
        }

        .about-hero-content {
            position: relative;
            z-index: 2;
            color: white;
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
        }

        .about-hero-title {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .about-hero-subtitle {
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

        /* ABOUT CONTENT */
        .about-content {
            background: white;
            border-radius: var(--border-radius-md);
            padding: 4rem;
            box-shadow: var(--shadow-lg);
            margin-bottom: 4rem;
        }

        .feature-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            color: white;
            border-radius: 50%;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }

        .mission-card {
            background: white;
            padding: 3rem;
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-md);
            height: 100%;
            border-top: 5px solid var(--primary);
            transition: transform 0.3s ease;
        }

        .mission-card:hover {
            transform: translateY(-10px);
        }

        .mission-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin-bottom: 1.5rem;
        }

        /* STATS SECTION */
        .stats-section {
            background: var(--gradient-primary);
            color: white;
            padding: 5rem 0;
            position: relative;
            overflow: hidden;
        }

        .stats-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('assets/pattern.png') center/cover;
            opacity: 0.1;
        }

        .stat-card {
            text-align: center;
            padding: 2rem;
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            display: block;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* TEAM SECTION */
        .team-card {
            background: white;
            border-radius: var(--border-radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
            height: 100%;
        }

        .team-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }

        .team-img {
            height: 300px;
            width: 100%;
            object-fit: cover;
        }

        .team-content {
            padding: 2rem;
            text-align: center;
        }

        .team-social {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 1rem;
        }

        .team-social a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            transition: all 0.3s ease;
        }

        .team-social a:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-3px);
        }

        /* VALUES SECTION */
        .value-card {
            background: white;
            padding: 2.5rem;
            border-radius: var(--border-radius-md);
            text-align: center;
            transition: all 0.3s ease;
            height: 100%;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(0,0,0,0.03);
        }

        .value-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-md);
        }

        .value-icon {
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

        /* CTA SECTION */
        .cta-section {
            background: var(--gradient-primary);
            color: white;
            padding: 5rem 0;
            text-align: center;
            position: relative;
            overflow: hidden;
            margin-top: 5rem;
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

        /* TIMELINE */
        .timeline {
            position: relative;
            max-width: 800px;
            margin: 4rem auto;
        }

        .timeline::after {
            content: '';
            position: absolute;
            width: 4px;
            background: var(--primary);
            top: 0;
            bottom: 0;
            left: 50%;
            margin-left: -2px;
            border-radius: 2px;
        }

        .timeline-item {
            padding: 20px 40px;
            position: relative;
            width: 50%;
            box-sizing: border-box;
        }

        .timeline-item:nth-child(odd) {
            left: 0;
        }

        .timeline-item:nth-child(even) {
            left: 50%;
        }

        .timeline-content {
            padding: 20px;
            background: white;
            border-radius: var(--border-radius-sm);
            box-shadow: var(--shadow-md);
            position: relative;
        }

        .timeline-year {
            position: absolute;
            top: 20px;
            width: 100px;
            text-align: center;
            font-weight: 700;
            color: var(--primary);
            background: white;
            padding: 5px 10px;
            border-radius: 20px;
            box-shadow: var(--shadow-sm);
            z-index: 1;
        }

        .timeline-item:nth-child(odd) .timeline-year {
            right: -120px;
        }

        .timeline-item:nth-child(even) .timeline-year {
            left: -120px;
        }

        /* RESPONSIVE */
        @media (max-width: 992px) {
            .timeline::after {
                left: 31px;
            }
            
            .timeline-item {
                width: 100%;
                padding-left: 70px;
                padding-right: 25px;
                left: 0 !important;
            }
            
            .timeline-item:nth-child(odd) .timeline-year,
            .timeline-item:nth-child(even) .timeline-year {
                left: -70px;
                right: auto;
            }
            
            .about-hero-title {
                font-size: 2.5rem;
            }
            
            .about-content {
                padding: 2rem;
            }
        }

        @media (max-width: 768px) {
            .stat-number {
                font-size: 2.5rem;
            }
            
            .cta-title {
                font-size: 2rem;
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
                <li class="nav-item"><a class="nav-link active" href="about.php">About</a></li>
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

<!-- ABOUT HERO SECTION -->
<section class="about-hero">
    <div class="container">
        <div class="about-hero-content fade-in">
            <h1 class="about-hero-title">Our Story</h1>
            <p class="about-hero-subtitle">For over a decade, TravelGo has been transforming travel dreams into unforgettable experiences, connecting people with the world's most breathtaking destinations.</p>
            <div class="mt-4">
                <a href="#story" class="btn btn-light btn-lg me-3"><i class="fas fa-book me-2"></i>Our Journey</a>
                <a href="#team" class="btn btn-outline-light btn-lg"><i class="fas fa-users me-2"></i>Meet Our Team</a>
            </div>
        </div>
    </div>
</section>

<!-- OUR STORY -->
<section id="story" class="container">
    <div class="about-content scroll-animate">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <span class="feature-number">01</span>
                <h2 class="section-title">Our Journey</h2>
                <p class="lead">Founded in 2010 by a group of passionate travelers, TravelGo started as a small boutique travel agency with a simple mission: to create meaningful travel experiences that go beyond the ordinary.</p>
                <p>What began as a dream shared between friends has grown into a leading travel company, serving thousands of satisfied customers across the globe. Our commitment to quality, authenticity, and personalized service has remained constant throughout our journey.</p>
                <p>Today, we're proud to be recognized as one of the most trusted travel brands, known for our innovative packages, sustainable practices, and unwavering dedication to customer satisfaction.</p>
            </div>
            <div class="col-lg-6">
                <img src="https://images.unsplash.com/photo-1488646953014-85cb44e25828?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" 
                     alt="Travel Team" 
                     class="img-fluid rounded-3 shadow-lg">
            </div>
        </div>
    </div>
</section>

<!-- MISSION & VISION -->
<section class="container">
    <div class="row g-4">
        <div class="col-md-6 scroll-animate">
            <div class="mission-card">
                <div class="mission-icon">
                    <i class="fas fa-bullseye"></i>
                </div>
                <h3 class="h4 mb-3">Our Mission</h3>
                <p>To inspire and empower people to experience the world through authentic, sustainable, and unforgettable travel adventures that create lasting memories and positive impact.</p>
                <ul class="mt-3 ps-3">
                    <li>Create meaningful travel experiences</li>
                    <li>Promote sustainable tourism</li>
                    <li>Provide exceptional customer service</li>
                    <li>Support local communities</li>
                </ul>
            </div>
        </div>
        
        <div class="col-md-6 scroll-animate">
            <div class="mission-card">
                <div class="mission-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <h3 class="h4 mb-3">Our Vision</h3>
                <p>To become the world's most trusted and innovative travel company, recognized for transforming how people experience and connect with different cultures and destinations.</p>
                <ul class="mt-3 ps-3">
                    <li>Global presence in 50+ countries</li>
                    <li>Carbon-neutral operations by 2025</li>
                    <li>Digital-first travel experiences</li>
                    <li>Industry-leading customer satisfaction</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- OUR VALUES -->
<section class="container">
    <h2 class="text-center section-title scroll-animate">Our Values</h2>
    <p class="text-center text-muted mb-5 scroll-animate">The principles that guide everything we do</p>
    
    <div class="row g-4">
        <div class="col-md-4 scroll-animate">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <h4>Passion</h4>
                <p class="text-muted">We live and breathe travel. Our enthusiasm for exploration fuels our commitment to creating extraordinary experiences for every traveler.</p>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h4>Integrity</h4>
                <p class="text-muted">We believe in transparent, honest relationships with our customers, partners, and team members. Trust is the foundation of everything we do.</p>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <h4>Sustainability</h4>
                <p class="text-muted">We're committed to responsible travel that preserves natural environments and supports local communities for generations to come.</p>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <h4>Innovation</h4>
                <p class="text-muted">We constantly seek new ways to enhance the travel experience through technology, creative packages, and unique partnerships.</p>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-handshake"></i>
                </div>
                <h4>Excellence</h4>
                <p class="text-muted">From planning to execution, we strive for perfection in every detail, ensuring each journey exceeds expectations.</p>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h4>Community</h4>
                <p class="text-muted">We believe in building connections - between travelers, with local cultures, and within our own team of passionate professionals.</p>
            </div>
        </div>
    </div>
</section>

<!-- COMPANY TIMELINE -->
<section class="container">
    <h2 class="text-center section-title scroll-animate">Our Journey Timeline</h2>
    <p class="text-center text-muted mb-5 scroll-animate">Milestones in our growth and development</p>
    
    <div class="timeline scroll-animate">
        <div class="timeline-item">
            <div class="timeline-year">2010</div>
            <div class="timeline-content">
                <h5>TravelGo Founded</h5>
                <p>Started as a small boutique travel agency with just 3 employees and a passion for authentic travel experiences.</p>
            </div>
        </div>
        
        <div class="timeline-item">
            <div class="timeline-year">2012</div>
            <div class="timeline-content">
                <h5>First International Office</h5>
                <p>Expanded operations to Europe, opening our first international office in Paris, France.</p>
            </div>
        </div>
        
        <div class="timeline-item">
            <div class="timeline-year">2015</div>
            <div class="timeline-content">
                <h5>10,000 Travelers Served</h5>
                <p>Reached the milestone of serving 10,000 satisfied customers worldwide.</p>
            </div>
        </div>
        
        <div class="timeline-item">
            <div class="timeline-year">2018</div>
            <div class="timeline-content">
                <h5>Sustainability Initiative</h5>
                <p>Launched our comprehensive sustainability program, committing to carbon-neutral operations.</p>
            </div>
        </div>
        
        <div class="timeline-item">
            <div class="timeline-year">2020</div>
            <div class="timeline-content">
                <h5>Digital Transformation</h5>
                <p>Completely redesigned our digital platform to offer seamless online booking and virtual tours.</p>
            </div>
        </div>
        
        <div class="timeline-item">
            <div class="timeline-year">2023</div>
            <div class="timeline-content">
                <h5>Global Recognition</h5>
                <p>Received "Best Travel Company" award from Global Travel Awards for exceptional customer service.</p>
            </div>
        </div>
    </div>
</section>

<!-- STATS SECTION -->
<section class="stats-section">
    <div class="container position-relative">
        <div class="row text-center">
            <div class="col-md-3 col-6 mb-4 scroll-animate">
                <div class="stat-card">
                    <span class="stat-number">13+</span>
                    <span class="stat-label">Years Experience</span>
                </div>
            </div>
            
            <div class="col-md-3 col-6 mb-4 scroll-animate">
                <div class="stat-card">
                    <span class="stat-number">50K+</span>
                    <span class="stat-label">Happy Travelers</span>
                </div>
            </div>
            
            <div class="col-md-3 col-6 mb-4 scroll-animate">
                <div class="stat-card">
                    <span class="stat-number">150+</span>
                    <span class="stat-label">Destinations</span>
                </div>
            </div>
            
            <div class="col-md-3 col-6 mb-4 scroll-animate">
                <div class="stat-card">
                    <span class="stat-number">98%</span>
                    <span class="stat-label">Satisfaction Rate</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- OUR TEAM -->
<section id="team" class="container">
    <h2 class="text-center section-title scroll-animate">Meet Our Leadership Team</h2>
    <p class="text-center text-muted mb-5 scroll-animate">The passionate people behind TravelGo's success</p>
    
    <div class="row g-4">
        <div class="col-md-4 scroll-animate">
            <div class="team-card">
                <img src="assets/m1.jpg" 
                     alt="Alex Johnson" 
                     class="team-img">
                <div class="team-content">
                    <h4 class="mb-1">Pu mai</h4>
                    <p class="text-muted mb-3">CEO & Founder</p>
                    <p>With over 15 years in the travel industry, Alex founded TravelGo with a vision to create meaningful travel experiences.</p>
                    <div class="team-social">
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="team-card">
                <img src="assets/m1.jpg" 
                     alt="Sarah Chen" 
                     class="team-img">
                <div class="team-content">
                    <h4 class="mb-1">Sreynath</h4>
                    <p class="text-muted mb-3">Operations Director</p>
                    <p>Sarah ensures every detail of our trips is perfect, with 12 years of experience in luxury travel management.</p>
                    <div class="team-social">
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 scroll-animate">
            <div class="team-card">
                <img src="assets/m1.jpg" 
                     alt="Michael Rodriguez" 
                     class="team-img">
                <div class="team-content">
                    <h4 class="mb-1">Pu Ly</h4>
                    <p class="text-muted mb-3">Marketing Director</p>
                    <p>Michael leads our marketing efforts, bringing innovative strategies to connect travelers with their dream destinations.</p>
                    <div class="team-social">
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA SECTION -->
<section class="cta-section">
    <div class="container position-relative">
        <h2 class="cta-title scroll-animate">Ready to Start Your Journey?</h2>
        <p class="fs-5 mb-4 opacity-90 scroll-animate">Join thousands of travelers who trust us with their adventures.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3 scroll-animate">
            <a href="packages.php" class="btn btn-light btn-lg px-5">
                <i class="fas fa-gift me-2"></i>Browse Packages
            </a>
            <a href="contact.php" class="btn btn-outline-light btn-lg px-5">
                <i class="fas fa-phone me-2"></i>Contact Us
            </a>
        </div>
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
    });
</script>
</body>
</html>