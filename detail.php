<?php
session_start();
require 'db.php';

// Escape output
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM destinations WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();

// Redirect if not found
if (!$d) {
    header("Location: destinations.php");
    exit();
}

// Get similar destinations
$similar_stmt = $conn->prepare("SELECT * FROM destinations WHERE id != ? AND location LIKE ? LIMIT 3");
$location_like = "%" . explode(",", $d['location'])[0] . "%";
$similar_stmt->bind_param("is", $id, $location_like);
$similar_stmt->execute();
$similar_destinations = $similar_stmt->get_result();

$current_page = 'detail';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($d['title']) ?> | TravelGo</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #10b981;
            --light: #f8fafc;
            --dark: #1e293b;
            --gradient: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            --gradient-hover: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            --gradient-alt: linear-gradient(135deg, #10b981 0%, #059669 100%);
            --shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 30px 80px rgba(0, 0, 0, 0.12);
            --radius: 24px;
            --primary-color: #2563eb;
            --secondary-color: #7c3aed;
            --accent-color: #f59e0b;
            --success-color: #10b981;
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        h1, h2, h3, h4, .navbar-brand {
            font-family: 'Playfair Display', serif;
        }

        body {
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
            color: var(--dark);
            background: var(--light);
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

        /* Hero Banner */
        .detail-hero {
            position: relative;
            height: 70vh;
            min-height: 500px;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.5)),
                        url('<?= $d['image'] ?>');
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            overflow: hidden;
            margin-top: 76px;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            color: white;
            max-width: 800px;
        }

        .destination-tag {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            display: inline-block;
            font-weight: 600;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .destination-title {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 15px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .destination-location {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Content Section */
        .content-section {
            background: white;
            border-radius: var(--radius);
            padding: 50px;
            box-shadow: var(--shadow);
            margin-top: -80px;
            position: relative;
            z-index: 10;
        }

        /* Price Box */
        .price-box {
            background: var(--gradient-primary);
            color: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            height: 100%;
            transition: all 0.3s ease;
        }

        .price-box:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .price-tag {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 10px;
        }

        .old-price {
            text-decoration: line-through;
            opacity: 0.7;
            font-size: 1.2rem;
            margin-bottom: 20px;
            display: block;
        }

        .btn-book {
            background: white;
            color: var(--primary);
            border: none;
            padding: 15px 40px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 20px;
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.2);
        }

        .btn-book:hover {
            background: #f0f0f0;
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 255, 255, 0.3);
        }

        /* Features */
        .feature-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding: 20px;
            background: var(--light);
            border-radius: 16px;
            transition: all 0.3s ease;
        }

        .feature-item:hover {
            transform: translateY(-5px);
            background: white;
            box-shadow: var(--shadow);
        }

        .feature-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            flex-shrink: 0;
        }

        /* Tags */
        .tag {
            display: inline-block;
            padding: 8px 20px;
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            border-radius: 30px;
            font-weight: 600;
            margin-right: 10px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .tag:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        /* Similar Destinations */
        .similar-card {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.4s ease;
            height: 100%;
            text-decoration: none;
            display: block;
            color: inherit;
        }

        .similar-card:hover {
            transform: translateY(-15px);
            box-shadow: var(--shadow-hover);
            text-decoration: none;
            color: inherit;
        }

        .card-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .similar-card:hover .card-image {
            transform: scale(1.05);
        }

        /* Gallery */
        .gallery-item {
            border-radius: 16px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s ease;
            display: block;
            text-decoration: none;
        }

        .gallery-item:hover {
            transform: scale(1.05);
            text-decoration: none;
        }

        .gallery-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        /* Modal */
        .modal-content {
            border-radius: var(--radius);
            border: none;
            overflow: hidden;
        }

        /* FOOTER */
        .footer {
            background: var(--dark);
            color: white;
            padding: 4rem 0 2rem;
            margin-top: 80px;
        }

        .footer h5 {
            font-weight: 600;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .footer h5::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            background: var(--gradient-primary);
        }

        .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .footer-links a:hover {
            color: white;
            padding-left: 5px;
        }

        .social-icons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-icons a:hover {
            background: var(--gradient-primary);
            transform: translateY(-3px);
        }

        .copyright {
            text-align: center;
            padding-top: 30px;
            margin-top: 50px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            font-size: 0.9rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .detail-hero {
                height: 50vh;
                min-height: 400px;
            }
            
            .destination-title {
                font-size: 2.5rem;
            }
            
            .content-section {
                padding: 30px 20px;
            }
            
            .price-tag {
                font-size: 2.5rem;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease forwards;
        }
    </style>
</head>
<body data-bs-spy="scroll" data-bs-target="#navbar" data-bs-offset="100">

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

<!-- Hero Banner -->
<div class="detail-hero">
    <div class="container">
        <div class="hero-content animate__animated animate__fadeInUp">
            <span class="destination-tag">
                <i class="bi bi-compass me-2"></i> Featured Destination
            </span>
            
            <h1 class="destination-title"><?= e($d['title']) ?></h1>
            
            <div class="destination-location">
                <i class="bi bi-geo-alt"></i>
                <?= e($d['location']) ?>
            </div>
            
            <div class="d-flex gap-3">
                <?php if($d['tag1']): ?>
                <span class="tag"><?= e($d['tag1']) ?></span>
                <?php endif; ?>
                <?php if($d['tag2']): ?>
                <span class="tag"><?= e($d['tag2']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="container py-5">
    <div class="content-section">
        <div class="row">
            <!-- Left Column: Details -->
            <div class="col-lg-8">
                <!-- Description -->
                <div class="mb-5">
                    <h3 class="mb-4" style="color: var(--primary);">About This Destination</h3>
                    <p class="lead" style="line-height: 1.8; font-size: 1.1rem;">
                        <?= nl2br(e($d['description'])) ?>
                    </p>
                </div>

                <!-- Features -->
                <div class="mb-5">
                    <h3 class="mb-4" style="color: var(--primary);">Package Includes</h3>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="bi bi-calendar-check"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Duration</h5>
                                    <p class="mb-0 text-muted"><?= $d['days'] ?> Days / <?= $d['nights'] ?> Nights</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="bi bi-hotel"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Accommodation</h5>
                                    <p class="mb-0 text-muted">4-star hotel included</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="bi bi-airplane"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Flights</h5>
                                    <p class="mb-0 text-muted">Round-trip flights included</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="bi bi-emoji-smile"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Meals</h5>
                                    <p class="mb-0 text-muted">Breakfast & dinner daily</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gallery -->
                <div class="mb-5">
                    <h3 class="mb-4" style="color: var(--primary);">Photo Gallery</h3>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <a href="<?= $d['image'] ?>" class="gallery-item" data-bs-toggle="modal" data-bs-target="#galleryModal">
                                <img src="<?= $d['image'] ?>" alt="Gallery 1" class="img-fluid">
                            </a>
                        </div>
                        <div class="col-md-4">
                            <a href="https://images.unsplash.com/photo-1512453979798-5ea266f8880c?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                               class="gallery-item" data-bs-toggle="modal" data-bs-target="#galleryModal">
                                <img src="https://images.unsplash.com/photo-1512453979798-5ea266f8880c?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                     alt="Gallery 2" class="img-fluid">
                            </a>
                        </div>
                        <div class="col-md-4">
                            <a href="https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                               class="gallery-item" data-bs-toggle="modal" data-bs-target="#galleryModal">
                                <img src="https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                     alt="Gallery 3" class="img-fluid">
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Booking -->
            <div class="col-lg-4">
                <div class="price-box animate-fade-in-up">
                    <div class="text-center mb-4">
                        <h3 class="text-white mb-3">Package Price</h3>
                        <div class="price-tag">$<?= number_format($d['price'], 2) ?></div>
                        <?php if($d['old_price'] && $d['old_price'] > $d['price']): ?>
                            <span class="old-price">$<?= number_format($d['old_price'], 2) ?></span>
                            <?php 
                            $discount = round((($d['old_price'] - $d['price']) / $d['old_price']) * 100);
                            ?>
                            <span class="badge bg-warning px-3 py-2"><?= $discount ?>% OFF</span>
                        <?php endif; ?>
                        <p class="text-white-50 mt-3">Per person, all inclusive</p>
                    </div>

                    <div class="mb-4">
                        <h5 class="text-white mb-3">Quick Booking</h5>
                        <div class="mb-3">
                            <label class="form-label text-white">Select Date</label>
                            <input type="date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white">Travelers</label>
                            <select class="form-select" required>
                                <option value="1">1 Traveler</option>
                                <option value="2">2 Travelers</option>
                                <option value="3">3 Travelers</option>
                                <option value="4">4 Travelers</option>
                                <option value="5">5+ Travelers</option>
                            </select>
                        </div>
                    </div>

                    <button class="btn-book" onclick="bookNow(<?= $d['id'] ?>)">
                        <i class="bi bi-calendar-check me-2"></i> Book Now
                    </button>

                    <div class="text-center mt-4">
                        <small class="text-white-50 d-block mb-2">
                            <i class="bi bi-shield-check me-1"></i> Free cancellation up to 30 days
                        </small>
                        <small class="text-white-50 d-block">
                            <i class="bi bi-credit-card me-1"></i> Best price guarantee
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Similar Destinations -->
    <?php if($similar_destinations->num_rows > 0): ?>
    <div class="mt-5">
        <h3 class="mb-4" style="color: var(--primary);">You Might Also Like</h3>
        <div class="row g-4">
            <?php while($similar = $similar_destinations->fetch_assoc()): ?>
            <div class="col-md-4">
                <a href="detail.php?id=<?= $similar['id'] ?>" class="similar-card">
                    <div class="position-relative overflow-hidden">
                        <img src="<?= $similar['image'] ?>" class="card-image" alt="<?= e($similar['title']) ?>">
                        <?php if($similar['is_featured']): ?>
                        <span class="position-absolute top-3 start-3 badge bg-warning">Featured</span>
                        <?php endif; ?>
                    </div>
                    <div class="p-4">
                        <h5 class="fw-bold mb-2"><?= e($similar['title']) ?></h5>
                        <p class="text-muted small mb-3">
                            <i class="bi bi-geo-alt me-1"></i> <?= e($similar['location']) ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <?php if($similar['old_price']): ?>
                                <small class="text-muted text-decoration-line-through">
                                    $<?= number_format($similar['old_price'], 2) ?>
                                </small>
                                <?php endif; ?>
                                <h5 class="text-primary mb-0">$<?= number_format($similar['price'], 2) ?></h5>
                            </div>
                            <span class="badge bg-light text-dark">
                                <?= $similar['days'] ?> Days
                            </span>
                        </div>
                    </div>
                </a>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Gallery Modal -->
<div class="modal fade" id="galleryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-0">
                <img src="<?= $d['image'] ?>" alt="Gallery" class="img-fluid" style="width: 100%; height: 500px; object-fit: cover;">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer" id="contact">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5><i class="fas fa-plane-departure me-2"></i>TravelGo</h5>
                <p class="mt-3" style="color: #cbd5e1;">Your trusted partner for seamless travel experiences worldwide. Book with confidence.</p>
                <div class="social-icons">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-6 mb-4">
                <h5>Quick Links</h5>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="#destinations">Destinations</a></li>
                    <li><a href="#packages">Packages</a></li>
                    <li><a href="#gallery">Gallery</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h5>Support</h5>
                <ul class="footer-links">
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="faq.php">FAQ</a></li>
                    <li><a href="privacy.php">Privacy Policy</a></li>
                    <li><a href="terms.php">Terms & Conditions</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h5>Contact Info</h5>
                <ul class="footer-links">
                    <li style="color: #cbd5e1;">
                        <i class="fas fa-map-marker-alt me-2"></i>123 Travel Street, City
                    </li>
                    <li style="color: #cbd5e1;">
                        <i class="fas fa-phone me-2"></i>+1 (555) 123-4567
                    </li>
                    <li style="color: #cbd5e1;">
                        <i class="fas fa-envelope me-2"></i>support@travelgo.com
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="copyright">
            <p>&copy; 2024 TravelGo. All rights reserved. | Designed with <i class="fas fa-heart text-danger"></i> for travelers worldwide</p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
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

        // Set default date for booking (7 days from now)
        const today = new Date();
        const nextWeek = new Date(today);
        nextWeek.setDate(today.getDate() + 7);
        const dateInput = document.querySelector('input[type="date"]');
        if (dateInput) {
            dateInput.min = today.toISOString().split('T')[0];
            dateInput.value = nextWeek.toISOString().split('T')[0];
        }

        // Gallery modal
        const galleryItems = document.querySelectorAll('.gallery-item');
        galleryItems.forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                const imgSrc = this.getAttribute('href');
                const modalImg = document.querySelector('#galleryModal img');
                modalImg.src = imgSrc;
            });
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                if (this.getAttribute('href') !== '#') {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }
            });
        });

        // Form validation for booking
        const bookingForm = document.querySelector('.price-box');
        if (bookingForm) {
            bookingForm.addEventListener('submit', function(e) {
                const dateInput = this.querySelector('input[type="date"]');
                const travelerSelect = this.querySelector('select');
                
                if (!dateInput.value || !travelerSelect.value) {
                    e.preventDefault();
                    alert('Please fill in all booking details');
                    return false;
                }
                
                const selectedDate = new Date(dateInput.value);
                if (selectedDate < new Date()) {
                    e.preventDefault();
                    alert('Please select a future date');
                    return false;
                }
                
                return true;
            });
        }

        // Parallax effect for hero section
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const hero = document.querySelector('.detail-hero');
            if (hero) {
                hero.style.transform = 'translateY(' + (scrolled * 0.5) + 'px)';
            }
        });
    });

    // Book Now function
    function bookNow(destinationId) {
        const dateInput = document.querySelector('input[type="date"]');
        const travelerSelect = document.querySelector('select');
        const selectedDate = dateInput.value;
        const travelers = travelerSelect.value;
        
        if (!selectedDate || !travelers) {
            alert('Please select date and number of travelers');
            return;
        }
        
        // Show loading state
        const bookBtn = document.querySelector('.btn-book');
        const originalText = bookBtn.innerHTML;
        bookBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
        bookBtn.disabled = true;
        
        // Simulate API call
        setTimeout(() => {
            // Redirect to booking page with parameters
            window.location.href = `booking.php?id=${destinationId}&date=${selectedDate}&travelers=${travelers}`;
        }, 1000);
    }

    // Share destination
    function shareDestination() {
        const url = window.location.href;
        const title = document.querySelector('.destination-title').textContent;
        
        if (navigator.share) {
            navigator.share({
                title: title,
                text: 'Check out this amazing travel destination!',
                url: url
            });
        } else {
            // Fallback: Copy to clipboard
            navigator.clipboard.writeText(url).then(() => {
                alert('Link copied to clipboard!');
            });
        }
    }
</script>
</body>
</html>