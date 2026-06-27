<?php
require '../auth.php';
require_role('admin');
require '../db.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM destinations WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    header("Location: manage_destinations.php");
    exit();
}

$errors = [];
$success = false;
$previewImage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $location = trim($_POST['location']);
    $price = (float) $_POST['price'];
    $description = trim($_POST['description']);
    $imagePath = $data['image'];

    // Validation
    if (empty($title)) $errors[] = "Destination title is required";
    if (empty($location)) $errors[] = "Location is required";
    if ($price <= 0) $errors[] = "Price must be greater than 0";
    if (empty($description)) $errors[] = "Description is required";
    
    // Upload new image
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $folder = "../uploads/destinations/";
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        $file = $_FILES['image'];
        $fileTmpName = $file['tmp_name'];
        
        // Check if file is uploaded
        if (!file_exists($fileTmpName)) {
            $errors[] = "Temporary file not found. Please try again.";
        } else {
            $mime = mime_content_type($fileTmpName);
            $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            
            if (!in_array($mime, $allowed)) {
                $errors[] = "Invalid image format. Please upload JPG, PNG, WebP, or GIF files.";
            } elseif ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
                $errors[] = "Image size must be less than 10MB";
            } else {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $filename = time() . "_" . bin2hex(random_bytes(8)) . "." . $ext;
                $target = $folder . $filename;

                if (move_uploaded_file($fileTmpName, $target)) {
                    // Delete old image if it exists and is not default
                    if (!empty($data['image']) && file_exists("../" . $data['image']) && 
                        strpos($data['image'], 'uploads/destinations/') !== false) {
                        @unlink("../" . $data['image']);
                    }

                    $imagePath = "uploads/destinations/" . $filename;
                } else {
                    $errors[] = "Failed to upload image. Please try again.";
                }
            }
        }
    } elseif ($_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        // File upload error other than "no file"
        switch ($_FILES['image']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = "Image size too large. Maximum 10MB allowed.";
                break;
            case UPLOAD_ERR_PARTIAL:
                $errors[] = "Image upload was incomplete.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $errors[] = "Missing temporary folder.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $errors[] = "Failed to write image to disk.";
                break;
            case UPLOAD_ERR_EXTENSION:
                $errors[] = "Image upload stopped by extension.";
                break;
            default:
                $errors[] = "Unknown upload error occurred.";
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE destinations SET title=?, location=?, price=?, description=?, image=? WHERE id=?");
        $stmt->bind_param("ssissi", $title, $location, $price, $description, $imagePath, $id);
        
        if ($stmt->execute()) {
            $success = true;
            // Refresh data
            $stmt = $conn->prepare("SELECT * FROM destinations WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
        } else {
            $errors[] = "Failed to update destination. Please try again.";
        }
    } else {
        // Keep uploaded image for preview
        if (!empty($_FILES['image']['tmp_name']) && file_exists($_FILES['image']['tmp_name'])) {
            $mime = mime_content_type($_FILES['image']['tmp_name']);
            $previewImage = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($_FILES['image']['tmp_name']));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Destination - Travel Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #8b5cf6;
            --secondary-color: #7c3aed;
            --accent-color: #a78bfa;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --light-bg: #f8fafc;
            --card-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            --border-radius: 20px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        body {
            background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding-top: 30px;
            padding-bottom: 50px;
        }
        
        .edit-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2.5rem 3rem;
            border-radius: var(--border-radius);
            margin-bottom: 3rem;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .edit-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.05' fill-rule='evenodd'/%3E%3C/svg%3E");
        }
        
        .edit-header h1 {
            font-weight: 800;
            margin-bottom: 0.5rem;
            position: relative;
            font-size: 2.5rem;
        }
        
        .edit-header p {
            opacity: 0.9;
            margin-bottom: 0;
            position: relative;
            font-size: 1.1rem;
            max-width: 600px;
        }
        
        .edit-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 3rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 2rem;
        }
        
        .edit-card:hover {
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
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.15);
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
        
        .image-section {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            align-items: flex-start;
        }
        
        .current-image-container {
            flex: 1;
            min-width: 300px;
        }
        
        .image-upload-container {
            flex: 2;
            min-width: 300px;
        }
        
        .current-image {
            max-width: 100%;
            height: auto;
            max-height: 300px;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 4px solid white;
            transition: var(--transition);
        }
        
        .current-image:hover {
            transform: scale(1.02);
        }
        
        .image-upload-area {
            border: 3px dashed #cbd5e1;
            border-radius: var(--border-radius);
            padding: 2rem;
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
            background-color: rgba(139, 92, 246, 0.03);
        }
        
        .image-upload-area.dragover {
            border-color: var(--success-color);
            background-color: rgba(16, 185, 129, 0.05);
        }
        
        .upload-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
            transition: var(--transition);
        }
        
        .image-upload-area:hover .upload-icon {
            transform: scale(1.1);
        }
        
        .image-preview-container {
            margin-top: 1.5rem;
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
        
        .btn-update {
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
            box-shadow: 0 8px 20px rgba(139, 92, 246, 0.3);
        }
        
        .btn-update:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(139, 92, 246, 0.4);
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
        
        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border-left: 6px solid #10b981;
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
        
        .destination-id-badge {
            background: linear-gradient(135deg, #c4b5fd, #a78bfa);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            display: inline-block;
            font-size: 1rem;
            font-weight: 700;
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.2);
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
            .edit-header {
                padding: 2rem;
            }
            
            .edit-header h1 {
                font-size: 2rem;
            }
            
            .edit-card {
                padding: 2rem;
            }
            
            .image-section {
                flex-direction: column;
            }
        }
        
        @media (max-width: 768px) {
            .edit-header {
                padding: 1.5rem;
            }
            
            .edit-card {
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
            border: none;
            cursor: pointer;
        }
        
        .description-toolbar button:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .rich-text-area {
            border-radius: 0 0 14px 14px;
            min-height: 200px;
        }
        
        .stats-card {
            background: linear-gradient(135deg, #f5f3ff, #ede9fe);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 5px solid var(--primary-color);
        }
        
        .stats-card h6 {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stats-card p {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 0;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Edit Header -->
        <div class="edit-header">
            <div class="d-flex justify-content-between align-items-start flex-wrap">
                <div>
                    <h1><i class="fas fa-edit me-3"></i>Edit Destination</h1>
                    <p>Update destination details, imagery, and pricing information</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <div class="destination-id-badge">
                        <i class="fas fa-hashtag me-2"></i> ID: <?= htmlspecialchars($id) ?>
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
                        <h5 class="alert-heading mb-2">Success!</h5>
                        <p class="mb-0">Destination has been updated successfully.</p>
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
        
        <!-- Edit Form Card -->
        <div class="edit-card">
            <form method="POST" enctype="multipart/form-data" id="editDestinationForm">
                
                <!-- Destination Stats -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stats-card">
                            <h6><i class="fas fa-calendar-day me-2"></i>Last Updated</h6>
                            <p><?= date('F j, Y', strtotime($data['created_at'] ?? 'now')) ?></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stats-card">
                            <h6><i class="fas fa-dollar-sign me-2"></i>Current Price</h6>
                            <p>$<?= number_format($data['price'], 2) ?></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stats-card">
                            <h6><i class="fas fa-map-marker-alt me-2"></i>Location</h6>
                            <p><?= htmlspecialchars($data['location']) ?></p>
                        </div>
                    </div>
                </div>
                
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
                                       value="<?= htmlspecialchars($data['title']) ?>" 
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
                                       value="<?= htmlspecialchars($data['location']) ?>" 
                                       placeholder="e.g., Greece, Mediterranean" required>
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-map-marked-alt"></i> Country, region, or specific area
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
                                       value="<?= number_format($data['price'], 2, '.', '') ?>" 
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
                                  oninput="updateCharCount(this)" required><?= htmlspecialchars($data['description']) ?></textarea>
                        
                        <div class="char-counter" id="charCounter">
                            <span id="charCount"><?= strlen($data['description']) ?></span> / 2000 characters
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
                        <i class="fas fa-images"></i> Destination Image
                    </h3>
                    
                    <div class="image-section">
                        <!-- Current Image -->
                        <div class="current-image-container">
                            <label class="form-label">
                                <i class="fas fa-image me-2"></i> Current Image
                            </label>
                            <?php if (!empty($data['image']) && file_exists("../" . $data['image'])): ?>
                                <img src="../<?= htmlspecialchars($data['image']) ?>" 
                                     class="current-image" 
                                     alt="Current destination image"
                                     onerror="this.src='https://via.placeholder.com/600x400?text=Image+Not+Found'">
                                <div class="form-hint mt-2">
                                    <i class="fas fa-info-circle"></i> 
                                    Current image will be replaced if you upload a new one
                                </div>
                            <?php else: ?>
                                <div class="image-upload-area">
                                    <div class="upload-icon">
                                        <i class="fas fa-image"></i>
                                    </div>
                                    <h5>No Image Available</h5>
                                    <p class="text-muted">Upload an image for this destination</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Image Upload -->
                        <div class="image-upload-container">
                            <label class="form-label">
                                <i class="fas fa-cloud-upload-alt me-2"></i> Upload New Image (Optional)
                            </label>
                            
                            <div class="image-upload-area" id="dropArea">
                                <input type="file" name="image" id="imageInput" class="d-none" 
                                       accept="image/jpeg,image/png,image/webp,image/gif">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <h5 class="mb-2">Drag & drop or click to upload</h5>
                                <p class="text-muted mb-3">
                                    Replace the current destination image (optional)
                                </p>
                                <p class="text-muted small mb-4">
                                    Supports JPG, PNG, WebP, GIF • Max 10MB
                                </p>
                                <div id="fileName" class="text-primary fw-bold mt-2"></div>
                                <div class="progress" style="display: none;">
                                    <div class="progress-bar" id="uploadProgress" style="width: 0%"></div>
                                </div>
                            </div>
                            
                            <!-- New Image Preview -->
                            <div class="image-preview-container" id="previewContainer" 
                                 style="<?= $previewImage ? '' : 'display: none;' ?>">
                                <label class="form-label d-block mb-3">New Image Preview</label>
                                <img id="imagePreview" src="<?= $previewImage ?>" 
                                     class="image-preview" 
                                     alt="New destination image preview"
                                     onerror="this.style.display='none'">
                                <p class="text-muted mt-3 small">
                                    <i class="fas fa-sync-alt"></i> This will replace the current image
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="manage_destinations.php" class="btn btn-cancel">
                        <i class="fas fa-times-circle me-2"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-update" id="submitBtn">
                        <i class="fas fa-save me-2"></i> Update Destination
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Footer Note -->
        <div class="text-center text-muted mt-4">
            <p class="small">
                <i class="fas fa-plane me-1"></i> 
                Changes will be visible to travelers immediately upon update
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
        if (descriptionTextarea) {
            updateCharCount(descriptionTextarea);
        }
        
        // Simple text formatting functions
        function formatText(command) {
            const textarea = document.getElementById('description');
            if (!textarea) return;
            
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selectedText = textarea.value.substring(start, end);
            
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
                const formattedText = before + selectedText + after;
                textarea.value = textarea.value.substring(0, start) + formattedText + textarea.value.substring(end);
                textarea.selectionStart = start + before.length;
                textarea.selectionEnd = end + before.length;
            } else {
                const formattedText = before + after;
                textarea.value = textarea.value.substring(0, start) + formattedText + textarea.value.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + before.length;
            }
            
            textarea.focus();
            updateCharCount(textarea);
        }
        
        function insertBullet() {
            const textarea = document.getElementById('description');
            if (!textarea) return;
            
            const start = textarea.selectionStart;
            textarea.value = textarea.value.substring(0, start) + '\n• ' + textarea.value.substring(start);
            textarea.selectionStart = textarea.selectionEnd = start + 3;
            textarea.focus();
            updateCharCount(textarea);
        }
        
        function insertNumber() {
            const textarea = document.getElementById('description');
            if (!textarea) return;
            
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
        
        if (dropArea && imageInput) {
            // Click to upload
            dropArea.addEventListener('click', () => imageInput.click());
            
            // File selection
            imageInput.addEventListener('change', function() {
                if (this.files && this.files.length) {
                    const file = this.files[0];
                    if (file.type.match('image.*')) {
                        updateFileName(file.name);
                        previewImage(file);
                    } else {
                        alert('Please select an image file (JPG, PNG, GIF, WebP)');
                        this.value = '';
                    }
                }
            });
            
            // Drag and drop functionality
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, preventDefaults, false);
                document.body.addEventListener(eventName, preventDefaults, false);
            });
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            function highlight() {
                dropArea.classList.add('dragover');
            }
            
            function unhighlight() {
                dropArea.classList.remove('dragover');
            }
            
            ['dragenter', 'dragover'].forEach(eventName => {
                dropArea.addEventListener(eventName, highlight, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, unhighlight, false);
            });
            
            dropArea.addEventListener('drop', handleDrop, false);
            
            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                
                if (files && files.length) {
                    const file = files[0];
                    if (file.type.match('image.*')) {
                        imageInput.files = files;
                        updateFileName(file.name);
                        previewImage(file);
                    } else {
                        alert('Please drop an image file (JPG, PNG, GIF, WebP)');
                    }
                }
            }
        }
        
        function updateFileName(name) {
            if (fileName) {
                fileName.innerHTML = `<i class="fas fa-check-circle text-success me-2"></i>${name}`;
            }
        }
        
        function previewImage(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                if (imagePreview) {
                    imagePreview.src = e.target.result;
                }
                if (previewContainer) {
                    previewContainer.style.display = 'block';
                }
            };
            reader.readAsDataURL(file);
        }
        
        // Form submission feedback
        const form = document.getElementById('editDestinationForm');
        const submitBtn = document.getElementById('submitBtn');
        
        if (form && submitBtn) {
            form.addEventListener('submit', function(e) {
                // Basic client-side validation
                const title = this.querySelector('input[name="title"]').value.trim();
                const location = this.querySelector('input[name="location"]').value.trim();
                const price = parseFloat(this.querySelector('input[name="price"]').value);
                const description = this.querySelector('textarea[name="description"]').value.trim();
                
                let isValid = true;
                let errorMessage = '';
                
                if (!title) {
                    errorMessage = 'Destination title is required';
                    isValid = false;
                } else if (!location) {
                    errorMessage = 'Location is required';
                    isValid = false;
                } else if (isNaN(price) || price <= 0) {
                    errorMessage = 'Price must be greater than 0';
                    isValid = false;
                } else if (!description) {
                    errorMessage = 'Description is required';
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                    alert(errorMessage);
                    return false;
                }
                
                // Show loading state
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Updating...';
                submitBtn.disabled = true;
                
                // Re-enable after 3 seconds in case submission fails
                setTimeout(() => {
                    submitBtn.innerHTML = '<i class="fas fa-save me-2"></i> Update Destination';
                    submitBtn.disabled = false;
                }, 3000);
                
                return true;
            });
        }
        
        // Price formatting
        const priceInput = document.querySelector('.price-input');
        if (priceInput) {
            priceInput.addEventListener('blur', function() {
                if (this.value && !isNaN(this.value)) {
                    const value = parseFloat(this.value);
                    this.value = value.toFixed(2);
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
        const titleInput = document.querySelector('input[name="title"]');
        if (titleInput) {
            titleInput.focus();
        }
        
        // Initialize Bootstrap tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
</body>
</html>