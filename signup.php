<?php
require 'db.php';
session_start();

// Secure output escape function
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass  = $_POST['password'];
    
    // Set role to 'user' always
    $role = 'user';

    // Validation
    if (!$name) $errors[] = 'Name is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters';

    if (!$errors) {
        // Duplicate email check
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows) {
            $errors[] = "Email already exists";
        } else {
            // Set a default profile picture
            $defaultPic = "default.png"; // This must exist in user/uploads/profile_pics/

            // Insert new user
            $hashed = password_hash($pass, PASSWORD_DEFAULT);

            $insert = $conn->prepare("INSERT INTO users(name, email, password, role, profile_pic) VALUES (?, ?, ?, ?, ?)");
            $insert->bind_param("sssss", $name, $email, $hashed, $role, $defaultPic);
            $insert->execute();

            // AUTO LOGIN — load session
            $_SESSION['user_id']     = $conn->insert_id;
            $_SESSION['name']        = $name;
            $_SESSION['email']       = $email;
            $_SESSION['role']        = $role;
            $_SESSION['profile_pic'] = $defaultPic;

            header("Location: index.php?signup=success");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - TravelGo</title>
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
        
        .signup-container {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }
        
        .signup-wrapper {
            background-color: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            min-height: 600px;
        }
        
        .signup-left {
            background: linear-gradient(rgba(56, 178, 172, 0.85), rgba(56, 178, 172, 0.9)), url('https://images.unsplash.com/photo-1519681393784-d120267933ba?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }
        
        .signup-left::before {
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
        
        .benefit-list {
            list-style: none;
            margin-top: 30px;
        }
        
        .benefit-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            font-size: 16px;
        }
        
        .benefit-list i {
            margin-right: 12px;
            background-color: rgba(255, 255, 255, 0.2);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .signup-right {
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .signup-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .signup-header h2 {
            font-weight: 700;
            color: var(--dark-text);
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .signup-header p {
            color: var(--light-text);
            font-size: 16px;
        }
        
        .form-control {
            padding: 15px 20px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--success);
            box-shadow: 0 0 0 3px rgba(56, 178, 172, 0.1);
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
        
        .btn-signup {
            background: linear-gradient(to right, var(--success), #2c9c96);
            border: none;
            color: white;
            padding: 16px;
            font-weight: 600;
            font-size: 18px;
            border-radius: 10px;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(56, 178, 172, 0.3);
        }
        
        .btn-signup:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(56, 178, 172, 0.4);
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 14px;
        }
        
        .strength-meter {
            height: 5px;
            background-color: var(--border-color);
            border-radius: 3px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .strength-fill {
            height: 100%;
            width: 0%;
            border-radius: 3px;
            transition: width 0.3s;
        }
        
        .terms-check {
            display: flex;
            align-items: flex-start;
            margin-top: 20px;
            margin-bottom: 25px;
        }
        
        .terms-check input {
            margin-top: 5px;
            margin-right: 10px;
        }
        
        .terms-check label {
            font-size: 14px;
            color: var(--light-text);
        }
        
        .terms-check a {
            color: var(--success);
            font-weight: 500;
        }
        
        .signup-footer {
            text-align: center;
            margin-top: 30px;
            color: var(--light-text);
        }
        
        .signup-footer a {
            color: var(--success);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .signup-footer a:hover {
            color: #2c9c96;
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
        
        .alert-danger ul {
            margin-bottom: 0;
        }
        
        /* Floating shapes */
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
            background-color: white;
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
        
        /* Responsive */
        @media (max-width: 992px) {
            .signup-left {
                padding: 40px 30px;
            }
            
            .signup-right {
                padding: 40px 30px;
            }
            
            .welcome-text {
                font-size: 30px;
            }
        }
        
        @media (max-width: 768px) {
            .signup-wrapper {
                margin: 20px;
            }
            
            .signup-left {
                border-radius: 20px 20px 0 0;
            }
            
            .signup-right {
                border-radius: 0 0 20px 20px;
            }
            
            .welcome-text {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>
    <div class="signup-container">
        <div class="signup-wrapper">
            <div class="row g-0">
                <!-- Left side with branding -->
                <div class="col-lg-6">
                    <div class="signup-left">
                        <div class="floating-shapes">
                            <div class="shape shape-1"></div>
                            <div class="shape shape-2"></div>
                            <div class="shape shape-3"></div>
                        </div>
                        
                        <div class="logo">
                            <i class="fas fa-plane"></i> TravelGo
                        </div>
                        
                        <h1 class="welcome-text">Join Our Travel Community</h1>
                        <p>Create an account to unlock personalized travel experiences, exclusive deals, and seamless trip planning.</p>
                        
                        <ul class="benefit-list">
                            <li><i class="fas fa-star"></i> Exclusive member-only deals</li>
                            <li><i class="fas fa-map-marked-alt"></i> Personalized travel recommendations</li>
                            <li><i class="fas fa-heart"></i> Save favorite destinations</li>
                            <li><i class="fas fa-concierge-bell"></i> 24/7 premium support</li>
                            <li><i class="fas fa-bolt"></i> Faster booking experience</li>
                        </ul>
                        
                        <div class="mt-4">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-shield-alt fa-2x"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Secure & Trusted</h5>
                                    <p class="small mb-0">Your data is protected with bank-level security</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Right side with signup form -->
                <div class="col-lg-6">
                    <div class="signup-right">
                        <div class="signup-header">
                            <h2>Create Account</h2>
                            <p>Start your journey with TravelGo</p>
                        </div>
                        
                        <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $e): ?>
                                        <li><?= e($e) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="signupForm">
                            <div class="mb-4">
                                <label class="form-label">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" name="name" class="form-control with-icon" placeholder="Enter your full name" required 
                                           value="<?= e($_POST['name'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control with-icon" placeholder="Enter your email" required 
                                           value="<?= e($_POST['email'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" id="password" class="form-control with-icon" placeholder="Create a password (min 8 characters)" required>
                                    <span class="input-group-text" style="cursor: pointer;" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </span>
                                </div>
                                <div class="password-strength">
                                    <div class="d-flex justify-content-between">
                                        <span id="strengthText">Password strength: </span>
                                        <span id="strengthScore"></span>
                                    </div>
                                    <div class="strength-meter">
                                        <div class="strength-fill" id="strengthFill"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Hidden input for role (always set to 'user') -->
                            <input type="hidden" name="role" value="user">
                            
                            <div class="mb-4">
                                <div class="d-flex align-items-center p-3 border rounded bg-light">
                                    <i class="fas fa-user-check fa-2x text-success me-3"></i>
                                    <div>
                                        <h6 class="mb-1">Account Type: <strong>Traveler</strong></h6>
                                        <p class="small mb-0 text-muted">All accounts are created as regular users. Special access requires administrator approval.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="terms-check">
                                <input type="checkbox" id="terms" name="terms" required>
                                <label for="terms">
                                    I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>. I understand that TravelGo may send me communications related to my account.
                                </label>
                            </div>
                            
                            <div class="d-grid mb-4">
                                <button type="submit" class="btn btn-signup">
                                    <i class="fas fa-user-plus me-2"></i> Create Account
                                </button>
                            </div>
                        </form>
                        
                        <div class="signup-footer">
                            <p>Already have an account? <a href="login.php">Log in here</a></p>
                            <p class="small mt-2">By creating an account, you can manage bookings across all your devices</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password visibility toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthText = document.getElementById('strengthText');
            const strengthScore = document.getElementById('strengthScore');
            const strengthFill = document.getElementById('strengthFill');
            
            let score = 0;
            let fillWidth = 0;
            let text = 'Password strength: ';
            let scoreText = '';
            let color = '#e53e3e'; // red
            
            // Length check
            if (password.length >= 8) score++;
            if (password.length >= 12) score++;
            
            // Complexity checks
            if (/[A-Z]/.test(password)) score++; // uppercase
            if (/[a-z]/.test(password)) score++; // lowercase
            if (/[0-9]/.test(password)) score++; // numbers
            if (/[^A-Za-z0-9]/.test(password)) score++; // special characters
            
            // Determine strength
            if (password.length === 0) {
                text = 'Enter a password';
                scoreText = '';
                fillWidth = 0;
            } else if (score <= 2) {
                text = 'Password strength: Weak';
                scoreText = 'Weak';
                fillWidth = 33;
                color = '#e53e3e';
            } else if (score <= 4) {
                text = 'Password strength: Fair';
                scoreText = 'Fair';
                fillWidth = 66;
                color = '#d69e2e';
            } else {
                text = 'Password strength: Strong';
                scoreText = 'Strong';
                fillWidth = 100;
                color = '#38a169';
            }
            
            strengthText.textContent = text;
            strengthScore.textContent = scoreText;
            strengthScore.style.color = color;
            strengthFill.style.width = fillWidth + '%';
            strengthFill.style.backgroundColor = color;
        });
        
        // Form validation
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const terms = document.getElementById('terms').checked;
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long.');
                return;
            }
            
            if (!terms) {
                e.preventDefault();
                alert('You must agree to the Terms of Service and Privacy Policy.');
                return;
            }
        });
        
        // Floating shapes animation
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
                let speed = 0.01 + (index * 0.005);
                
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