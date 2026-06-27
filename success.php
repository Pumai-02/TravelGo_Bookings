<?php
require 'db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get booking details from POST data or redirect
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: packages.php");
    exit();
}

// Get form data
$package_id = (int) $_POST['package_id'];
$travelers = (int) $_POST['travelers'];
$date_start = $_POST['date_start'];
$date_end = $_POST['date_end'];

// Get package details
$stmt = $conn->prepare("SELECT * FROM packages WHERE id = ?");
$stmt->bind_param("i", $package_id);
$stmt->execute();
$package = $stmt->get_result()->fetch_assoc();

if (!$package) {
    header("Location: packages.php");
    exit();
}

// Calculate total price
$total_price = $package['price'] * $travelers;

// Insert booking into database
$user_id = $_SESSION['user_id'];
$booking_date = date('Y-m-d H:i:s');
$status = 'confirmed'; // confirmed, pending, cancelled

$stmt = $conn->prepare("INSERT INTO bookings (user_id, package_id, travelers, date_start, date_end, total_price, booking_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iiissdss", $user_id, $package_id, $travelers, $date_start, $date_end, $total_price, $booking_date, $status);

if ($stmt->execute()) {
    $booking_id = $conn->insert_id;
    $booking_success = true;
} else {
    $booking_success = false;
}

// Function to escape output
function e($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, 'UTF-8'); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - TravelGo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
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
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
            color: var(--primary);
        }
        
        .success-container {
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
        }
        
        .success-card {
            background: white;
            border-radius: 25px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .success-header {
            background: linear-gradient(135deg, var(--success), #2c9c96);
            color: white;
            padding: 50px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .success-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 45px;
            color: var(--success);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            position: relative;
            animation: bounce 1s ease;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-20px);}
            60% {transform: translateY(-10px);}
        }
        
        .success-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 15px;
            position: relative;
        }
        
        .success-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
            position: relative;
        }
        
        .success-body {
            padding: 50px;
        }
        
        .booking-summary {
            background-color: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
            border: 2px dashed var(--border-color);
        }
        
        .booking-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 25px;
            color: var(--dark-text);
            position: relative;
            padding-bottom: 10px;
        }
        
        .booking-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            border-radius: 3px;
        }
        
        .booking-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .detail-item:hover {
            transform: translateY(-5px);
        }
        
        .detail-icon {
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
        
        .detail-content h4 {
            font-size: 0.9rem;
            margin-bottom: 5px;
            color: var(--light-text);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .detail-content p {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark-text);
            margin: 0;
        }
        
        .total-price {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            border: 2px solid var(--success);
        }
        
        .total-price h4 {
            font-size: 1rem;
            margin-bottom: 10px;
            color: var(--light-text);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .total-amount {
            font-size: 3rem;
            font-weight: 700;
            color: var(--success);
            margin-bottom: 10px;
        }
        
        .total-note {
            font-size: 0.9rem;
            color: var(--light-text);
        }
        
        .next-steps {
            margin-bottom: 40px;
        }
        
        .steps-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 25px;
            color: var(--dark-text);
            position: relative;
            padding-bottom: 10px;
        }
        
        .steps-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            border-radius: 3px;
        }
        
        .steps-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .step-item {
            text-align: center;
            padding: 25px 15px;
            background-color: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            transition: transform 0.3s;
        }
        
        .step-item:hover {
            transform: translateY(-5px);
        }
        
        .step-number {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 auto 20px;
        }
        
        .step-item h4 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--dark-text);
        }
        
        .step-item p {
            font-size: 0.95rem;
            color: var(--light-text);
            margin-bottom: 0;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 200px;
            text-decoration: none;
        }
        
        .btn-primary-action {
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            box-shadow: 0 8px 20px rgba(58, 134, 255, 0.3);
        }
        
        .btn-primary-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(58, 134, 255, 0.4);
            color: white;
        }
        
        .btn-secondary-action {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .btn-secondary-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            background-color: #f8f9fa;
            color: var(--primary);
        }
        
        .btn-action i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        .confirmation-code {
            background-color: #f0f9ff;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            margin-top: 30px;
            border: 1px solid var(--border-color);
        }
        
        .confirmation-title {
            font-size: 1rem;
            margin-bottom: 10px;
            color: var(--light-text);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .confirmation-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            font-family: monospace;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }
        
        .confirmation-note {
            font-size: 0.9rem;
            color: var(--light-text);
            max-width: 600px;
            margin: 0 auto;
        }
        
        @media (max-width: 768px) {
            .success-body {
                padding: 30px 20px;
            }
            
            .success-header {
                padding: 40px 20px;
            }
            
            .success-header h1 {
                font-size: 2.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                width: 100%;
            }
            
            .booking-details {
                grid-template-columns: 1fr;
            }
        }
        
        .error-container {
            text-align: center;
            padding: 60px 40px;
        }
        
        .error-icon {
            width: 100px;
            height: 100px;
            background: #fed7d7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 45px;
            color: #e53e3e;
        }
        
        .error-container h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #e53e3e;
        }
        
        .error-container p {
            font-size: 1.2rem;
            color: var(--light-text);
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            overflow: hidden;
            z-index: 0;
        }
        
        .shape {
            position: absolute;
            border-radius: 50%;
            opacity: 0.1;
        }
        
        .shape-1 {
            width: 80px;
            height: 80px;
            background-color: white;
            top: 10%;
            right: 10%;
            animation: float 6s ease-in-out infinite;
        }
        
        .shape-2 {
            width: 60px;
            height: 60px;
            background-color: white;
            bottom: 20%;
            left: 10%;
            animation: float 8s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
    </style>
</head>

<body>
    <div class="success-container">
        
        <?php if ($booking_success): ?>
        
        <div class="success-card">
            <!-- Success Header -->
            <div class="success-header">
                <div class="floating-shapes">
                    <div class="shape shape-1"></div>
                    <div class="shape shape-2"></div>
                </div>
                <div class="success-icon">
                    <i class="fas fa-check"></i>
                </div>
                <h1>Booking Confirmed!</h1>
                <p>Your travel adventure is now officially booked. We've sent a confirmation email with all the details.</p>
            </div>
            
            <!-- Success Body -->
            <div class="success-body">
                <!-- Booking Summary -->
                <div class="booking-summary">
                    <h2 class="booking-title">Booking Summary</h2>
                    
                    <div class="booking-details">
                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-map-marked-alt"></i>
                            </div>
                            <div class="detail-content">
                                <h4>Destination</h4>
                                <p><?= e($package['title']) ?></p>
                            </div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="detail-content">
                                <h4>Travel Dates</h4>
                                <p><?= date('M d, Y', strtotime($date_start)) ?> - <?= date('M d, Y', strtotime($date_end)) ?></p>
                            </div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-user-friends"></i>
                            </div>
                            <div class="detail-content">
                                <h4>Travelers</h4>
                                <p><?= $travelers ?> <?= $travelers == 1 ? 'Person' : 'People' ?></p>
                            </div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div class="detail-content">
                                <h4>Booking ID</h4>
                                <p>#<?= str_pad($booking_id, 6, '0', STR_PAD_LEFT) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="total-price">
                        <h4>Total Amount</h4>
                        <div class="total-amount">$<?= number_format($total_price, 2) ?></div>
                        <p class="total-note">Includes all taxes and booking fees</p>
                    </div>
                </div>
                
                <!-- Confirmation Code -->
                <div class="confirmation-code">
                    <h4 class="confirmation-title">Confirmation Code</h4>
                    <div class="confirmation-number">TRV<?= strtoupper(substr(md5($booking_id . $user_id), 0, 8)) ?></div>
                    <p class="confirmation-note">Please keep this code for your records. You'll need it for any inquiries about your booking.</p>
                </div>
                
                <!-- Next Steps -->
                <div class="next-steps">
                    <h2 class="steps-title">What's Next?</h2>
                    
                    <div class="steps-list">
                        <div class="step-item">
                            <div class="step-number">1</div>
                            <h4>Check Your Email</h4>
                            <p>We've sent a detailed itinerary and booking confirmation to your email address.</p>
                        </div>
                        
                        <div class="step-item">
                            <div class="step-number">2</div>
                            <h4>Prepare Documents</h4>
                            <p>Make sure your passport and any required visas are valid for your travel dates.</p>
                        </div>
                        
                        <div class="step-item">
                            <div class="step-number">3</div>
                            <h4>24/7 Support</h4>
                            <p>Our travel experts are available round the clock to assist with any questions.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="my_bookings.php" class="btn-action btn-primary-action">
                        <i class="fas fa-suitcase"></i> View My Bookings
                    </a>
                    
                    <a href="packages.php" class="btn-action btn-secondary-action">
                        <i class="fas fa-search"></i> Explore More Packages
                    </a>
                    
                    <a href="index.php" class="btn-action btn-secondary-action">
                        <i class="fas fa-home"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        
        <!-- Error State -->
        <div class="success-card">
            <div class="error-container">
                <div class="error-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h1>Booking Failed</h1>
                <p>We encountered an issue while processing your booking. Please try again or contact our support team if the problem persists.</p>
                
                <div class="action-buttons">
                    <a href="package_details.php?id=<?= $package_id ?>" class="btn-action btn-primary-action">
                        <i class="fas fa-arrow-left"></i> Try Again
                    </a>
                    
                    <a href="packages.php" class="btn-action btn-secondary-action">
                        <i class="fas fa-search"></i> Browse Packages
                    </a>
                </div>
            </div>
        </div>
        
        <?php endif; ?>
        
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Confetti effect for success
        function createConfetti() {
            const confettiCount = 100;
            const confettiContainer = document.querySelector('.success-header');
            
            for (let i = 0; i < confettiCount; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.position = 'absolute';
                confetti.style.width = '10px';
                confetti.style.height = '10px';
                confetti.style.backgroundColor = getRandomColor();
                confetti.style.borderRadius = '50%';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.top = '-20px';
                confetti.style.opacity = '0.7';
                confetti.style.zIndex = '1';
                
                confettiContainer.appendChild(confetti);
                
                // Animation
                const animation = confetti.animate([
                    { transform: 'translateY(0) rotate(0deg)', opacity: 0.7 },
                    { transform: `translateY(${window.innerHeight * 0.8}px) rotate(${360 + Math.random() * 360}deg)`, opacity: 0 }
                ], {
                    duration: 2000 + Math.random() * 2000,
                    easing: 'cubic-bezier(0.215, 0.61, 0.355, 1)'
                });
                
                // Remove after animation
                animation.onfinish = () => confetti.remove();
            }
        }
        
        function getRandomColor() {
            const colors = ['#3a86ff', '#ff9e00', '#38b2ac', '#ff006e', '#8338ec'];
            return colors[Math.floor(Math.random() * colors.length)];
        }
        
        // Trigger confetti on page load if booking was successful
        <?php if ($booking_success): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // Small delay for better visual effect
            setTimeout(createConfetti, 300);
            
            // Print booking confirmation automatically (optional)
            // window.print();
        });
        
        // Add floating animation to shapes
        const shapes = document.querySelectorAll('.shape');
        shapes.forEach((shape, index) => {
            // Random initial position for shapes
            const randomX = Math.random() * 80 + 10;
            const randomY = Math.random() * 80 + 10;
            
            shape.style.left = `${randomX}%`;
            shape.style.top = `${randomY}%`;
        });
        <?php endif; ?>
        
        // Add CSS for confetti
        const style = document.createElement('style');
        style.textContent = `
            @keyframes float {
                0%, 100% { transform: translateY(0) rotate(0deg); }
                50% { transform: translateY(-20px) rotate(180deg); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>