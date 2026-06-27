<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$errors = [];
$previewImage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title']);
    $category = trim($_POST['category']);
    $price    = (float)$_POST['price'];
    $img_path = "";

    // Validation
    if (!$title) $errors[] = "Title required";
    if ($price <= 0) $errors[] = "Price must be greater than 0";

    // IMAGE UPLOAD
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

            $name = bin2hex(random_bytes(8)) . "." . pathinfo($file['name'], PATHINFO_EXTENSION);
            if (move_uploaded_file($file['tmp_name'], $folder . $name)) {
                $img_path = "uploads/packages/" . $name;
            } else {
                $errors[] = "Failed to upload image. Please try again.";
            }
        }
    } else {
        $errors[] = "Package image is required";
    }

    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO packages(title,category,price,image) VALUES(?,?,?,?)");
        $stmt->bind_param("ssds", $title, $category, $price, $img_path);
        $stmt->execute();
        
        // Redirect with success message
        $_SESSION['success_message'] = "Package created successfully!";
        header("Location: packages_list.php");
        exit;
    } else {
        // Keep uploaded image for preview
        if (!empty($_FILES['image']['tmp_name']) && empty($errors[0])) {
            $previewImage = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file['tmp_name']));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Package - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #6d28d9;
            --secondary-color: #8b5cf6;
            --accent-color: #a78bfa;
            --success-color: #10b981;
            --light-bg: #f8fafc;
            --card-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
            --border-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        body {
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%);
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
            color: #1e293b;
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
            color: #ef4444;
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
            box-shadow: 0 0 0 4px rgba(109, 40, 217, 0.15);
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
        
        .image-upload-area {
            border: 3px dashed #cbd5e1;
            border-radius: var(--border-radius);
            padding: 3rem 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background-color: #f8fafc;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .image-upload-area:hover {
            border-color: var(--primary-color);
            background-color: rgba(109, 40, 217, 0.03);
        }
        
        .image-upload-area.dragover {
            border-color: var(--success-color);
            background-color: rgba(16, 185, 129, 0.05);
        }
        
        .upload-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
            transition: var(--transition);
        }
        
        .image-upload-area:hover .upload-icon {
            transform: scale(1.1);
        }
        
        .image-preview-container {
            margin-top: 2rem;
            text-align: center;
        }
        
        .image-preview {
            max-width: 100%;
            max-height: 250px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border: 3px solid white;
            transition: var(--transition);
        }
        
        .image-preview:hover {
            transform: scale(1.02);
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
            text-transform: uppercase;
            box-shadow: 0 5px 15px rgba(109, 40, 217, 0.3);
        }
        
        .btn-create:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(109, 40, 217, 0.4);
        }
        
        .btn-back {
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
        
        .btn-back:hover {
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
            border-left: 5px solid #f87171;
        }
        
        .price-container {
            position: relative;
            max-width: 250px;
        }
        
        .price-prefix {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #475569;
            font-weight: 700;
            font-size: 1.1rem;
            z-index: 2;
        }
        
        .price-input {
            padding-left: 45px !important;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid #f1f5f9;
        }
        
        .category-hint {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .category-tag {
            background: #e0e7ff;
            color: var(--primary-color);
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: 1px solid transparent;
        }
        
        .category-tag:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .creation-header {
                padding: 1.5rem;
            }
            
            .creation-card {
                padding: 1.5rem;
            }
            
            .action-bbuttons {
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
    </style>
</head>

<body>
    <div class="container">
        <!-- Creation Header -->
        <div class="creation-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1><i class="bi bi-plus-circle-dotted me-2"></i>Create New Package</h1>
                    <p>Add a new package to your offerings with attractive details</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <span class="badge bg-light text-primary px-3 py-2" style="font-size: 1rem;">
                        <i class="bi bi-lightning-charge me-1"></i> Quick Creation
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Error Messages -->
        <?php if ($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-start">
                    <i class="bi bi-exclamation-octagon-fill me-3 fs-4"></i>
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
        
        <!-- Creation Form Card -->
        <div class="creation-card">
            <form method="post" enctype="multipart/form-data" id="createPackageForm">
                
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-card-text"></i> Package Details
                    </h3>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Package Title <span class="required">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-card-heading"></i></span>
                                <input type="text" name="title" class="form-control" 
                                       value="<?= isset($_POST['title']) ? htmlspecialchars($_POST['title']) : '' ?>"
                                       placeholder="e.g., Premium Vacation Package" required
                                       autofocus>
                            </div>
                            <div class="form-hint">
                                <i class="bi bi-info-circle"></i> Choose a descriptive and attractive title
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <label class="form-label">Category</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-tags"></i></span>
                                <input type="text" name="category" class="form-control" 
                                       value="<?= isset($_POST['category']) ? htmlspecialchars($_POST['category']) : '' ?>"
                                       placeholder="e.g., Travel, Food, Adventure">
                            </div>
                            <div class="form-hint">
                                <i class="bi bi-lightbulb"></i> Optional - helps with organization
                            </div>
                            
                            <!-- Quick Category Tags -->
                            <div class="category-hint">
                                <small class="text-muted d-block mb-2">Quick select:</small>
                                <span class="category-tag" onclick="setCategory('Travel')">Travel</span>
                                <span class="category-tag" onclick="setCategory('Food & Dining')">Food & Dining</span>
                                <span class="category-tag" onclick="setCategory('Adventure')">Adventure</span>
                                <span class="category-tag" onclick="setCategory('Wellness')">Wellness</span>
                                <span class="category-tag" onclick="setCategory('Entertainment')">Entertainment</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Price <span class="required">*</span>
                            </label>
                            <div class="price-container">
                                <span class="price-prefix">$</span>
                                <input type="number" name="price" step="0.01" min="0.01" 
                                       class="form-control price-input" 
                                       value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '' ?>"
                                       placeholder="99.99" required>
                            </div>
                            <div class="form-hint">
                                <i class="bi bi-currency-dollar"></i> Enter the package price in USD
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Image Upload Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-image"></i> Package Image
                    </h3>
                    
                    <div class="image-upload-area" id="dropArea">
                        <input type="file" name="image" id="imageInput" class="d-none" 
                               accept="image/*" required>
                        <div class="upload-icon">
                            <i class="bi bi-cloud-arrow-up-fill"></i>
                        </div>
                        <h4 class="mb-2">Upload Package Image</h4>
                        <p class="text-muted mb-3">
                            Drag & drop your image here or click to browse
                        </p>
                        <p class="text-muted small">
                            Supports JPG, PNG, WebP, GIF • Max 5MB
                        </p>
                        <div id="fileName" class="text-primary fw-bold mt-2"></div>
                        <div class="progress-bar" id="uploadProgress"></div>
                    </div>
                    
                    <!-- Image Preview -->
                    <div class="image-preview-container" id="previewContainer" 
                         style="<?= $previewImage ? '' : 'display: none;' ?>">
                        <label class="form-label d-block mb-3">Image Preview</label>
                        <img id="imagePreview" src="<?= $previewImage ?>" 
                             class="image-preview" 
                             alt="Package image preview">
                        <p class="text-muted mt-3 small">
                            <i class="bi bi-arrow-clockwise"></i> This is how your package will appear
                        </p>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="packages_list.php" class="btn btn-back">
                        <i class="bi bi-arrow-left me-2"></i> Back to List
                    </a>
                    <button type="submit" class="btn btn-create">
                        <i class="bi bi-plus-circle me-2"></i> Create Package
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Footer Note -->
        <div class="text-center text-muted mt-4">
            <p class="small">
                <i class="bi bi-shield-check me-1"></i> 
                All package details will be reviewed before publishing
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set category from quick tags
        function setCategory(category) {
            document.querySelector('input[name="category"]').value = category;
            
            // Visual feedback
            const tags = document.querySelectorAll('.category-tag');
            tags.forEach(tag => {
                tag.style.background = '#e0e7ff';
                tag.style.color = 'var(--primary-color)';
            });
            
            event.target.style.background = 'var(--primary-color)';
            event.target.style.color = 'white';
        }
        
        // Image upload and preview
        const dropArea = document.getElementById('dropArea');
        const imageInput = document.getElementById('imageInput');
        const imagePreview = document.getElementById('imagePreview');
        const previewContainer = document.getElementById('previewContainer');
        const fileName = document.getElementById('fileName');
        const uploadProgress = document.getElementById('uploadProgress');
        
        // Click to upload
        dropArea.addEventListener('click', () => imageInput.click());
        
        // File selection
        imageInput.addEventListener('change', function() {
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
                imageInput.files = files;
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
                imagePreview.src = e.target.result;
                previewContainer.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
        
        // Form submission feedback
        document.getElementById('createPackageForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i> Creating...';
            submitBtn.disabled = true;
            
            // Add a small delay to show the loading state
            setTimeout(() => {
                submitBtn.innerHTML = '<i class="bi bi-check-circle me-2"></i> Package Created!';
            }, 1000);
        });
        
        // Price formatting
        const priceInput = document.querySelector('.price-input');
        if (priceInput) {
            priceInput.addEventListener('blur', function() {
                if (this.value && !isNaN(this.value)) {
                    this.value = parseFloat(this.value).toFixed(2);
                }
            });
            
            // Live format while typing
            priceInput.addEventListener('input', function() {
                let value = this.value.replace(/[^\d.]/g, '');
                const parts = value.split('.');
                
                if (parts.length > 2) {
                    value = parts[0] + '.' + parts.slice(1).join('');
                }
                
                if (parts[1] && parts[1].length > 2) {
                    value = parts[0] + '.' + parts[1].substring(0, 2);
                }
                
                this.value = value;
            });
        }
        
        // Auto-focus on title input
        document.querySelector('input[name="title"]').focus();
    </script>
</body>
</html>