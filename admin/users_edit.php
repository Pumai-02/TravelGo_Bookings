<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require '../auth.php';
require_role('admin');
require '../db.php';

// User ID TO EDIT
$edit_id = (int) ($_GET['id'] ?? 0);

if ($edit_id <= 0) {
    die("Invalid user ID.");
}

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $edit_id);
if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User not found.");
}

$old_image = $user['profile_pic'];
$success = $error = "";

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_name = trim($_POST['name'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $profile_pic = $old_image;

    // Validate inputs
    if (empty($new_name)) {
        $error = "Name is required!";
    } elseif (empty($new_email)) {
        $error = "Email is required!";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } else {
        // If new image uploaded
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0 && !empty($_FILES['profile_pic']['name'])) {
            $uploadDir = "../uploads/profile_pics/";
            
            // Create directory if it doesn't exist
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileName = time() . "_" . basename($_FILES["profile_pic"]["name"]);
            $targetFile = $uploadDir . $fileName;
            $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
            
            // Check if image file is actual image
            $check = getimagesize($_FILES["profile_pic"]["tmp_name"]);
            if ($check === false) {
                $error = "File is not an image.";
            } 
            // Check file size (5MB)
            elseif ($_FILES["profile_pic"]["size"] > 5000000) {
                $error = "Sorry, your file is too large (max 5MB).";
            }
            // Allow certain file formats
            elseif (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                $error = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
            }
            // Try to upload file
            elseif (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $targetFile)) {
                // Delete old image if it exists and is not default
                if (!empty($old_image) && $old_image !== 'default_user.png') {
                    $oldPath = $uploadDir . $old_image;
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }
                $profile_pic = $fileName;
            } else {
                $error = "Sorry, there was an error uploading your file.";
            }
        }

        // If no error, update database
        if (empty($error)) {
            $update_sql = "UPDATE users SET name = ?, email = ?, profile_pic = ? WHERE id = ?";
            $stmt2 = $conn->prepare($update_sql);
            
            if (!$stmt2) {
                $error = "Prepare failed: " . $conn->error;
            } else {
                $stmt2->bind_param("sssi", $new_name, $new_email, $profile_pic, $edit_id);
                
                if ($stmt2->execute()) {
                    if ($stmt2->affected_rows > 0) {
                        $success = "User updated successfully!";
                        
                        // Update session if admin edits own account
                        if ($edit_id == ($_SESSION['user_id'] ?? 0)) {
                            $_SESSION['name'] = $new_name;
                            $_SESSION['email'] = $new_email;
                            $_SESSION['profile_pic'] = $profile_pic;
                        }
                        
                        // Refresh user data
                        $refresh_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                        $refresh_stmt->bind_param("i", $edit_id);
                        $refresh_stmt->execute();
                        $result = $refresh_stmt->get_result();
                        $user = $result->fetch_assoc();
                        $refresh_stmt->close();
                    } else {
                        $info = "No changes were made (data might be the same).";
                    }
                } else {
                    $error = "Update failed: " . $stmt2->error;
                }
                $stmt2->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
            --border-radius: 16px;
            --transition: all 0.3s ease;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 20px;
            padding-bottom: 40px;
        }
        
        .page-header {
            background: var(--primary-gradient);
            color: white;
            padding: 1.5rem 2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .page-header h2 {
            font-weight: 600;
            margin-bottom: 0.5rem;
            position: relative;
        }
        
        .page-header p {
            opacity: 0.9;
            margin-bottom: 0;
            position: relative;
        }
        
        .user-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 2rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
        }
        
        .user-card:hover {
            box-shadow: var(--hover-shadow);
            transform: translateY(-5px);
        }
        
        .profile-container {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .profile-image-wrapper {
            position: relative;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        .profile-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }
        
        .profile-image:hover {
            transform: scale(1.05);
        }
        
        .profile-edit-overlay {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--primary-gradient);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
            transition: var(--transition);
        }
        
        .profile-edit-overlay:hover {
            transform: scale(1.1);
        }
        
        .user-id-badge {
            background: var(--primary-gradient);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            display: inline-block;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 1px solid #e1e5eb;
            transition: var(--transition);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #6a11cb;
            box-shadow: 0 0 0 0.25rem rgba(106, 17, 203, 0.15);
        }
        
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 15px rgba(106, 17, 203, 0.3);
        }
        
        .btn-secondary {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        
        .alert-success {
            background: linear-gradient(to right, #d4edda, #c3e6cb);
            border: none;
            border-radius: 10px;
            color: #155724;
            font-weight: 500;
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.1);
        }
        
        .alert-danger {
            background: linear-gradient(to right, #f8d7da, #f5c6cb);
            border: none;
            border-radius: 10px;
            color: #721c24;
            font-weight: 500;
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.1);
        }
        
        .custom-file-upload {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background-color: #f8f9fa;
        }
        
        .custom-file-upload:hover {
            border-color: #6a11cb;
            background-color: rgba(106, 17, 203, 0.05);
        }
        
        .file-upload-icon {
            font-size: 2.5rem;
            color: #6a11cb;
            margin-bottom: 1rem;
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .form-section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .user-info-badge {
            display: inline-block;
            background: #f0f5ff;
            color: #2575fc;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #f0f0f0;
        }
        
        @media (max-width: 768px) {
            .profile-image {
                width: 120px;
                height: 120px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="bi bi-person-gear me-2"></i>Edit User Account</h2>
                    <p>Update user profile information and settings</p>
                </div>
                <div class="user-id-badge">
                    <i class="bi bi-person-badge me-1"></i> User ID: <?= $edit_id ?>
                </div>
            </div>
        </div>
        
        <!-- Success Message -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Info Message -->
        <?php if (!empty($info)): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i>
                <?= htmlspecialchars($info) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Debug POST data (remove in production) -->
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Debug POST Data:</strong><br>
            Name: <?= htmlspecialchars($_POST['name'] ?? 'Not set') ?><br>
            Email: <?= htmlspecialchars($_POST['email'] ?? 'Not set') ?><br>
            <small>Remove this in production</small>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <!-- User Card -->
        <div class="user-card">
            <!-- Profile Section -->
            <div class="form-section">
                <h3 class="form-section-title"><i class="bi bi-person-circle me-2"></i>Profile Information</h3>
                
                <div class="profile-container">
                    <div class="profile-image-wrapper">
                        <?php
                        $profile_pic_path = "../uploads/profile_pics/" . ($user['profile_pic'] ?: 'default_user.png');
                        if (!file_exists($profile_pic_path)) {
                            $profile_pic_path = "../uploads/profile_pics/default_user.png";
                        }
                        ?>
                        <img id="profile-preview" src="<?= htmlspecialchars($profile_pic_path) ?>" 
                             class="profile-image" 
                             alt="Profile Picture">
                        <div class="profile-edit-overlay" onclick="document.getElementById('profile-pic').click()">
                            <i class="bi bi-camera-fill"></i>
                        </div>
                    </div>
                    
                    <div>
                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($user['name']) ?></h4>
                        <p class="text-muted mb-3"><?= htmlspecialchars($user['email']) ?></p>
                        
                        <div>
                            <span class="user-info-badge">
                                <i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($user['email']) ?>
                            </span>
                            <span class="user-info-badge">
                                <i class="bi bi-calendar me-1"></i> Joined recently
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Edit Form -->
            <form method="POST" enctype="multipart/form-data" id="edit-user-form" onsubmit="return validateForm()">
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3 class="form-section-title"><i class="bi bi-pencil-square me-2"></i>Edit Details</h3>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" name="name" id="name" class="form-control" 
                                       value="<?= htmlspecialchars($user['name']) ?>" 
                                       placeholder="Enter full name" required>
                            </div>
                            <div class="form-text">The user's full name as it should appear</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?= htmlspecialchars($user['email']) ?>" 
                                       placeholder="Enter email address" required>
                            </div>
                            <div class="form-text">User's primary email for notifications</div>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Picture Section -->
                <div class="form-section">
                    <h3 class="form-section-title"><i class="bi bi-image me-2"></i>Profile Picture</h3>
                    
                    <div class="mb-3">
                        <label class="form-label">Upload New Profile Picture</label>
                        
                        <div class="custom-file-upload" onclick="document.getElementById('profile-pic').click()">
                            <div class="file-upload-icon">
                                <i class="bi bi-cloud-arrow-up"></i>
                            </div>
                            <h5>Drag & drop or click to upload</h5>
                            <p class="text-muted">Supports JPG, PNG, GIF up to 5MB</p>
                            <div id="file-name" class="text-primary fw-medium mt-2"></div>
                        </div>
                        
                        <input type="file" name="profile_pic" id="profile-pic" class="form-control d-none" 
                               accept="image/*" onchange="previewImage(event)">
                        
                        <div class="form-text mt-2">
                            <i class="bi bi-info-circle me-1"></i> Current image: <?= htmlspecialchars($user['profile_pic'] ?: 'default_user.png') ?>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="manage_users.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-2"></i> Back to Users
                    </a>
                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        <i class="bi bi-check-circle me-2"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
        
        <div class="text-center text-muted mt-4">
            <p><i class="bi bi-shield-check me-1"></i> Admin User Management System</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview uploaded image
        function previewImage(event) {
            const reader = new FileReader();
            reader.onload = function() {
                const output = document.getElementById('profile-preview');
                output.src = reader.result;
                
                // Show file name
                const fileName = document.getElementById('file-name');
                if (event.target.files[0]) {
                    fileName.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i> ${event.target.files[0].name}`;
                }
            };
            if (event.target.files[0]) {
                reader.readAsDataURL(event.target.files[0]);
            }
        }
        
        // Form validation
        function validateForm() {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const submitBtn = document.getElementById('submit-btn');
            
            if (!name) {
                alert('Please enter a name');
                return false;
            }
            
            if (!email) {
                alert('Please enter an email');
                return false;
            }
            
            if (!validateEmail(email)) {
                alert('Please enter a valid email address');
                return false;
            }
            
            // Disable button and show loading
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i> Saving...';
            submitBtn.disabled = true;
            
            return true;
        }
        
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        // Drag and drop functionality
        const dropArea = document.querySelector('.custom-file-upload');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            dropArea.style.borderColor = '#6a11cb';
            dropArea.style.backgroundColor = 'rgba(106, 17, 203, 0.1)';
        }
        
        function unhighlight() {
            dropArea.style.borderColor = '#ddd';
            dropArea.style.backgroundColor = '#f8f9fa';
        }
        
        dropArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length && files[0].type.startsWith('image/')) {
                document.getElementById('profile-pic').files = files;
                previewImage({target: {files: files}});
            } else {
                alert('Please drop an image file');
            }
        }
        
        // Console log for debugging
        document.getElementById('edit-user-form').addEventListener('submit', function(e) {
            const formData = new FormData(this);
            console.log('Form submission data:');
            for (let [key, value] of formData.entries()) {
                console.log(key + ': ' + value);
            }
        });
    </script>
</body>
</html>