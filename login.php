<?php
session_start();
require 'db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Fetch user by email
    $sql = "SELECT id, name, email, password, role, profile_pic FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    // Check if user found
    if ($stmt->num_rows > 0) {

        $stmt->bind_result($id, $name, $email_db, $hashed_password, $role, $profile_pic);
        $stmt->fetch();

        // Check password
        if (password_verify($password, $hashed_password)) {

            // Store permanent session values
            $_SESSION['user_id'] = $id;
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email_db;
            $_SESSION['role'] = $role;
            $_SESSION['profile_pic'] = $profile_pic;   // <-- crucial for navbar

            // Redirect based on role
            if ($role === "admin") {
                header("Location: admin/dashboard.php");
            } elseif ($role === "staff") {
                header("Location: staff/dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit();

        } else {
            $error = "Incorrect password.";
        }

    } else {
        $error = "Email not found.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TravelGo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #3a86ff;
            --primary-dark: #2667cc;
            --secondary: #ff9e00;
            --light-bg: #f8f9fa;
            --dark-text: #2d3748;
            --light-text: #718096;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            color: var(--dark-text);
            overflow-x: hidden;
        }
        
        .login-container {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }
        
        .login-wrapper {
            background-color: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            min-height: 600px;
        }
        
        .login-left {
            background: linear-gradient(rgba(58, 134, 255, 0.85), rgba(58, 134, 255, 0.9)), url('https://images.unsplash.com/photo-1488646953014-85cb44e25828?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }
        
        .login-left::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            position: relative;
        }
        
        .logo i {
            margin-right: 10px;
            font-size: 32px;
        }
        
        .welcome-text {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.2;
        }
        
        .feature-list {
            list-style: none;
            margin-top: 30px;
        }
        
        .feature-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            font-size: 16px;
        }
        
        .feature-list i {
            margin-right: 12px;
            background-color: rgba(255, 255, 255, 0.2);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-right {
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .login-header h2 {
            font-weight: 700;
            color: var(--dark-text);
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .login-header p {
            color: var(--light-text);
            font-size: 16px;
        }
        
        .form-control {
            padding: 15px 20px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.1);
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--dark-text);
        }
        
        .input-group-text {
            background-color: transparent;
            border-right: 0;
        }
        
        .form-control.with-icon {
            border-left: 0;
            padding-left: 5px;
        }
        
        .btn-login {
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            border: none;
            color: white;
            padding: 16px;
            font-weight: 600;
            font-size: 18px;
            border-radius: 10px;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(58, 134, 255, 0.3);
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(58, 134, 255, 0.4);
        }
        
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 25px 0;
            color: var(--light-text);
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .divider span {
            padding: 0 15px;
        }
        
        .social-login {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .social-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e2e8f0;
            color: var(--dark-text);
            font-size: 20px;
            transition: all 0.3s;
        }
        
        .social-btn:hover {
            transform: translateY(-3px);
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .login-footer {
            text-align: center;
            margin-top: 30px;
            color: var(--light-text);
        }
        
        .login-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .login-footer a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        
        .alert-danger {
            background-color: #fed7d7;
            border: none;
            color: #9b2c2c;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 25px;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .login-left {
                padding: 40px 30px;
            }
            
            .login-right {
                padding: 40px 30px;
            }
            
            .welcome-text {
                font-size: 30px;
            }
        }
        
        @media (max-width: 768px) {
            .login-wrapper {
                margin: 20px;
            }
            
            .login-left {
                border-radius: 20px 20px 0 0;
            }
            
            .login-right {
                border-radius: 0 0 20px 20px;
            }
            
            .welcome-text {
                font-size: 28px;
            }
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
            background-color: var(--secondary);
            top: 10%;
            right: 15%;
        }
        
        .shape-2 {
            width: 60px;
            height: 60px;
            background-color: var(--primary);
            bottom: 20%;
            left: 10%;
        }
        
        .shape-3 {
            width: 40px;
            height: 40px;
            background-color: #ff006e;
            top: 60%;
            right: 20%;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-wrapper">
            <div class="row g-0">
                <!-- Left side with branding -->
                <div class="col-lg-6">
                    <div class="login-left">
                        <div class="floating-shapes">
                            <div class="shape shape-1"></div>
                            <div class="shape shape-2"></div>
                            <div class="shape shape-3"></div>
                        </div>
                        
                        <div class="logo">
                            <i class="fas fa-plane"></i> TravelGo
                        </div>
                        
                        <h1 class="welcome-text">Discover Your Next Adventure</h1>
                        <p>Login to access personalized travel recommendations, exclusive deals, and manage your bookings.</p>
                        
                        <ul class="feature-list">
                            <li><i class="fas fa-check-circle"></i> Access exclusive travel deals</li>
                            <li><i class="fas fa-check-circle"></i> Personalized trip recommendations</li>
                            <li><i class="fas fa-check-circle"></i> Manage bookings and itineraries</li>
                            <li><i class="fas fa-check-circle"></i> 24/7 customer support</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Right side with login form -->
                <div class="col-lg-6">
                    <div class="login-right">
                        <div class="login-header">
                            <h2>Welcome Back</h2>
                            <p>Sign in to your TravelGo account</p>
                        </div>
                        
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-4">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control with-icon" placeholder="Enter your email" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" class="form-control with-icon" placeholder="Enter your password" required>
                                </div>
                                <div class="text-end mt-2">
                                    <a href="forgot-password.php" class="small">Forgot password?</a>
                                </div>
                            </div>
                            
                            <div class="d-grid mb-4">
                                <button type="submit" class="btn btn-login">
                                    <i class="fas fa-sign-in-alt me-2"></i> Login
                                </button>
                            </div>
                            
                            <div class="divider">
                                <span>Or continue with</span>
                            </div>
                            
                            <div class="social-login">
                                <a href="#" class="social-btn">
                                    <i class="fab fa-google"></i>
                                </a>
                                <a href="#" class="social-btn">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="#" class="social-btn">
                                    <i class="fab fa-twitter"></i>
                                </a>
                                <a href="#" class="social-btn">
                                    <i class="fab fa-apple"></i>
                                </a>
                            </div>
                        </form>
                        
                        <div class="login-footer">
                            <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
                            <p class="small mt-2">By logging in, you agree to our <a href="#">Terms & Conditions</a> and <a href="#">Privacy Policy</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple animation for floating shapes
        document.addEventListener('DOMContentLoaded', function() {
            const shapes = document.querySelectorAll('.shape');
            
            shapes.forEach((shape, index) => {
                // Random initial position for shapes
                const randomX = Math.random() * 80 + 10;
                const randomY = Math.random() * 80 + 10;
                
                shape.style.left = `${randomX}%`;
                shape.style.top = `${randomY}%`;
                
                // Animate shapes
                animateShape(shape, index);
            });
            
            function animateShape(shape, index) {
                let x = parseFloat(shape.style.left);
                let y = parseFloat(shape.style.top);
                let xDirection = Math.random() > 0.5 ? 1 : -1;
                let yDirection = Math.random() > 0.5 ? 1 : -1;
                let speed = 0.02 + (index * 0.005);
                
                function moveShape() {
                    x += xDirection * speed;
                    y += yDirection * speed;
                    
                    // Bounce off edges
                    if (x <= 5 || x >= 85) xDirection *= -1;
                    if (y <= 5 || y >= 85) yDirection *= -1;
                    
                    shape.style.left = `${x}%`;
                    shape.style.top = `${y}%`;
                    
                    requestAnimationFrame(moveShape);
                }
                
                moveShape();
            }
        });
    </script>
</body>
</html>