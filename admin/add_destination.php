<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$errors = [];
$previewImage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title']);
    $location = trim($_POST['location']);
    $price = (float) $_POST['price'];
    $description = trim($_POST['description']);

    // Validation
    if (empty($title)) $errors[] = "Destination title is required";
    if (empty($location)) $errors[] = "Location is required";
    if ($price <= 0) $errors[] = "Price must be greater than 0";
    if (empty($description)) $errors[] = "Description is required";
    
    // Upload image
    $imagePath = null;

    if (!empty($_FILES['image']['name'])) {
        $folder = "../uploads/destinations/";
        if (!is_dir($folder)) mkdir($folder, 0777, true);

        $file = $_FILES['image'];
        $mime = mime_content_type($file['tmp_name']);
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        
        if (!in_array($mime, $allowed)) {
            $errors[] = "Invalid image format. Please upload JPG, PNG, WebP, or GIF files.";
        } elseif ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
            $errors[] = "Image size must be less than 10MB";
        } else {
            $filename = time() . "_" . bin2hex(random_bytes(8)) . "." . pathinfo($file['name'], PATHINFO_EXTENSION);
            $target = $folder . $filename;

            if (move_uploaded_file($file["tmp_name"], $target)) {
                $imagePath = "uploads/destinations/" . $filename;
            } else {
                $errors[] = "Failed to upload image. Please try again.";
            }
        }
    } else {
        $errors[] = "Destination image is required";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO destinations (title, location, price, description, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiss", $title, $location, $price, $description, $imagePath);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Destination added successfully!";
            header("Location: manage_destinations.php");
            exit;
        } else {
            $errors[] = "Failed to add destination. Please try again.";
        }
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
    <title>Add New Destination - Travel Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3b82f6;
            --secondary-color: #1d4ed8;
            --accent-color: #60a5fa;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --light-bg: #f8fafc;
            --card-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            --border-radius: 20px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        body {
            background: linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding-top: 30px;
            padding-bottom: 50px;
        }
        
        .creation-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2.5rem 3rem;
            border-radius: var(--border-radius);
            margin-bottom: 3rem;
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
            background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.05' fill-rule='evenodd'/%3E%3C/svg%3E");
        }
        
        .creation-header h1 {
            font-weight: 800;
            margin-bottom: 0.5rem;
            position: relative;
            font-size: 2.5rem;
        }
        
        .creation-header p {
            opacity: 0.9;
            margin-bottom: 0;
            position: relative;
            font-size: 1.1rem;
            max-width: 600px;
        }
        
        .creation-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 3rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 2rem;
        }
        
        .creation-card:hover {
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
        
        .form-control, .form-select {
            border-radius: 14px;
            padding: 1rem 1.25rem;
            border: 2px solid #e2e8f0;
            transition: var(--transition);
            font-size: 1rem;
            background-color: #f8fafc;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
            background-color: white;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .input-group-text {
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            border: 2px solid #e2e8f0;
            border-right: none;
            border-radius: 14px 0 0 14px;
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
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .image-upload-area:hover {
            border-color: var(--primary-color);
            background-color: rgba(59, 130, 246, 0.03);
        }
        
        .image-upload-area.dragover {
            border-color: var(--success-color);
            background-color: rgba(16, 185, 129, 0.05);
        }
        
        .upload-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
            transition: var(--transition);
        }
        
        .image-upload-area:hover .upload-icon {
            transform: scale(1.1);
        }
        
        .image-preview-container {
            margin-top: 2.5rem;
            text-align: center;
        }
        
        .image-preview {
            max-width: 100%;
            max-height: 300px;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 4px solid white;
            transition: var(--transition);
        }
        
        .image-preview:hover {
            transform: scale(1.02);
        }
        
        .btn-create {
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
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.3);
        }
        
        .btn-create:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(59, 130, 246, 0.4);
        }
        
        .btn-cancel {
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
        
        .btn-cancel:hover {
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
        
        .price-container {
            position: relative;
            max-width: 300px;
        }
        
        .price-prefix {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #475569;
            font-weight: 700;
            font-size: 1.2rem;
            z-index: 2;
        }
        
        .price-input {
            padding-left: 50px !important;
            font-weight: 600;
            font-size: 1.2rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 1.5rem;
            justify-content: flex-end;
            margin-top: 3.5rem;
            padding-top: 2.5rem;
            border-top: 2px solid #f1f5f9;
        }
        
        .location-hint {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1rem;
        }
        
        .location-tag {
            background: #e0f2fe;
            color: var(--primary-color);
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid transparent;
            display: flex;
            align-items: center;
        }
        
        .location-tag:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
            border-color: var(--primary-color);
        }
        
        .location-tag i {
            margin-right: 6px;
        }
        
        .char-counter {
            text-align: right;
            font-size: 0.85rem;
            color: #64748b;
            margin-top: 0.5rem;
        }
        
        .char-counter.near-limit {
            color: var(--warning-color);
        }
        
        .char-counter.exceeded {
            color: #ef4444;
        }
        
        @media (max-width: 992px) {
            .creation-header {
                padding: 2rem;
            }
            
            .creation-header h1 {
                font-size: 2rem;
            }
            
            .creation-card {
                padding: 2rem;
            }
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
        
        .description-toolbar {
            background: #f8fafc;
            border-radius: 14px 14px 0 0;
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-bottom: none;
            display: flex;
            gap: 0.5rem;
        }
        
        .description-toolbar button {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            color: #64748b;
            transition: var(--transition);
        }
        
        .description-toolbar button:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .rich-text-area {
            border-radius: 0 0 14px 14px;
            min-height: 200px;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Creation Header -->
        <div class="creation-header">
            <div class="d-flex justify-content-between align-items-start flex-wrap">
                <div>
                    <h1><i class="fas fa-map-marker-alt me-3"></i>Add New Destination</h1>
                    <p>Create an exciting new travel destination with captivating details and imagery</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <span class="badge bg-light text-primary px-3 py-2" style="font-size: 1rem;">
                        <i class="fas fa-globe-americas me-2"></i> Travel Management
                    </span>
                </div>
            </div>
        </div>
        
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
        
        <!-- Creation Form Card -->
        <div class="creation-card">
            <form method="POST" enctype="multipart/form-data" id="createDestinationForm">
                
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-info-circle"></i> Destination Details
                    </h3>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Destination Title <span class="required">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-heading"></i></span>
                                <input type="text" name="title" class="form-control" 
                                       value="<?= isset($_POST['title']) ? htmlspecialchars($_POST['title']) : '' ?>"
                                       placeholder="e.g., Santorini Island Getaway" required
                                       autofocus>
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-lightbulb"></i> Choose an attractive and descriptive title
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Location <span class="required">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-map-pin"></i></span>
                                <input type="text" name="location" class="form-control" 
                                       value="<?= isset($_POST['location']) ? htmlspecialchars($_POST['location']) : '' ?>"
                                       placeholder="e.g., Greece, Mediterranean" required>
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-map-marked-alt"></i> Country, region, or specific area
                            </div>
                            
                            <!-- Quick Location Tags -->
                            <div class="location-hint">
                                <small class="text-muted d-block mb-2">Popular destinations:</small>
                                <span class="location-tag" onclick="setLocation('Paris, France')">
                                    <i class="fas fa-eiffel-tower"></i> Paris
                                </span>
                                <span class="location-tag" onclick="setLocation('Bali, Indonesia')">
                                    <i class="fas fa-umbrella-beach"></i> Bali
                                </span>
                                <span class="location-tag" onclick="setLocation('Tokyo, Japan')">
                                    <i class="fas fa-torii-gate"></i> Tokyo
                                </span>
                                <span class="location-tag" onclick="setLocation('New York, USA')">
                                    <i class="fas fa-city"></i> New York
                                </span>
                                <span class="location-tag" onclick="setLocation('Sydney, Australia')">
                                    <i class="fas fa-opera-house"></i> Sydney
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Price Per Person ($) <span class="required">*</span>
                            </label>
                            <div class="price-container">
                                <span class="price-prefix">$</span>
                                <input type="number" name="price" step="0.01" min="0.01" 
                                       class="form-control price-input" 
                                       value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '' ?>"
                                       placeholder="999.99" required>
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-dollar-sign"></i> Average cost per person for this destination
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Description Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-align-left"></i> Description
                    </h3>
                    
                    <div class="mb-4">
                        <label class="form-label">
                            Destination Description <span class="required">*</span>
                        </label>
                        
                        <!-- Simple Text Formatting Toolbar -->
                        <div class="description-toolbar">
                            <button type="button" onclick="formatText('bold')" title="Bold">
                                <i class="fas fa-bold"></i>
                            </button>
                            <button type="button" onclick="formatText('italic')" title="Italic">
                                <i class="fas fa-italic"></i>
                            </button>
                            <button type="button" onclick="formatText('underline')" title="Underline">
                                <i class="fas fa-underline"></i>
                            </button>
                            <button type="button" onclick="insertBullet()" title="Bullet List">
                                <i class="fas fa-list-ul"></i>
                            </button>
                            <button type="button" onclick="insertNumber()" title="Numbered List">
                                <i class="fas fa-list-ol"></i>
                            </button>
                        </div>
                        
                        <textarea name="description" id="description" class="form-control rich-text-area" 
                                  rows="6" placeholder="Describe the destination, attractions, activities, and unique experiences..."
                                  oninput="updateCharCount(this)" required><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                        
                        <div class="char-counter" id="charCounter">
                            <span id="charCount">0</span> / 2000 characters
                        </div>
                        
                        <div class="form-hint mt-3">
                            <i class="fas fa-keyboard"></i> 
                            Include key attractions, best time to visit, activities, and travel tips
                        </div>
                    </div>
                </div>
                
                <!-- Image Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-camera"></i> Destination Image
                    </h3>
                    
                    <div class="image-upload-area" id="dropArea">
                        <input type="file" name="image" id="imageInput" class="d-none" 
                               accept="image/*" required>
                        <div class="upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <h4 class="mb-3">Upload Destination Image</h4>
                        <p class="text-muted mb-3">
                            Drag & drop your image here or click to browse
                        </p>
                        <p class="text-muted small mb-4">
                            Supports JPG, PNG, WebP, GIF • Max 10MB • Recommended: 1200×800px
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
                             alt="Destination image preview">
                        <p class="text-muted mt-3 small">
                            <i class="fas fa-sync-alt"></i> This is how your destination will appear to travelers
                        </p>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="manage_destinations.php" class="btn btn-cancel">
                        <i class="fas fa-times-circle me-2"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-create">
                        <i class="fas fa-plus-circle me-2"></i> Add Destination
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Footer Note -->
        <div class="text-center text-muted mt-4">
            <p class="small">
                <i class="fas fa-plane me-1"></i> 
                New destinations will be visible to travelers immediately upon creation
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set location from quick tags
        function setLocation(location) {
            document.querySelector('input[name="location"]').value = location;
            
            // Visual feedback
            const tags = document.querySelectorAll('.location-tag');
            tags.forEach(tag => {
                tag.style.background = '#e0f2fe';
                tag.style.color = 'var(--primary-color)';
                tag.style.borderColor = 'transparent';
            });
            
            event.target.style.background = 'var(--primary-color)';
            event.target.style.color = 'white';
            event.target.style.borderColor = 'var(--primary-color)';
        }
        
        // Character counter for description
        function updateCharCount(textarea) {
            const charCount = textarea.value.length;
            const counter = document.getElementById('charCount');
            const counterContainer = document.getElementById('charCounter');
            
            counter.textContent = charCount;
            
            // Update styling based on character count
            if (charCount > 1800) {
                counterContainer.className = 'char-counter exceeded';
            } else if (charCount > 1500) {
                counterContainer.className = 'char-counter near-limit';
            } else {
                counterContainer.className = 'char-counter';
            }
        }
        
        // Initialize character count
        const descriptionTextarea = document.getElementById('description');
        updateCharCount(descriptionTextarea);
        
        // Simple text formatting functions
        function formatText(command) {
            const textarea = document.getElementById('description');
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selectedText = textarea.value.substring(start, end);
            
            let formattedText = '';
            let before = '';
            let after = '';
            
            switch(command) {
                case 'bold':
                    before = after = '**';
                    break;
                case 'italic':
                    before = after = '*';
                    break;
                case 'underline':
                    before = after = '__';
                    break;
            }
            
            if (selectedText) {
                formattedText = before + selectedText + after;
                textarea.value = textarea.value.substring(0, start) + formattedText + textarea.value.substring(end);
                textarea.selectionStart = start + before.length;
                textarea.selectionEnd = end + before.length;
            } else {
                formattedText = before + after;
                textarea.value = textarea.value.substring(0, start) + formattedText + textarea.value.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + before.length;
            }
            
            textarea.focus();
            updateCharCount(textarea);
        }
        
        function insertBullet() {
            const textarea = document.getElementById('description');
            const start = textarea.selectionStart;
            textarea.value = textarea.value.substring(0, start) + '\n• ' + textarea.value.substring(start);
            textarea.selectionStart = textarea.selectionEnd = start + 3;
            textarea.focus();
            updateCharCount(textarea);
        }
        
        function insertNumber() {
            const textarea = document.getElementById('description');
            const start = textarea.selectionStart;
            textarea.value = textarea.value.substring(0, start) + '\n1. ' + textarea.value.substring(start);
            textarea.selectionStart = textarea.selectionEnd = start + 4;
            textarea.focus();
            updateCharCount(textarea);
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
            fileName.innerHTML = `<i class="fas fa-check-circle text-success me-2"></i>${name}`;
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
        document.getElementById('createDestinationForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Creating...';
            submitBtn.disabled = true;
            
            // Add a small delay to show the loading state
            setTimeout(() => {
                submitBtn.innerHTML = '<i class="fas fa-check-circle me-2"></i> Destination Added!';
            }, 1500);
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