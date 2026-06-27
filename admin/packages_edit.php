<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM packages WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) {
    die("Package not found");
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title']);
    $category = trim($_POST['category']);
    $price    = (float)$_POST['price'];
    $img_path = $p['image'];

    // Handle new image upload
    if (!empty($_FILES['image']['tmp_name'])) {
        $file = $_FILES['image'];
        $mime = mime_content_type($file['tmp_name']);
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (!in_array($mime, $allowed)) {
            $errors[] = "Invalid image format. Please upload JPG, PNG, WebP, or GIF files.";
        } else if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            $errors[] = "Image size must be less than 5MB.";
        } else {
            $folder = "../uploads/packages/";
            if (!is_dir($folder)) mkdir($folder, 0755, true);

            // Remove old image
            if ($img_path && file_exists("../" . $img_path)) {
                unlink("../" . $img_path);
            }

            $name = bin2hex(random_bytes(8)) . "." . pathinfo($file['name'], PATHINFO_EXTENSION);
            if (move_uploaded_file($file['tmp_name'], $folder . $name)) {
                $img_path = "uploads/packages/" . $name;
            } else {
                $errors[] = "Failed to upload image. Please try again.";
            }
        }
    }

    if (empty($title)) {
        $errors[] = "Package title is required.";
    }
    
    if ($price <= 0) {
        $errors[] = "Price must be greater than 0.";
    }

    if (!$errors) {
        $update = $conn->prepare(
            "UPDATE packages SET title=?, category=?, price=?, image=? WHERE id=?"
        );
        $update->bind_param("ssdsi", $title, $category, $price, $img_path, $id);
        $update->execute();

        $success = true;
        // Refresh package data
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Package - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --success-color: #4cc9f0;
            --light-bg: #f8f9fa;
            --card-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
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
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 1.5rem 2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2.5rem;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .admin-header h1 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
        }
        
        .admin-header p {
            opacity: 0.9;
            margin-bottom: 0;
            position: relative;
        }
        
        .package-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 2.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
        }
        
        .package-card:hover {
            box-shadow: var(--hover-shadow);
        }
        
        .form-section {
            margin-bottom: 2.5rem;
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
            display: flex;
            align-items: center;
        }
        
        .form-section-title i {
            margin-right: 10px;
            color: var(--primary-color);
        }
        
        .form-label {
            font-weight: 600;
            color: #444;
            margin-bottom: 0.5rem;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 1px solid #e1e5eb;
            transition: var(--transition);
            font-size: 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.15);
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border-radius: 10px 0 0 10px;
            border: 1px solid #e1e5eb;
            color: #666;
        }
        
        .image-preview-container {
            text-align: center;
            margin: 1.5rem 0;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: var(--border-radius);
            border: 2px dashed #dee2e6;
            transition: var(--transition);
        }
        
        .image-preview-container:hover {
            border-color: var(--primary-color);
        }
        
        .current-image {
            max-width: 100%;
            height: 200px;
            object-fit: contain;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 1rem;
            transition: var(--transition);
        }
        
        .current-image:hover {
            transform: scale(1.02);
        }
        
        .custom-file-upload {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background-color: #f8f9fa;
            margin-top: 1rem;
        }
        
        .custom-file-upload:hover {
            border-color: var(--primary-color);
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .file-upload-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn-secondary {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .alert-danger {
            background: linear-gradient(to right, #fee, #fdd);
            color: #721c24;
            border-left: 4px solid #f5c6cb;
        }
        
        .alert-success {
            background: linear-gradient(to right, #d4edda, #c3e6cb);
            color: #155724;
            border-left: 4px solid #c3e6cb;
        }
        
        .package-id-badge {
            background: linear-gradient(135deg, #4cc9f0 0%, #4895ef 100%);
            color: white;
            padding: 0.5rem 1.25rem;
            border-radius: 50px;
            display: inline-block;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #f0f0f0;
        }
        
        .price-input-container {
            position: relative;
        }
        
        .price-symbol {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            font-weight: 600;
            z-index: 3;
        }
        
        .price-input {
            padding-left: 35px !important;
        }
        
        @media (max-width: 768px) {
            .package-card {
                padding: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
        }
        
        .category-badge {
            background: #e9ecef;
            color: #495057;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .category-badge i {
            margin-right: 5px;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Header -->
        <div class="admin-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1><i class="bi bi-box-seam me-2"></i>Edit Package</h1>
                    <p>Update package details and settings</p>
                </div>
                <div class="package-id-badge mt-2 mt-md-0">
                    <i class="bi bi-tag me-1"></i> Package ID: <?= htmlspecialchars($id) ?>
                </div>
            </div>
        </div>
        
        <!-- Success Message -->
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill me-3 fs-4"></i>
                    <div>
                        <h5 class="alert-heading mb-1">Success!</h5>
                        <p class="mb-0">Package has been updated successfully.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Error Messages -->
        <?php if ($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-3 fs-4"></i>
                    <div>
                        <h5 class="alert-heading mb-1">Please fix the following errors:</h5>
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
        
        <!-- Package Card -->
        <div class="package-card">
            <form method="post" enctype="multipart/form-data" id="editPackageForm">
                
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="bi bi-info-circle"></i> Package Information
                    </h3>
                    
                    <!-- Current Category Badge -->
                    <div class="category-badge">
                        <i class="bi bi-grid"></i> Current Category: <?= htmlspecialchars($p['category'] ?: 'Uncategorized') ?>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Package Title <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-card-heading"></i></span>
                                <input type="text" name="title" class="form-control" 
                                       value="<?= htmlspecialchars($p['title']) ?>" 
                                       placeholder="Enter package title" required>
                            </div>
                            <div class="form-text">Give your package a descriptive title</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-tags"></i></span>
                                <input type="text" name="category" class="form-control" 
                                       value="<?= htmlspecialchars($p['category']) ?>" 
                                       placeholder="e.g., Travel, Food, Entertainment">
                            </div>
                            <div class="form-text">Optional category for organization</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price <span class="text-danger">*</span></label>
                            <div class="price-input-container">
                                <span class="price-symbol">$</span>
                                <input type="number" name="price" step="0.01" min="0.01"
                                       class="form-control price-input" 
                                       value="<?= number_format($p['price'], 2, '.', '') ?>" 
                                       placeholder="0.00" required>
                            </div>
                            <div class="form-text">Enter the package price in dollars</div>
                        </div>
                    </div>
                </div>
                
                <!-- Image Section -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="bi bi-image"></i> Package Image
                    </h3>
                    
                    <!-- Current Image Preview -->
                    <div class="image-preview-container">
                        <label class="form-label d-block mb-3">Current Image Preview</label>
                        <?php if ($p['image'] && file_exists("../" . $p['image'])): ?>
                            <img src="../<?= htmlspecialchars($p['image']) ?>" 
                                 class="current-image" 
                                 alt="Current Package Image">
                            <p class="text-muted mt-2">
                                <i class="bi bi-info-circle me-1"></i> 
                                Current image will be replaced if you upload a new one
                            </p>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                <p class="text-muted mt-3">No image currently set for this package</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Upload New Image -->
                    <div class="mb-3">
                        <label class="form-label">Upload New Image</label>
                        
                        <div class="custom-file-upload" onclick="document.getElementById('image').click()">
                            <div class="file-upload-icon">
                                <i class="bi bi-cloud-arrow-up"></i>
                            </div>
                            <h5>Click to upload or drag & drop</h5>
                            <p class="text-muted">Supports JPG, PNG, WebP, GIF (Max 5MB)</p>
                            <div id="file-name" class="text-primary fw-medium mt-2"></div>
                        </div>
                        
                        <input type="file" name="image" id="image" class="form-control d-none" 
                               accept="image/*" onchange="previewFile(event)">
                        
                        <div class="form-text mt-3">
                            <i class="bi bi-lightbulb me-1"></i> 
                            Recommended dimensions: 800x600px or similar aspect ratio
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="packages_list.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-2"></i> Back to List
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i> Update Package
                    </button>
                </div>
            </form>
        </div>
        
        <div class="text-center text-muted mt-4">
            <p><i class="bi bi-shield-check me-1"></i> Package Management System</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview uploaded file
        function previewFile(event) {
            const reader = new FileReader();
            reader.onload = function() {
                const output = document.querySelector('.current-image');
                if (output) {
                    output.src = reader.result;
                }
                
                // Show file name
                const fileName = document.getElementById('file-name');
                fileName.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i> ${event.target.files[0].name}`;
            };
            reader.readAsDataURL(event.target.files[0]);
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
            dropArea.style.borderColor = '#4361ee';
            dropArea.style.backgroundColor = 'rgba(67, 97, 238, 0.05)';
        }
        
        function unhighlight() {
            dropArea.style.borderColor = '#ddd';
            dropArea.style.backgroundColor = '#f8f9fa';
        }
        
        dropArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length) {
                document.getElementById('image').files = files;
                previewFile({target: {files: files}});
            }
        }
        
        // Form submission feedback
        document.getElementById('editPackageForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i> Updating...';
            submitBtn.disabled = true;
        });
        
        // Price input formatting
        const priceInput = document.querySelector('input[name="price"]');
        if (priceInput) {
            priceInput.addEventListener('blur', function() {
                if (this.value && !isNaN(this.value)) {
                    this.value = parseFloat(this.value).toFixed(2);
                }
            });
        }
    </script>
</body>
</html>