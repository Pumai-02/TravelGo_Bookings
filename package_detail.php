<?php
require 'db.php';

function e($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, 'UTF-8'); }

$id = (int) ($_GET['id'] ?? 0);

// fetch package
$stmt = $conn->prepare("SELECT * FROM packages WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) {
    header("Location: packages.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($p['title']) ?> - TravelGo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary: #3a86ff;
            --primary-dark: #2667cc;
            --secondary: #ff9e00;
            --success: #38b2ac;
            --light-bg: #f8f9fa;
            --dark-text: #2d3748;
            --light-text: #718096;
            --border-color: #e2e8f0;
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            color: var(--dark-text);
            background-color: #f9fafb;
            line-height: 1.6;
        }
        
        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
            color: var(--primary);
        }
        
        .navbar-brand i {
            color: var(--secondary);
        }
        
        .hero-section {
            position: relative;
            height: 500px;
            overflow: hidden;
            border-radius: 0 0 30px 30px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            margin-bottom: 40px;
        }
        
        .hero-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(0,0,0,0.7));
            display: flex;
            align-items: flex-end;
            padding: 40px;
        }
        
        .hero-content {
            color: white;
            max-width: 800px;
        }
        
        .hero-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-shadow: 2px 2px 5px rgba(0,0,0,0.5);
        }
        
        .hero-content .lead {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 20px;
        }
        
        .package-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .content-wrapper {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 40px;
        }
        
        @media (max-width: 992px) {
            .content-wrapper {
                grid-template-columns: 1fr;
            }
        }
        
        .package-details {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--shadow);
        }
        
        .booking-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 30px;
        }
        
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 25px;
            color: var(--dark-text);
            position: relative;
            padding-bottom: 10px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            border-radius: 3px;
        }
        
        .package-description {
            font-size: 1.1rem;
            line-height: 1.8;
            color: var(--light-text);
            margin-bottom: 40px;
        }
        
        .package-highlights {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .highlight-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 10px;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .highlight-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .highlight-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: white;
            font-size: 1.2rem;
        }
        
        .highlight-content h4 {
            font-size: 1rem;
            margin-bottom: 5px;
            color: var(--dark-text);
        }
        
        .highlight-content p {
            font-size: 0.9rem;
            color: var(--light-text);
            margin: 0;
        }
        
        .price-tag {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .price-unit {
            font-size: 1rem;
            color: var(--light-text);
            font-weight: 400;
        }
        
        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark-text);
        }
        
        .form-control {
            padding: 15px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.1);
        }
        
        .input-group {
            position: relative;
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border: 1px solid var(--border-color);
        }
        
        .btn-book {
            background: linear-gradient(to right, var(--secondary), #ff7b00);
            border: none;
            color: white;
            padding: 18px;
            font-weight: 600;
            font-size: 1.1rem;
            border-radius: 12px;
            transition: all 0.3s;
            box-shadow: 0 8px 20px rgba(255, 158, 0, 0.3);
            width: 100%;
            margin-top: 20px;
        }
        
        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(255, 158, 0, 0.4);
        }
        
        .btn-book i {
            margin-right: 10px;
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
            box-shadow: 0 5px 15px rgba(58, 134, 255, 0.2);
        }
        
        .back-btn i {
            margin-right: 8px;
        }
        
        .info-box {
            background-color: #f0f9ff;
            border-left: 4px solid var(--primary);
            padding: 20px;
            border-radius: 0 10px 10px 0;
            margin-bottom: 30px;
        }
        
        .info-box h5 {
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .package-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            color: var(--light-text);
        }
        
        .meta-item i {
            color: var(--primary);
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        .travelers-input {
            display: flex;
            align-items: center;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .travelers-btn {
            background-color: #f8f9fa;
            border: none;
            width: 40px;
            height: 100%;
            font-size: 1.5rem;
            color: var(--primary);
            cursor: pointer;
        }
        
        .travelers-input input {
            border: none;
            text-align: center;
            width: 60px;
            font-weight: 600;
        }
        
        .total-price {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
            border: 1px dashed var(--border-color);
        }
        
        .total-price h5 {
            margin-bottom: 10px;
            color: var(--dark-text);
        }
        
        .total-amount {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .guarantee-badge {
            background-color: #e6f7f5;
            color: var(--success);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            margin-top: 15px;
        }
        
        .guarantee-badge i {
            margin-right: 8px;
        }
        
        .date-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        @media (max-width: 576px) {
            .date-inputs {
                grid-template-columns: 1fr;
            }
            
            .hero-content h1 {
                font-size: 2.5rem;
            }
            
            .package-details, .booking-card {
                padding: 25px;
            }
        }
        
        .featured-badge {
            background: linear-gradient(to right, var(--secondary), #ff7b00);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
        }
        
        .image-gallery {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 20px;
            margin-bottom: 30px;
        }
        
        .gallery-img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .gallery-img:hover {
            transform: scale(1.05);
        }
        
        .rating {
            color: #ffc107;
            font-size: 1.2rem;
            margin-bottom: 15px;
        }
        
        .testimonial {
            background-color: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-top: 30px;
            border-left: 4px solid var(--secondary);
        }
        
        .testimonial-text {
            font-style: italic;
            margin-bottom: 10px;
        }
        
        .testimonial-author {
            font-weight: 600;
            color: var(--primary);
        }
        
        footer {
            background-color: var(--dark-text);
            color: white;
            padding: 40px 0;
            margin-top: 60px;
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-plane"></i> TravelGo
            </a>
            <div class="d-flex">
                <a href="packages.php" class="btn btn-outline-primary me-2">All Packages</a>
                <a href="login.php" class="btn btn-primary">My Account</a>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <div class="hero-section">
        <img src="<?= $p['image'] ?: 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80' ?>" 
             alt="<?= e($p['title']) ?>" 
             class="hero-image">
        <div class="hero-overlay">
            <div class="hero-content">
                <span class="featured-badge">Featured Package</span>
                <h1><?= e($p['title']) ?></h1>
                <p class="lead">Discover an unforgettable journey with our exclusive travel package</p>
                <div class="package-meta">
                    <div class="meta-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Multiple Destinations</span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-clock"></i>
                        <span>Flexible Duration</span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-star"></i>
                        <span>Premium Experience</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="package-container">
        <a href="packages.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Packages
        </a>
        
        <div class="content-wrapper">
            <!-- Left Column: Package Details -->
            <div class="package-details">
                <div class="rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star-half-alt"></i>
                    <span class="ms-2">4.7 (1,234 reviews)</span>
                </div>
                
                <h2 class="section-title">Package Details</h2>
                <div class="package-description">
                    <?= nl2br(e($p['description'])) ?>
                </div>
                
                <div class="package-highlights">
                    <div class="highlight-item">
                        <div class="highlight-icon">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <div class="highlight-content">
                            <h4>Luxury Accommodation</h4>
                            <p>5-star hotels & resorts included</p>
                        </div>
                    </div>
                    
                    <div class="highlight-item">
                        <div class="highlight-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="highlight-content">
                            <h4>All Meals Included</h4>
                            <p>Breakfast, lunch & dinner daily</p>
                        </div>
                    </div>
                    
                    <div class="highlight-item">
                        <div class="highlight-icon">
                            <i class="fas fa-plane"></i>
                        </div>
                        <div class="highlight-content">
                            <h4>Flights Included</h4>
                            <p>Round-trip airfare covered</p>
                        </div>
                    </div>
                    
                    <div class="highlight-item">
                        <div class="highlight-icon">
                            <i class="fas fa-guide"></i>
                        </div>
                        <div class="highlight-content">
                            <h4>Expert Guides</h4>
                            <p>Professional tour guides</p>
                        </div>
                    </div>
                </div>
                
                <div class="info-box">
                    <h5><i class="fas fa-info-circle me-2"></i>Important Information</h5>
                    <p class="mb-0">This package includes all major attractions, transportation between destinations, accommodation, and most meals. Travel insurance is recommended. Flexible cancellation policy applies up to 30 days before departure.</p>
                </div>
                
                <h3 class="section-title">Gallery</h3>
                <div class="image-gallery">
                    <img src="https://images.unsplash.com/photo-1507525428034-b723cf961d3e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=600&q=80" 
                         alt="Beach view" class="gallery-img">
                    <img src="https://images.unsplash.com/photo-1519681393784-d120267933ba?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=600&q=80" 
                         alt="Mountain view" class="gallery-img">
                    <img src="https://images.unsplash.com/photo-1516496636080-14fb876e029d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=600&q=80" 
                         alt="City view" class="gallery-img">
                </div>
                
                <div class="testimonial">
                    <p class="testimonial-text">"This was the most amazing travel experience of my life! Everything was perfectly organized, and the destinations were breathtaking. Highly recommend!"</p>
                    <div class="testimonial-author">- Sarah Johnson, traveled March 2023</div>
                </div>
            </div>
            
            <!-- Right Column: Booking Card -->
            <div class="booking-card">
                <div class="price-tag">$<?= number_format($p['price'], 2) ?><span class="price-unit">/person</span></div>
                
                <form action="book_package.php" method="POST" id="bookingForm">
                    <input type="hidden" name="package_id" value="<?= $p['id'] ?>">
                    
                    <div class="mb-4">
                        <label class="form-label">Number of Travelers</label>
                        <div class="travelers-input">
                            <button type="button" class="travelers-btn" id="decreaseTravelers">-</button>
                            <input type="number" name="travelers" id="travelers" value="1" min="1" class="form-control text-center">
                            <button type="button" class="travelers-btn" id="increaseTravelers">+</button>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Travel Dates</label>
                        <div class="date-inputs">
                            <div>
                                <label class="form-label small">Start Date</label>
                                <input type="date" name="date_start" id="date_start" class="form-control" required>
                            </div>
                            <div>
                                <label class="form-label small">End Date</label>
                                <input type="date" name="date_end" id="date_end" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="total-price">
                        <h5>Total Price</h5>
                        <div class="total-amount" id="totalPrice">$<?= number_format($p['price'], 2) ?></div>
                        <p class="small text-muted mb-0">Includes all taxes and fees</p>
                    </div>
                    
                    <button type="submit" class="btn-book">
                        <i class="fas fa-calendar-check"></i> Book This Package
                    </button>
                    
                    <div class="guarantee-badge">
                        <i class="fas fa-shield-alt"></i> Best Price Guarantee
                    </div>
                    
                    <div class="guarantee-badge mt-2">
                        <i class="fas fa-lock"></i> Secure Booking
                    </div>
                </form>
                
                <div class="mt-4">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        <span>Free cancellation up to 30 days</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        <span>Instant confirmation</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check text-success me-2"></i>
                        <span>24/7 customer support</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h4 class="mb-3"><i class="fas fa-plane"></i> TravelGo</h4>
                    <p>Your trusted partner for unforgettable travel experiences around the world.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p>&copy; 2023 TravelGo. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Calculate total price based on travelers
        const basePrice = <?= $p['price'] ?>;
        const travelersInput = document.getElementById('travelers');
        const totalPriceElement = document.getElementById('totalPrice');
        const decreaseBtn = document.getElementById('decreaseTravelers');
        const increaseBtn = document.getElementById('increaseTravelers');
        
        function updateTotalPrice() {
            const travelers = parseInt(travelersInput.value);
            const total = basePrice * travelers;
            totalPriceElement.textContent = '$' + total.toFixed(2);
        }
        
        // Initialize with correct total
        updateTotalPrice();
        
        // Event listeners for traveler buttons
        decreaseBtn.addEventListener('click', function() {
            let current = parseInt(travelersInput.value);
            if (current > 1) {
                travelersInput.value = current - 1;
                updateTotalPrice();
            }
        });
        
        increaseBtn.addEventListener('click', function() {
            let current = parseInt(travelersInput.value);
            travelersInput.value = current + 1;
            updateTotalPrice();
        });
        
        travelersInput.addEventListener('input', updateTotalPrice);
        
        // Set minimum dates for date inputs
        const today = new Date().toISOString().split('T')[0];
        const dateStartInput = document.getElementById('date_start');
        const dateEndInput = document.getElementById('date_end');
        
        dateStartInput.min = today;
        dateEndInput.min = today;
        
        // Set date end to be at least one day after start
        dateStartInput.addEventListener('change', function() {
            const startDate = new Date(this.value);
            const minEndDate = new Date(startDate);
            minEndDate.setDate(minEndDate.getDate() + 1);
            
            dateEndInput.min = minEndDate.toISOString().split('T')[0];
            
            // If current end date is before new min, update it
            const currentEndDate = new Date(dateEndInput.value);
            if (currentEndDate < minEndDate || !dateEndInput.value) {
                dateEndInput.value = minEndDate.toISOString().split('T')[0];
            }
        });
        
        // Hero image hover effect
        const heroImage = document.querySelector('.hero-image');
        heroImage.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05)';
        });
        
        heroImage.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
        
        // Form validation
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const startDate = new Date(dateStartInput.value);
            const endDate = new Date(dateEndInput.value);
            
            if (endDate <= startDate) {
                e.preventDefault();
                alert('End date must be after start date.');
                dateEndInput.focus();
                return;
            }
            
            // Optional: Show confirmation message
            const travelers = travelersInput.value;
            const total = basePrice * parseInt(travelers);
            const confirmMsg = `Confirm booking for ${travelers} traveler(s) for $${total.toFixed(2)}?`;
            
            if (!confirm(confirmMsg)) {
                e.preventDefault();
            }
        });
        
        // Set default dates (2 weeks from now for start, 3 weeks for end)
        const defaultStart = new Date();
        defaultStart.setDate(defaultStart.getDate() + 14);
        const defaultEnd = new Date(defaultStart);
        defaultEnd.setDate(defaultEnd.getDate() + 7);
        
        dateStartInput.value = defaultStart.toISOString().split('T')[0];
        dateEndInput.value = defaultEnd.toISOString().split('T')[0];
        dateEndInput.min = defaultEnd.toISOString().split('T')[0];
    </script>
</body>
</html>