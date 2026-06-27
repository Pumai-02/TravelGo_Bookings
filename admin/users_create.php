<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$msg = "";
$previewImage = null;

if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass  = $_POST['password'];
    $role  = $_POST['role'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($name)) $msg = "Name is required";
    elseif (empty($email)) $msg = "Email is required";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $msg = "Invalid email format";
    elseif (empty($pass)) $msg = "Password is required";
    elseif (strlen($pass) < 6) $msg = "Password must be at least 6 characters";
    elseif ($pass !== $confirm_password) $msg = "Passwords do not match";
    else {
        // Check if email already exists
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkStmt->store_result();
        
        if ($checkStmt->num_rows > 0) {
            $msg = "Email already exists in the system";
        } else {
            $hashed_pass = password_hash($pass, PASSWORD_BCRYPT);
            
            // ---- Handle image upload ----
            $profile_pic = null;

            if (!empty($_FILES['profile']['name'])) {
                $targetDir = "../uploads/profile_pics/";
                
                // Create directory if it doesn't exist
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                
                $ext = strtolower(pathinfo($_FILES['profile']['name'], PATHINFO_EXTENSION));
                $allowed = ["jpg","jpeg","png","gif","webp"];

                if (!in_array($ext, $allowed)) {
                    $msg = "Invalid image type! Allowed: JPG, PNG, GIF, WebP";
                } elseif ($_FILES['profile']['size'] > 5 * 1024 * 1024) { // 5MB limit
                    $msg = "Image size must be less than 5MB";
                } else {
                    $filename = time() . "_" . bin2hex(random_bytes(8)) . "." . $ext;
                    $path = $targetDir . $filename;

                    if (move_uploaded_file($_FILES['profile']['tmp_name'], $path)) {
                        $profile_pic = "uploads/profile_pics/" . $filename;
                    } else {
                        $msg = "Failed to upload image. Please try again.";
                    }
                }
            }

            if (!$msg) {
                $stmt = $conn->prepare("INSERT INTO users(name, email, password, role, profile_pic) VALUES(?,?,?,?,?)");
                $stmt->bind_param("sssss", $name, $email, $hashed_pass, $role, $profile_pic);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "User created successfully!";
                    header("Location: manage_users.php");
                    exit();
                } else {
                    $msg = "Failed to create user. Please try again.";
                }
            }
        }
        $checkStmt->close();
    }
    
    // Keep uploaded image for preview if there was an error
    if (!empty($_FILES['profile']['tmp_name']) && empty($msg)) {
        $previewImage = 'data:' . mime_content_type($_FILES['profile']['tmp_name']) . ';base64,' . 
                       base64_encode(file_get_contents($_FILES['profile']['tmp_name']));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New User - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #0ea5e9;
            --secondary-color: #0369a1;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --light-bg: #f8fafc;
            --card-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
            --border-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        body {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding-top: 30px;
            padding-bottom: 50px;
        }
        
        .creation-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 2.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2.5rem;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .creation-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M50 50c0-5.523 4.477-10 10-10s10 4.477 10 10-4.477 10-10 10-10-4.477-10-10zM10 10c0-5.523 4.477-10 10-10s10 4.477 10 10-4.477 10-10 10-10-4.477-10-10zm10 8c4.418 0 8-3.582 8-8s-3.582-8-8-8-8 3.582-8 8 3.582 8 8 8zm40 40c4.418 0 8-3.582 8-8s-3.582-8-8-8-8 3.582-8 8 3.582 8 8 8z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .creation-header h1 {
            font-weight: 800;
            margin-bottom: 0.5rem;
            position: relative;
            font-size: 2.2rem;
        }
        
        .creation-header p {
            opacity: 0.9;
            margin-bottom: 0;
            position: relative;
            font-size: 1.1rem;
        }
        
        .creation-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 2.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 2rem;
        }
        
        .creation-card:hover {
            box-shadow: var(--hover-shadow);
            transform: translateY(-5px);
        }
        
        .form-section {
            margin-bottom: 2.5rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .section-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .section-title i {
            margin-right: 12px;
            color: var(--primary-color);
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .form-label {
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
        }
        
        .form-label .required {
            color: var(--danger-color);
            margin-left: 4px;
        }
        
        .form-control {
            border-radius: 12px;
            padding: 0.85rem 1.25rem;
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
            border-radius: 12px 0 0 12px;
            color: #64748b;
            font-weight: 500;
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
            font-size: 3rem;
            margin-bottom: 1rem;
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
            border: 4px solid white;
            transition: var(--transition);
        }
        
        .profile-preview:hover {
            transform: scale(1.05);
        }
        
        .btn-create {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 12px;
            padding: 1rem 2.5rem;
            font-weight: 700;
            font-size: 1.1rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.5px;
            box-shadow: 0 5px 15px rgba(14, 165, 233, 0.3);
        }
        
        .btn-create:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(14, 165, 233, 0.4);
        }
        
        .btn-cancel {
            background: #64748b;
            border: none;
            border-radius: 12px;
            padding: 1rem 2.5rem;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-cancel:hover {
            background: #475569;
            transform: translateY(-3px);
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            padding: 1.25rem 1.5rem;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border-left: 5px solid var(--danger-color);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid #f1f5f9;
        }
        
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 0.5rem;
            transition: var(--transition);
        }
        
        .password-strength.weak {
            background: var(--danger-color);
            width: 25%;
        }
        
        .password-strength.fair {
            background: var(--warning-color);
            width: 50%;
        }
        
        .password-strength.good {
            background: #3b82f6;
            width: 75%;
        }
        
        .password-strength.strong {
            background: var(--success-color);
            width: 100%;
        }
        
        .password-hints {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
            border-left: 4px solid var(--primary-color);
        }
        
        .password-hints ul {
            margin-bottom: 0;
            padding-left: 1.5rem;
        }
        
        .password-hints li {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        .password-hints li.valid {
            color: var(--success-color);
        }
        
        .password-hints li.valid:before {
            content: "✓ ";
        }
        
        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .role-badge.admin {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
            border: 1px solid #fbbf24;
        }
        
        .role-badge.staff {
            background: linear-gradient(135deg, #dbeafe, #93c5fd);
            color: #1e40af;
            border: 1px solid #60a5fa;
        }
        
        .role-badge.user {
            background: linear-gradient(135deg, #dcfce7, #86efac);
            color: #166534;
            border: 1px solid #4ade80;
        }
        
        @media (max-width: 768px) {
            .creation-header {
                padding: 1.5rem;
            }
            
            .creation-card {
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
            font-size: 0.875rem;
            color: #64748b;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
        }
        
        .form-hint i {
            margin-right: 0.5rem;
            color: var(--primary-color);
        }
        
        .progress-bar {
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 2px;
            width: 0%;
            transition: width 0.3s ease;
            margin-top: 1rem;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            z-index: 2;
        }
        
        .password-toggle:hover {
            color: var(--primary-color);
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Creation Header -->
        <div class="creation-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1><i class="bi bi-person-plus me-2"></i>Create New User</h1>
                    <p>Add a new user account to the system with appropriate permissions</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <span class="badge bg-light text-primary px-3 py-2" style="font-size: 1rem;">
                        <i class="bi bi-people-fill me-1"></i> User Management
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Error Message -->
        <?php if($msg): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-start">
                    <i class="bi bi-exclamation-octagon-fill me-3 fs-4"></i>
                    <div>
                        <h5 class="alert-heading mb-2">Action Required</h5>
                        <p class="mb-0"><?= htmlspecialchars($msg) ?></p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Creation Form Card -->
        <div class="creation-card">
            <form method="POST" enctype="multipart/form-data" id="createUserForm">
                
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-person-badge"></i> User Information
                    </h3>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Full Name <span class="required">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" name="name" class="form-control" 
                                       value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>"
                                       placeholder="John Doe" required
                                       autofocus>
                            </div>
                            <div class="form-hint">
                                <i class="bi bi-info-circle"></i> Enter the user's full name
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Email Address <span class="required">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                                       placeholder="user@example.com" required>
                            </div>
                            <div class="form-hint">
                                <i class="bi bi-at"></i> Must be a valid email address
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Password Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-shield-lock"></i> Security
                    </h3>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Password <span class="required">*</span>
                            </label>
                            <div class="position-relative">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                                    <input type="password" name="password" id="password" 
                                           class="form-control" placeholder="••••••••" required>
                                </div>
                                <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength weak" id="passwordStrength"></div>
                            
                            <div class="password-hints">
                                <ul>
                                    <li id="lengthHint">At least 6 characters</li>
                                    <li id="uppercaseHint">Contains uppercase letter</li>
                                    <li id="lowercaseHint">Contains lowercase letter</li>
                                    <li id="numberHint">Contains number</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Confirm Password <span class="required">*</span>
                            </label>
                            <div class="position-relative">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                                    <input type="password" name="confirm_password" id="confirm_password" 
                                           class="form-control" placeholder="••••••••" required>
                                </div>
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div id="passwordMatch" class="form-hint mt-2"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Role Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-person-gear"></i> Role & Permissions
                    </h3>
                    
                    <div class="mb-4">
                        <label class="form-label">
                            User Role <span class="required">*</span>
                        </label>
                        
                        <div class="d-flex flex-wrap mb-3">
                            <span class="role-badge admin">
                                <i class="bi bi-shield-check me-1"></i> Admin
                            </span>
                            <span class="role-badge staff">
                                <i class="bi bi-briefcase me-1"></i> Staff
                            </span>
                            <span class="role-badge user">
                                <i class="bi bi-person me-1"></i> User
                            </span>
                        </div>
                        
                        <select name="role" class="form-control" required>
                            <option value="admin" <?= (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : '' ?>>Administrator</option>
                            <option value="staff" <?= (isset($_POST['role']) && $_POST['role'] == 'staff') ? 'selected' : '' ?>>Staff Member</option>
                            <option value="user" <?= (isset($_POST['role']) && $_POST['role'] == 'user' || !isset($_POST['role'])) ? 'selected' : '' ?>>Regular User</option>
                        </select>
                        
                        <div class="form-hint mt-2">
                            <i class="bi bi-info-circle"></i> 
                            <span id="roleDescription">Administrators have full system access</span>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Picture Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-person-circle"></i> Profile Picture
                    </h3>
                    
                    <div class="profile-upload-area" id="dropArea">
                        <input type="file" name="profile" id="profileInput" class="d-none" 
                               accept="image/*">
                        <div class="upload-icon">
                            <i class="bi bi-cloud-arrow-up-fill"></i>
                        </div>
                        <h4 class="mb-2">Upload Profile Picture</h4>
                        <p class="text-muted mb-3">
                            Drag & drop your image here or click to browse
                        </p>
                        <p class="text-muted small">
                            Supports JPG, PNG, GIF, WebP • Max 5MB
                        </p>
                        <div id="fileName" class="text-primary fw-bold mt-2"></div>
                        <div class="progress-bar" id="uploadProgress"></div>
                    </div>
                    
                    <!-- Image Preview -->
                    <div class="profile-preview-container" id="previewContainer" 
                         style="<?= $previewImage ? '' : 'display: none;' ?>">
                        <label class="form-label d-block mb-3">Preview</label>
                        <img id="profilePreview" src="<?= $previewImage ?: '../uploads/profile_pics/default_user.png' ?>" 
                             class="profile-preview" 
                             alt="Profile picture preview">
                        <p class="text-muted mt-3 small">
                            <i class="bi bi-arrow-clockwise"></i> This image will appear on the user's profile
                        </p>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="manage_users.php" class="btn btn-cancel">
                        <i class="bi bi-x-circle me-2"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-create">
                        <i class="bi bi-person-plus me-2"></i> Create User
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Footer Note -->
        <div class="text-center text-muted mt-4">
            <p class="small">
                <i class="bi bi-shield-check me-1"></i> 
                User accounts will have immediate access upon creation
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle functionality
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const toggleBtn = input.parentNode.querySelector('.password-toggle i');
            
            if (input.type === 'password') {
                input.type = 'text';
                toggleBtn.classList.remove('bi-eye');
                toggleBtn.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                toggleBtn.classList.remove('bi-eye-slash');
                toggleBtn.classList.add('bi-eye');
            }
        }
        
        // Password strength checker
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const passwordMatch = document.getElementById('passwordMatch');
        const passwordStrength = document.getElementById('passwordStrength');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            checkPasswordStrength(password);
            checkPasswordMatch();
        });
        
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);
        
        function checkPasswordStrength(password) {
            let strength = 0;
            
            // Check password criteria
            const hasLength = password.length >= 6;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[^A-Za-z0-9]/.test(password);
            
            // Update hints
            document.getElementById('lengthHint').className = hasLength ? 'valid' : '';
            document.getElementById('uppercaseHint').className = hasUppercase ? 'valid' : '';
            document.getElementById('lowercaseHint').className = hasLowercase ? 'valid' : '';
            document.getElementById('numberHint').className = hasNumber ? 'valid' : '';
            
            // Calculate strength
            if (hasLength) strength += 1;
            if (hasUppercase) strength += 1;
            if (hasLowercase) strength += 1;
            if (hasNumber) strength += 1;
            if (hasSpecial) strength += 1;
            
            // Update strength indicator
            passwordStrength.className = 'password-strength ';
            if (strength <= 1) {
                passwordStrength.classList.add('weak');
            } else if (strength <= 2) {
                passwordStrength.classList.add('fair');
            } else if (strength <= 3) {
                passwordStrength.classList.add('good');
            } else {
                passwordStrength.classList.add('strong');
            }
        }
        
        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (confirmPassword === '') {
                passwordMatch.innerHTML = '';
                return;
            }
            
            if (password === confirmPassword) {
                passwordMatch.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>Passwords match';
                passwordMatch.className = 'form-hint mt-2 text-success';
            } else {
                passwordMatch.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i>Passwords do not match';
                passwordMatch.className = 'form-hint mt-2 text-danger';
            }
        }
        
        // Role description
        const roleSelect = document.querySelector('select[name="role"]');
        const roleDescription = document.getElementById('roleDescription');
        
        roleSelect.addEventListener('change', function() {
            const descriptions = {
                'admin': 'Administrators have full system access and management privileges.',
                'staff': 'Staff members can manage content but have restricted system access.',
                'user': 'Regular users can access basic features and personal settings.'
            };
            
            roleDescription.textContent = descriptions[this.value] || '';
        });
        
        // Trigger initial role description
        roleSelect.dispatchEvent(new Event('change'));
        
        // Image upload and preview
        const dropArea = document.getElementById('dropArea');
        const profileInput = document.getElementById('profileInput');
        const profilePreview = document.getElementById('profilePreview');
        const previewContainer = document.getElementById('previewContainer');
        const fileName = document.getElementById('fileName');
        const uploadProgress = document.getElementById('uploadProgress');
        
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
        
        function updateFileName(name) {
            fileName.innerHTML = `<i class="bi bi-check-circle-fill text-success me-2"></i>${name}`;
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
        document.getElementById('createUserForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i> Creating...';
            submitBtn.disabled = true;
            
            // Add a small delay to show the loading state
            setTimeout(() => {
                submitBtn.innerHTML = '<i class="bi bi-check-circle me-2"></i> User Created!';
            }, 1000);
        });
        
        // Auto-focus on name input
        document.querySelector('input[name="name"]').focus();
    </script>
</body>
</html>