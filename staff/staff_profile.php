<?php
require '../auth.php';
require_role('staff');
require '../db.php';

// Current staff session data
$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'];
$email = $_SESSION['email'];
$profile_pic = $_SESSION['profile_pic'];

// If form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_name = trim($_POST['name']);
    $new_email = trim($_POST['email']);

    // Handle profile picture upload
    if (!empty($_FILES['profile_pic']['name'])) {
        $uploadDir = "../uploads/profile_pics/";
        $newFile = time() . "_" . basename($_FILES["profile_pic"]["name"]);
        $targetFile = $uploadDir . $newFile;

        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $targetFile)) {
            $profile_pic = $newFile;
            $_SESSION['profile_pic'] = $newFile; // update session
        }
    }

    // Save update to database
    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, profile_pic=? WHERE id=?");
    $stmt->bind_param("sssi", $new_name, $new_email, $profile_pic, $user_id);
    $stmt->execute();

    // Update session values
    $_SESSION['name'] = $new_name;
    $_SESSION['email'] = $new_email;

    $success = "Profile updated successfully!";
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-light: #eef2ff;
            --secondary-color: #3a0ca3;
            --accent-color: #f72585;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #4cc9f0;
            --border-radius: 12px;
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            --transition: all 0.3s ease;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding-top: 20px;
            padding-bottom: 40px;
        }
        
        .container {
            max-width: 900px;
        }
        
        .profile-header {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }
        
        .profile-header::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--accent-color);
        }
        
        .profile-header h2 {
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .profile-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .profile-card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 30px;
            margin-bottom: 30px;
            border: none;
            transition: var(--transition);
        }
        
        .profile-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .profile-pic-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 25px;
        }
        
        .profile-pic {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }
        
        .profile-pic:hover {
            transform: scale(1.03);
        }
        
        .profile-pic-edit {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--primary-color);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 8px;
        }
        
        .form-control {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px 15px;
            transition: var(--transition);
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 8px;
            padding: 12px 30px;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
            border-radius: 8px;
            padding: 12px 30px;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
            transform: translateY(-2px);
        }
        
        .alert-success {
            background-color: rgba(76, 201, 240, 0.15);
            border-color: var(--success-color);
            color: #0c5460;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            border-left: 4px solid var(--success-color);
        }
        
        .alert-success i {
            color: var(--success-color);
            margin-right: 8px;
        }
        
        .profile-info {
            background-color: var(--primary-light);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 25px;
        }
        
        .info-label {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .back-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .back-link:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }
        
        .file-upload-container {
            background-color: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: var(--transition);
        }
        
        .file-upload-container:hover {
            border-color: var(--primary-color);
            background-color: var(--primary-light);
        }
        
        .file-upload-label {
            cursor: pointer;
            display: block;
        }
        
        .file-upload-text {
            margin-top: 10px;
            color: #666;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .profile-header {
                padding: 20px;
            }
            
            .profile-card {
                padding: 20px;
            }
            
            .btn-primary, .btn-secondary {
                width: 100%;
                margin-bottom: 10px;
            }
        }
    </style>
</head>

<body>

<div class="container py-4">
    <!-- Header Section -->
    <div class="profile-header">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h2><i class="fas fa-user-circle me-2"></i>My Profile</h2>
                <p>Staff Account Management</p>
            </div>
            <a href="dashboard.php" class="back-link text-white">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $success ?>
        </div>
    <?php endif; ?>

    <!-- Profile Card -->
    <div class="profile-card">
        <!-- Profile Picture Section -->
        <div class="text-center">
            <div class="profile-pic-container">
                <img src="../uploads/profile_pics/<?= htmlspecialchars($profile_pic ?: 'default_user.png') ?>"
                     class="profile-pic"
                     alt="Profile Picture">
                <div class="profile-pic-edit" onclick="document.getElementById('profile-pic-input').click()">
                    <i class="fas fa-camera"></i>
                </div>
            </div>
            <p class="text-muted">Click the camera icon to change your profile picture</p>
        </div>

        <!-- User Information -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="profile-info">
                    <div class="info-label">User ID</div>
                    <div class="info-value"><?= htmlspecialchars($user_id) ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="profile-info">
                    <div class="info-label">Account Type</div>
                    <div class="info-value">Staff <i class="fas fa-user-tie ms-1 text-primary"></i></div>
                </div>
            </div>
        </div>

        <!-- Profile Form -->
        <form method="POST" enctype="multipart/form-data">
            <input type="file" id="profile-pic-input" name="profile_pic" class="d-none" accept="image/*">
            
            <div class="mb-4">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" name="name" class="form-control"
                           value="<?= htmlspecialchars($name) ?>" required>
                </div>
                <div class="form-text">This is the name that will be displayed to other users.</div>
            </div>

            <div class="mb-4">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($email) ?>" required>
                </div>
                <div class="form-text">Make sure to use a valid email address for notifications.</div>
            </div>

            <div class="mb-4">
                <label class="form-label">Change Profile Picture</label>
                <div class="file-upload-container">
                    <label class="file-upload-label">
                        <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-3"></i>
                        <div class="file-upload-text">Click to upload or drag and drop</div>
                        <div class="form-text mt-2">PNG, JPG, GIF up to 5MB</div>
                        <input type="file" name="profile_pic" class="form-control mt-3" accept="image/*">
                    </label>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-5">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i> Save Changes
                </button>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-times me-2"></i> Cancel
                </a>
            </div>
        </form>
    </div>

    <!-- Footer Note -->
    <div class="text-center text-muted mt-4">
        <p><i class="fas fa-info-circle me-1"></i> Last updated: <?= date("F j, Y, g:i a") ?></p>
    </div>
</div>

<script>
    // Display selected file name
    document.querySelector('input[type="file"]').addEventListener('change', function(e) {
        if (this.files.length > 0) {
            const fileName = this.files[0].name;
            const uploadText = document.querySelector('.file-upload-text');
            uploadText.innerHTML = `<strong>Selected file:</strong> ${fileName}`;
            uploadText.classList.add('text-primary');
        }
    });
    
    // Preview profile picture before upload
    document.getElementById('profile-pic-input').addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.querySelector('.profile-pic').src = e.target.result;
            }
            reader.readAsDataURL(this.files[0]);
        }
    });
</script>

</body>
</html>