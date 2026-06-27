<?php
session_start();
require '../db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Fetch current user info
$sql = "SELECT name, email, profile_pic FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $profile_pic = $user['profile_pic']; // keep old if new not uploaded

    // Handle file upload
    if (!empty($_FILES['profile_pic']['name'])) {

        $fileName = time() . "_" . basename($_FILES['profile_pic']['name']);
        $targetDir = "../uploads/profile_pics/";
        $targetFile = $targetDir . $fileName;

        // Move uploaded file
        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetFile)) {
            $profile_pic = $fileName;
        } else {
            $error = "Failed to upload image.";
        }
    }

    // Update database
    $sql = "UPDATE users SET name = ?, email = ?, profile_pic = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $name, $email, $profile_pic, $user_id);

    if ($stmt->execute()) {
        $success = "Profile updated successfully!";

        // Update SESSION also
        $_SESSION['name'] = $name;
        $_SESSION['email'] = $email;
        $_SESSION['profile_pic'] = $profile_pic;

        // Reload user data
        $user['name'] = $name;
        $user['email'] = $email;
        $user['profile_pic'] = $profile_pic;

    } else {
        $error = "Something went wrong.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | TravelGo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3a86ff;
            --secondary-color: #8338ec;
            --accent-color: #ff006e;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #38b000;
            --warning-color: #ffbe0b;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            min-height: 100vh;
            padding-bottom: 40px;
        }
        
        .profile-header {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px 0;
            border-radius: 0 0 20px 20px;
            margin-bottom: 40px;
            box-shadow: 0 4px 12px rgba(58, 134, 255, 0.2);
        }
        
        .profile-card {
            background: white;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
            border: none;
        }
        
        .profile-card:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
            transform: translateY(-5px);
        }
        
        .profile-pic-container {
            position: relative;
            display: inline-block;
            margin-bottom: 20px;
        }
        
        .profile-pic {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }
        
        .profile-pic:hover {
            transform: scale(1.05);
        }
        
        .upload-overlay {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--accent-color);
            color: white;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 10px rgba(255, 0, 110, 0.3);
        }
        
        .upload-overlay:hover {
            background: #e0005e;
            transform: scale(1.1);
        }
        
        .form-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border: 1.5px solid #e1e5eb;
            border-radius: 10px;
            padding: 12px 15px;
            transition: var(--transition);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(58, 134, 255, 0.15);
        }
        
        .btn-primary {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(58, 134, 255, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(90deg, #2a75ff, #7328e0);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(58, 134, 255, 0.4);
        }
        
        .btn-secondary {
            background: #f1f3f5;
            color: #495057;
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }
        
        .section-title {
            color: var(--dark-color);
            font-weight: 700;
            position: relative;
            padding-bottom: 10px;
            margin-bottom: 25px;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 2px;
        }
        
        .profile-info-item {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px;
            background: #f9fafb;
            border-radius: 10px;
            transition: var(--transition);
        }
        
        .profile-info-item:hover {
            background: #f0f4f8;
        }
        
        .profile-info-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.2rem;
        }
        
        .file-input-container {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }
        
        .file-input-container input[type=file] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-input-label {
            display: block;
            padding: 12px 20px;
            background: #f8f9fa;
            border: 2px dashed #ced4da;
            border-radius: 10px;
            text-align: center;
            color: #6c757d;
            transition: var(--transition);
            cursor: pointer;
        }
        
        .file-input-label:hover {
            background: #e9ecef;
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        
        .back-home-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            padding: 8px 0;
        }
        
        .back-home-btn:hover {
            color: var(--secondary-color);
            transform: translateX(-5px);
        }
        
        .profile-stats {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            display: block;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        @media (max-width: 768px) {
            .profile-pic {
                width: 130px;
                height: 130px;
            }
            
            .upload-overlay {
                width: 40px;
                height: 40px;
                bottom: 5px;
                right: 5px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="profile-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold"><i class="fas fa-user-circle me-2"></i>My Profile</h1>
                    <p class="lead mb-0">Manage your personal information and preferences</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="/WU/travelgo/index.php" class="back-home-btn">
                        <i class="fas fa-arrow-left me-1"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Left Column: Profile Picture & Stats -->
            <div class="col-lg-4 mb-4">
                <!-- Profile Picture Card -->
                <div class="profile-card p-4 text-center mb-4">
                    <div class="profile-pic-container">
                        <?php
                        $pic = $user['profile_pic'] ? "../uploads/profile_pics/" . $user['profile_pic'] : "../uploads/default.png";
                        ?>
                        <img src="<?= $pic ?>" class="profile-pic" id="profileImage" alt="Profile Picture">
                        <div class="upload-overlay" onclick="document.getElementById('profilePicInput').click()">
                            <i class="fas fa-camera"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-1"><?= htmlspecialchars($user['name']) ?></h4>
                    <p class="text-muted mb-3"><?= htmlspecialchars($user['email']) ?></p>
                    <div class="d-grid">
                        <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('profilePicInput').click()">
                            <i class="fas fa-upload me-2"></i>Change Photo
                        </button>
                    </div>
                </div>
                
                <!-- Quick Stats Card -->
                <div class="profile-stats">
                    <h5 class="section-title">Your Travel Stats</h5>
                    <div class="row text-center">
                        <div class="col-6 stat-item">
                            <span class="stat-value">12</span>
                            <span class="stat-label">Trips</span>
                        </div>
                        <div class="col-6 stat-item">
                            <span class="stat-value">7</span>
                            <span class="stat-label">Countries</span>
                        </div>
                        <div class="col-6 stat-item">
                            <span class="stat-value">156</span>
                            <span class="stat-label">Photos</span>
                        </div>
                        <div class="col-6 stat-item">
                            <span class="stat-value">3</span>
                            <span class="stat-label">Upcoming</span>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="profile-card p-4">
                    <h5 class="section-title">Quick Links</h5>
                    <div class="list-group list-group-flush">
                        <a href="#" class="list-group-item list-group-item-action border-0 py-3">
                            <i class="fas fa-suitcase me-3 text-primary"></i>My Trips
                        </a>
                        <a href="#" class="list-group-item list-group-item-action border-0 py-3">
                            <i class="fas fa-heart me-3 text-danger"></i>Wishlist
                        </a>
                        <a href="#" class="list-group-item list-group-item-action border-0 py-3">
                            <i class="fas fa-cog me-3 text-secondary"></i>Account Settings
                        </a>
                        <a href="#" class="list-group-item list-group-item-action border-0 py-3">
                            <i class="fas fa-shield-alt me-3 text-success"></i>Privacy & Security
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Profile Edit Form -->
            <div class="col-lg-8">
                <div class="profile-card p-4 p-md-5">
                    <!-- Success/Error Messages -->
                    <?php if ($success): ?>
                        <div class="alert alert-success d-flex align-items-center" role="alert">
                            <i class="fas fa-check-circle me-3 fs-4"></i>
                            <div><?= $success ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger d-flex align-items-center" role="alert">
                            <i class="fas fa-exclamation-triangle me-3 fs-4"></i>
                            <div><?= $error ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <h2 class="section-title">Edit Profile Information</h2>
                    <p class="text-muted mb-4">Update your personal details and profile information</p>
                    
                    <form method="POST" enctype="multipart/form-data" id="profileForm">
                        <!-- Hidden file input for profile picture -->
                        <div class="mb-4 d-none">
                            <div class="file-input-container">
                                <input type="file" name="profile_pic" id="profilePicInput" class="form-control" accept="image/*" onchange="previewImage(event)">
                                <label for="profilePicInput" class="file-input-label">
                                    <i class="fas fa-cloud-upload-alt me-2"></i>Choose Profile Picture
                                </label>
                            </div>
                            <div class="form-text">Max file size: 2MB. Supported formats: JPG, PNG, GIF</div>
                        </div>
                        
                        <!-- Name -->
                        <div class="mb-4">
                            <div class="profile-info-item">
                                <div class="profile-info-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Email -->
                        <div class="mb-4">
                            <div class="profile-info-item">
                                <div class="profile-info-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                                    <div class="form-text">We'll never share your email with anyone else.</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Additional Info (Placeholder for future expansion) -->
                        <div class="mb-4">
                            <div class="profile-info-item">
                                <div class="profile-info-icon">
                                    <i class="fas fa-globe"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <label class="form-label">Country</label>
                                    <select class="form-select" disabled>
                                        <option>United States</option>
                                        <option>Canada</option>
                                        <option>United Kingdom</option>
                                        <option>Australia</option>
                                    </select>
                                    <div class="form-text">Coming soon: Update your location</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Bio -->
                        <div class="mb-4">
                            <div class="profile-info-item">
                                <div class="profile-info-icon">
                                    <i class="fas fa-pencil-alt"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <label class="form-label">Bio</label>
                                    <textarea class="form-control" rows="3" placeholder="Tell us about yourself..." disabled>Travel enthusiast exploring the world one destination at a time. Love mountains, beaches, and local cuisine!</textarea>
                                    <div class="form-text">Coming soon: Add your personal bio</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form Actions -->
                        <div class="d-flex flex-column flex-md-row justify-content-between mt-5 pt-3 border-top">
                            <div>
                                <a href="/myprojects/travelgo/index.php" class="btn btn-secondary px-4 py-3">
                                    <i class="fas fa-home me-2"></i>Back to Home
                                </a>
                            </div>
                            <div class="mt-3 mt-md-0">
                                <button type="submit" class="btn btn-primary px-5 py-3">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Account Status Card -->
                <div class="profile-card p-4 mt-4">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="fw-bold mb-1">TravelGo Premium</h5>
                            <p class="text-muted mb-0">Upgrade to unlock exclusive travel deals and features</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <button class="btn btn-outline-warning px-4">
                                <i class="fas fa-crown me-2"></i>Upgrade Now
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript for image preview and interactions -->
    <script>
        // Preview image when selected
        function previewImage(event) {
            const reader = new FileReader();
            reader.onload = function() {
                const output = document.getElementById('profileImage');
                output.src = reader.result;
                
                // Show success message
                const successDiv = document.createElement('div');
                successDiv.className = 'alert alert-success mt-3';
                successDiv.innerHTML = '<i class="fas fa-check-circle me-2"></i> Profile picture selected. Click "Update Profile" to save.';
                
                const form = document.getElementById('profileForm');
                form.prepend(successDiv);
                
                // Remove message after 5 seconds
                setTimeout(() => {
                    successDiv.remove();
                }, 5000);
            };
            reader.readAsDataURL(event.target.files[0]);
        }
        
        // Form submission animation
        document.getElementById('profileForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Updating...';
            submitBtn.disabled = true;
        });
        
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Animate cards on load
            const cards = document.querySelectorAll('.profile-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>