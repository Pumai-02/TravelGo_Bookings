<?php
// cancellation_confirmation.php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if cancellation was just processed
if (!isset($_SESSION['cancelled_booking'])) {
    header("Location: my_bookings.php");
    exit();
}

$booking = $_SESSION['cancelled_booking'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancellation Confirmation - TravelGo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #3a86ff;
            --primary-dark: #2667cc;
            --danger: #ef4444;
            --warning: #f59e0b;
            --success: #10b981;
            --light-bg: #f8f9fa;
            --dark-text: #2d3748;
            --light-text: #718096;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .confirmation-card {
            background: white;
            border-radius: 20px;
            border: none;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            margin: 50px auto;
            overflow: hidden;
        }
        
        .confirmation-header {
            background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
            color: white;
            padding: 50px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .confirmation-icon {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 50px;
            color: var(--warning);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .details-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin: 20px 0;
            border-left: 5px solid var(--warning);
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .refund-card {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin: 20px 0;
            text-align: center;
        }
        
        .refund-amount {
            font-size: 48px;
            font-weight: bold;
            margin: 20px 0;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
            border: none;
            color: white;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-warning:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(245, 158, 11, 0.4);
            color: white;
        }
        
        .btn-outline-primary {
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-outline-primary:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-3px);
        }
        
        .btn-outline-success {
            border: 2px solid var(--success);
            color: var(--success);
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-outline-success:hover {
            background: var(--success);
            color: white;
            transform: translateY(-3px);
        }
        
        .refund-timeline {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            position: relative;
        }
        
        .refund-timeline::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 50px;
            right: 50px;
            height: 3px;
            background: rgba(255, 255, 255, 0.3);
            z-index: 1;
        }
        
        .timeline-step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        
        .step-icon {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: var(--success);
            font-weight: bold;
        }
        
        .step-text {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.9);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(to right, var(--primary), var(--primary-dark));">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-plane me-2"></i>TravelGo
            </a>
            <div class="d-flex align-items-center">
                <a href="my_bookings.php" class="btn btn-outline-light me-2">
                    <i class="fas fa-suitcase me-2"></i>My Bookings
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="confirmation-card">
            <!-- Header -->
            <div class="confirmation-header">
                <div class="confirmation-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h1 class="fw-bold mb-3">Booking Cancelled</h1>
                <p class="lead mb-0">Your booking has been successfully cancelled</p>
            </div>
            
            <!-- Body -->
            <div class="p-4 p-md-5">
                <!-- Success Message -->
                <div class="alert alert-success d-flex align-items-center">
                    <i class="fas fa-check-circle fa-2x me-3"></i>
                    <div>
                        <h5 class="fw-bold mb-1">Cancellation Complete</h5>
                        <p class="mb-0">Booking #<?= $booking['booking_id'] ?> has been cancelled successfully.</p>
                    </div>
                </div>
                
                <!-- Cancellation Details -->
                <div class="details-card">
                    <h4 class="fw-bold mb-4">
                        <i class="fas fa-info-circle me-2"></i>Cancellation Details
                    </h4>
                    
                    <div class="detail-row">
                        <span><i class="fas fa-hashtag me-2"></i><strong>Booking Reference</strong></span>
                        <span class="fw-bold">#<?= $booking['booking_id'] ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span><i class="fas fa-map-marker-alt me-2"></i><strong>Destination</strong></span>
                        <span><?= htmlspecialchars($booking['destination']) ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span><i class="fas fa-calendar-times me-2"></i><strong>Cancellation Date</strong></span>
                        <span><?= $booking['cancellation_date'] ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span><i class="fas fa-dollar-sign me-2"></i><strong>Original Amount</strong></span>
                        <span class="fw-bold">$<?= number_format($booking['total'], 2) ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span><i class="fas fa-percentage me-2"></i><strong>Refund Rate</strong></span>
                        <span class="fw-bold"><?= $booking['refund_percentage'] ?>%</span>
                    </div>
                </div>
                
                <!-- Refund Information -->
                <div class="refund-card">
                    <h4 class="fw-bold mb-3">
                        <i class="fas fa-money-bill-wave me-2"></i>Refund Information
                    </h4>
                    <p class="mb-4">Your refund is being processed and will be credited to your original payment method</p>
                    
                    <div class="refund-amount">
                        $<?= number_format($booking['refund_amount'], 2) ?>
                    </div>
                    
                    <p class="mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        <?= $booking['refund_percentage'] === 100 
                            ? 'Full refund as cancellation was made more than 7 days before departure.' 
                            : 'Partial refund (80%) as cancellation was made within 7 days of departure.' ?>
                    </p>
                    
                    <!-- Refund Timeline -->
                    <div class="refund-timeline">
                        <div class="timeline-step">
                            <div class="step-icon">1</div>
                            <div class="step-text">Cancellation Confirmed</div>
                        </div>
                        <div class="timeline-step">
                            <div class="step-icon">2</div>
                            <div class="step-text">Refund Initiated</div>
                        </div>
                        <div class="timeline-step">
                            <div class="step-icon">3</div>
                            <div class="step-text">Processing</div>
                        </div>
                        <div class="timeline-step">
                            <div class="step-icon">4</div>
                            <div class="step-text">Funds Returned</div>
                        </div>
                    </div>
                </div>
                
                <!-- What Happens Next -->
                <div class="alert alert-info">
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-clock me-2"></i>What Happens Next?
                    </h5>
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="mb-3 mb-md-0">
                                <li>Refund initiated to your original payment method</li>
                                <li>Email confirmation sent with refund details</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul>
                                <li>5-7 business days for refund to appear</li>
                                <li>Contact support if not received within 10 days</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Email Notification -->
                <div class="alert alert-light border">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-envelope fa-2x me-3 text-primary"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Email Sent</h6>
                            <p class="mb-0">A detailed cancellation confirmation has been sent to your registered email address.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="my_bookings.php" class="btn btn-warning">
                        <i class="fas fa-suitcase me-2"></i>View My Bookings
                    </a>
                    <a href="destinations.php" class="btn btn-outline-primary">
                        <i class="fas fa-globe-americas me-2"></i>Book New Trip
                    </a>
                    <a href="index.php" class="btn btn-outline-success">
                        <i class="fas fa-home me-2"></i>Back to Home
                    </a>
                </div>
                
                <!-- Print Option -->
                <div class="text-center mt-4">
                    <button onclick="window.print()" class="btn btn-link text-decoration-none">
                        <i class="fas fa-print me-2"></i>Print Cancellation Confirmation
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-plane-departure me-2"></i>TravelGo
                    </h5>
                    <p class="small mb-0">Need help? Our support team is available 24/7.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="mb-2">
                        <i class="fas fa-phone me-2"></i>+1 (800) TRAVEL-GO<br>
                        <i class="fas fa-envelope ms-3 me-2"></i>support@travelgo.com
                    </p>
                    <p class="small mb-0">© 2023 TravelGo. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <?php 
    // Clear the session data after displaying
    unset($_SESSION['cancelled_booking']); 
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add animation to refund amount
        document.addEventListener('DOMContentLoaded', function() {
            const refundAmount = document.querySelector('.refund-amount');
            refundAmount.style.transform = 'scale(0.5)';
            refundAmount.style.opacity = '0';
            
            setTimeout(() => {
                refundAmount.style.transition = 'all 0.8s ease';
                refundAmount.style.transform = 'scale(1)';
                refundAmount.style.opacity = '1';
            }, 300);
            
            // Animate timeline steps
            const timelineSteps = document.querySelectorAll('.timeline-step');
            timelineSteps.forEach((step, index) => {
                step.style.opacity = '0';
                step.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    step.style.transition = 'all 0.5s ease';
                    step.style.opacity = '1';
                    step.style.transform = 'translateY(0)';
                }, 500 + (index * 200));
            });
            
            // Print styles
            const printStyles = `
                @media print {
                    .navbar, .action-buttons, .footer, button {
                        display: none !important;
                    }
                    body {
                        background: white !important;
                    }
                    .confirmation-card {
                        box-shadow: none !important;
                        border: 1px solid #ddd !important;
                        margin: 0 !important;
                    }
                    .refund-timeline::before {
                        background: #ddd !important;
                    }
                }
            `;
            
            const styleSheet = document.createElement("style");
            styleSheet.type = "text/css";
            styleSheet.innerText = printStyles;
            document.head.appendChild(styleSheet);
            
            // Auto redirect after 30 seconds
            setTimeout(() => {
                window.location.href = 'my_bookings.php';
            }, 30000);
        });
    </script>
</body>
</html>