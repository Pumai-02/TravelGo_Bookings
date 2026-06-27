<?php
require '../auth.php';
require_role('admin');
require '../db.php';

// Load current user session data
$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'];
$email = $_SESSION['email'];
$profile_pic = $_SESSION['profile_pic'];

// Get user role for display
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$role = $user_data['role'] ?? 'admin';

// Handle profile update
$errors = [];
$success = false;
$previewImage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_name = trim($_POST['name']);
    $new_email = trim($_POST['email']);

    // Validation
    if (empty($new_name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($new_email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    // Upload profile picture (if selected)
    if (!empty($_FILES['profile_pic']['name'])) {
        $uploadDir = "../uploads/profile_pics/";
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $file = $_FILES['profile_pic'];
        $mime = mime_content_type($file['tmp_name']);
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        
        if (!in_array($mime, $allowed)) {
            $errors[] = "Invalid image format. Allowed: JPG, PNG, WebP, GIF";
        } elseif ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            $errors[] = "Image size must be less than 5MB";
        } else {
            $fileName = time() . "_" . bin2hex(random_bytes(8)) . "." . pathinfo($file['name'], PATHINFO_EXTENSION);
            $targetFile = $uploadDir . $fileName;

            if (move_uploaded_file($file["tmp_name"], $targetFile)) {
                // Delete old image if it's not the default
                if ($profile_pic && $profile_pic !== 'default_user.png' && file_exists($uploadDir . $profile_pic)) {
                    unlink($uploadDir . $profile_pic);
                }
                
                // Update filename
                $profile_pic = $fileName;
                
                // Keep for preview
                $previewImage = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file['tmp_name']));
                
                // Update session
                $_SESSION['profile_pic'] = $fileName;
            } else {
                $errors[] = "Failed to upload image. Please try again.";
            }
        }
    }

    if (empty($errors)) {
        // Check if email is already taken by another user
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkStmt->bind_param("si", $new_email, $user_id);
        $checkStmt->execute();
        $checkStmt->store_result();
        
        if ($checkStmt->num_rows > 0) {
            $errors[] = "Email already exists. Please use a different email.";
        } else {
            // Update database
            $stmt = $conn->prepare("UPDATE users SET name=?, email=?, profile_pic=? WHERE id=?");
            $stmt->bind_param("sssi", $new_name, $new_email, $profile_pic, $user_id);
            
            if ($stmt->execute()) {
                // Update session values
                $_SESSION['name'] = $new_name;
                $_SESSION['email'] = $new_email;
                
                $success = true;
                $name = $new_name;
                $email = $new_email;
            } else {
                $errors[] = "Failed to update profile. Please try again.";
            }
        }
        $checkStmt->close();
    } else {
        // Keep uploaded image for preview
        if (!empty($_FILES['profile_pic']['tmp_name']) && empty($errors[0])) {
            $previewImage = 'data:' . mime_content_type($_FILES['profile_pic']['tmp_name']) . ';base64,' . 
                           base64_encode(file_get_contents($_FILES['profile_pic']['tmp_name']));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0ea5e9;
            --secondary-color: #0369a1;
            --accent-color: #38bdf8;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --light-bg: #f8fafc;
            --card-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 25px 50px rgba(0, 0, 0, 0.12);
            --border-radius: 20px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        body {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding-top: 30px;
            padding-bottom: 50px;
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2.5rem 3rem;
            border-radius: var(--border-radius);
            margin-bottom: 3rem;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.05' fill-rule='evenodd'/%3E%3C/svg%3E");
        }
        
        .profile-header h1 {
            font-weight: 800;
            margin-bottom: 0.5rem;
            position: relative;
            font-size: 2.5rem;
        }
        
        .profile-header p {
            opacity: 0.9;
            margin-bottom: 0;
            position: relative;
            font-size: 1.1rem;
        }
        
        .profile-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 3rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 2rem;
        }
        
        .profile-card:hover {
            box-shadow: var(--hover-shadow);
            transform: translateY(-5px);
        }
        
        .form-section {
            margin-bottom: 3rem;
            padding-bottom: 2.5rem;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .section-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 1.75rem;
            display: flex;
            align-items: center;
            padding-bottom: 0.75rem;
            border-bottom: 3px solid #f1f5f9;
        }
        
        .section-title i {
            margin-right: 12px;
            color: var(--primary-color);
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .form-label {
            font-weight: 700;
            color: #334155;
            margin-bottom: 0.75rem;
            font-size: 1rem;
            display: flex;
            align-items: center;
        }
        
        .form-label .required {
            color: #ef4444;
            margin-left: 4px;
        }
        
        .form-control {
            border-radius: 14px;
            padding: 1rem 1.25rem;
            border: 2px solid #e2e8f0;
            transition: var(--transition);
            font-size: 1rem;
            background-color: #f8fafc;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.15);
            background-color: white;
        }
        
        .input-group-text {
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            border: 2px solid #e2e8f0;
            border-right: none;
            border-radius: 14px 0 0 14px;
            color: #64748b;
            font-weight: 500;
        }
        
        .profile-image-section {
            display: flex;
            flex-wrap: wrap;
            gap: 3rem;
            align-items: flex-start;
            margin-bottom: 2rem;
        }
        
        .current-profile-container {
            flex: 1;
            min-width: 250px;
            text-align: center;
        }
        
        .profile-upload-container {
            flex: 2;
            min-width: 300px;
        }
        
        .profile-image {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 50%;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            border: 6px solid white;
            transition: var(--transition);
            margin-bottom: 1.5rem;
        }
        
        .profile-image:hover {
            transform: scale(1.05);
        }
        
        .profile-upload-area {
            border: 3px dashed #cbd5e1;
            border-radius: var(--border-radius);
            padding: 2.5rem 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background-color: #f8fafc;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .profile-upload-area:hover {
            border-color: var(--primary-color);
            background-color: rgba(14, 165, 233, 0.03);
        }
        
        .profile-upload-area.dragover {
            border-color: var(--success-color);
            background-color: rgba(16, 185, 129, 0.05);
        }
        
        .upload-icon {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
            transition: var(--transition);
        }
        
        .profile-upload-area:hover .upload-icon {
            transform: scale(1.1);
        }
        
        .profile-preview-container {
            margin-top: 2rem;
            text-align: center;
        }
        
        .profile-preview {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border: 5px solid white;
            transition: var(--transition);
        }
        
        .profile-preview:hover {
            transform: scale(1.05);
        }
        
        .btn-save {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 14px;
            padding: 1.1rem 3rem;
            font-weight: 700;
            font-size: 1.1rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.5px;
            box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
        }
        
        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(14, 165, 233, 0.4);
        }
        
        .btn-back {
            background: #64748b;
            border: none;
            border-radius: 14px;
            padding: 1.1rem 3rem;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-back:hover {
            background: #475569;
            transform: translateY(-3px);
        }
        
        .alert {
            border-radius: 14px;
            border: none;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            padding: 1.5rem 1.75rem;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border-left: 6px solid #ef4444;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border-left: 6px solid #10b981;
        }
        
        .action-buttons {
            display: flex;
            gap: 1.5rem;
            justify-content: flex-end;
            margin-top: 3.5rem;
            padding-top: 2.5rem;
            border-top: 2px solid #f1f5f9;
        }
        
        .user-info-card {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 5px solid var(--primary-color);
        }
        
        .user-info-card h6 {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }
        
        .user-info-card p {
            color: #6b7280;
            font-size: 1rem;
            margin-bottom: 0;
            font-weight: 500;
        }
        
        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-weight: 700;
            font-size: 0.9rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .role-badge.admin {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
            border: 2px solid #fbbf24;
        }
        
        .role-badge.staff {
            background: linear-gradient(135deg, #dbeafe, #93c5fd);
            color: #1e40af;
            border: 2px solid #60a5fa;
        }
        
        .role-badge.user {
            background: linear-gradient(135deg, #dcfce7, #86efac);
            color: #166534;
            border: 2px solid #4ade80;
        }
        
        .user-id-badge {
            background: linear-gradient(135deg, #38bdf8, #0ea5e9);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            display: inline-block;
            font-size: 1rem;
            font-weight: 700;
            box-shadow: 0 5px 15px rgba(14, 165, 233, 0.2);
        }
        
        @media (max-width: 992px) {
            .profile-header {
                padding: 2rem;
            }
            
            .profile-header h1 {
                font-size: 2rem;
            }
            
            .profile-card {
                padding: 2rem;
            }
            
            .profile-image-section {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
        }
        
        @media (max-width: 768px) {
            .profile-header {
                padding: 1.5rem;
            }
            
            .profile-card {
                padding: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
        }
        
        .form-hint {
            font-size: 0.9rem;
            color: #64748b;
            margin-top: 0.75rem;
            display: flex;
            align-items: center;
        }
        
        .form-hint i {
            margin-right: 0.5rem;
            color: var(--primary-color);
        }
        
        .progress-bar {
            height: 6px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 3px;
            width: 0%;
            transition: width 0.3s ease;
            margin-top: 1rem;
        }
        
        .account-actions {
            background: #f8fafc;
            border-radius: 16px;
            padding: 1.5rem;
            margin-top: 2rem;
            border: 2px dashed #e2e8f0;
        }
        
        .account-actions h6 {
            color: #475569;
            font-weight: 700;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }
        
        .account-actions .btn {
            margin-right: 0.75rem;
            margin-bottom: 0.75rem;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="d-flex justify-content-between align-items-start flex-wrap">
                <div>
                    <h1><i class="fas fa-user-circle me-3"></i>My Profile</h1>
                    <p>Manage your account information and profile settings</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <div class="user-id-badge">
                        <i class="fas fa-hashtag me-2"></i> ID: <?= htmlspecialchars($user_id) ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Success Message -->
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-start">
                    <i class="fas fa-check-circle me-3 fs-4"></i>
                    <div>
                        <h5 class="alert-heading mb-2">Profile Updated!</h5>
                        <p class="mb-0">Your profile information has been successfully updated.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Error Messages -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-start">
                    <i class="fas fa-exclamation-triangle me-3 fs-4"></i>
                    <div>
                        <h5 class="alert-heading mb-2">Please fix the following issues:</h5>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Profile Card -->
        <div class="profile-card">
            <form method="POST" enctype="multipart/form-data" id="editProfileForm">
                
                <!-- User Info Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="user-info-card">
                            <h6><i class="fas fa-user-tag me-2"></i>Account Role</h6>
                            <div class="mt-2">
                                <span class="role-badge <?= $role ?>">
                                    <i class="fas fa-<?= $role === 'admin' ? 'shield-alt' : ($role === 'staff' ? 'briefcase' : 'user') ?> me-2"></i>
                                    <?= ucfirst($role) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="user-info-card">
                            <h6><i class="fas fa-calendar-alt me-2"></i>Last Updated</h6>
                            <p><?= date('F j, Y') ?></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="user-info-card">
                            <h6><i class="fas fa-envelope me-2"></i>Account Status</h6>
                            <p class="text-success">
                                <i class="fas fa-check-circle me-2"></i> Active
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Image Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-user-circle"></i> Profile Picture
                    </h3>
                    
                    <div class="profile-image-section">
                        <!-- Current Profile Image -->
                        <div class="current-profile-container">
                            <label class="form-label">
                                <i class="fas fa-image me-2"></i> Current Picture
                            </label>
                            <img src="../uploads/profile_pics/<?= htmlspecialchars($profile_pic ?: 'default_user.png') ?>" 
                                 class="profile-image" 
                                 alt="Current profile picture">
                            <div class="form-hint">
                                <i class="fas fa-info-circle"></i> 
                                Click or drag a new image to replace
                            </div>
                        </div>
                        
                        <!-- Profile Image Upload -->
                        <div class="profile-upload-container">
                            <label class="form-label">
                                <i class="fas fa-cloud-upload-alt me-2"></i> Upload New Picture
                            </label>
                            
                            <div class="profile-upload-area" id="dropArea">
                                <input type="file" name="profile_pic" id="profileInput" class="d-none" 
                                       accept="image/*">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <h5 class="mb-2">Drag & drop or click to upload</h5>
                                <p class="text-muted mb-3">
                                    Update your profile picture
                                </p>
                                <p class="text-muted small mb-4">
                                    Supports JPG, PNG, WebP, GIF • Max 5MB
                                </p>
                                <div id="fileName" class="text-primary fw-bold mt-2"></div>
                                <div class="progress-bar" id="uploadProgress"></div>
                            </div>
                            
                            <!-- New Image Preview -->
                            <div class="profile-preview-container" id="previewContainer" 
                                 style="<?= $previewImage ? '' : 'display: none;' ?>">
                                <label class="form-label d-block mb-3">New Picture Preview</label>
                                <img id="profilePreview" src="<?= $previewImage ?>" 
                                     class="profile-preview" 
                                     alt="New profile picture preview">
                                <p class="text-muted mt-3 small">
                                    <i class="fas fa-sync-alt"></i> This will replace your current picture
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Personal Information Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-user-edit"></i> Personal Information
                    </h3>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Full Name <span class="required">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" name="name" class="form-control" 
                                       value="<?= htmlspecialchars($name) ?>" 
                                       placeholder="Your full name" required
                                       autofocus>
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-lightbulb"></i> Your name as it appears on your account
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Email Address <span class="required">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($email) ?>" 
                                       placeholder="your.email@example.com" required>
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-at"></i> Used for login and notifications
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Account Actions (Optional Section) -->
                <div class="account-actions">
                    <h6><i class="fas fa-cog me-2"></i> Account Actions</h6>
                    <div class="d-flex flex-wrap">
                        <a href="change_password.php" class="btn btn-outline-primary">
                            <i class="fas fa-key me-2"></i> Change Password
                        </a>
                        <a href="activity_log.php" class="btn btn-outline-secondary">
                            <i class="fas fa-history me-2"></i> View Activity Log
                        </a>
                        <a href="privacy_settings.php" class="btn btn-outline-info">
                            <i class="fas fa-shield-alt me-2"></i> Privacy Settings
                        </a>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-back">
                        <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
                    </a>
                    <button type="submit" class="btn btn-save">
                        <i class="fas fa-save me-2"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Footer Note -->
        <div class="text-center text-muted mt-4">
            <p class="small">
                <i class="fas fa-shield-check me-1"></i> 
                Your information is secured with industry-standard encryption
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image upload and preview
        const dropArea = document.getElementById('dropArea');
        const profileInput = document.getElementById('profileInput');
        const profilePreview = document.getElementById('profilePreview');
        const previewContainer = document.getElementById('previewContainer');
        const fileName = document.getElementById('fileName');
        const uploadProgress = document.getElementById('uploadProgress');
        
        if (dropArea) {
            // Click to upload
            dropArea.addEventListener('click', () => profileInput.click());
            
            // File selection
            profileInput.addEventListener('change', function() {
                if (this.files.length) {
                    const file = this.files[0];
                    updateFileName(file.name);
                    previewImage(file);
                }
            });
            
            // Drag and drop functionality
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, preventDefaults, false);
            });
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            ['dragenter', 'dragover'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => {
                    dropArea.classList.add('dragover');
                    uploadProgress.style.width = '50%';
                }, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => {
                    dropArea.classList.remove('dragover');
                    uploadProgress.style.width = '100%';
                    setTimeout(() => {
                        uploadProgress.style.width = '0%';
                    }, 500);
                }, false);
            });
            
            dropArea.addEventListener('drop', handleDrop, false);
            
            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                
                if (files.length) {
                    profileInput.files = files;
                    updateFileName(files[0].name);
                    previewImage(files[0]);
                }
            }
        }
        
        function updateFileName(name) {
            fileName.innerHTML = `<i class="fas fa-check-circle text-success me-2"></i>${name}`;
        }
        
        function previewImage(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                profilePreview.src = e.target.result;
                previewContainer.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
        
        // Form submission feedback
        document.getElementById('editProfileForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Saving...';
            submitBtn.disabled = true;
            
            // Add a small delay to show the loading state
            setTimeout(() => {
                submitBtn.innerHTML = '<i class="fas fa-check-circle me-2"></i> Saved!';
            }, 1500);
        });
        
        // Auto-focus on name input
        document.querySelector('input[name="name"]').focus();
    </script>
</body>
</html>