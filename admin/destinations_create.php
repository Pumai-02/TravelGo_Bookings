<?php
require '../auth.php';
require_role('admin');
require '../db.php';

$errors = [];
$title = $description = $category = $location = '';
$price = $days = $nights = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $days = (int)($_POST['days'] ?? 0);
    $nights = (int)($_POST['nights'] ?? 0);

    if (!$title) $errors[] = "Title is required";
    if (!$description) $errors[] = "Description is required";
    if ($price <= 0) $errors[] = "Price must be greater than 0";
    if ($days < 0) $errors[] = "Days must be 0 or more";
    if ($nights < 0) $errors[] = "Nights must be 0 or more";

    $img_path = '';

    if (!empty($_FILES['image']['tmp_name'])) {
        $file = $_FILES['image'];
        $mime = mime_content_type($file['tmp_name']);
        $allowed = ['image/jpeg','image/png','image/webp'];

        if (!in_array($mime, $allowed)) {
            $errors[] = "Invalid image type (only JPG, PNG, WEBP allowed)";
        } else {
            $folder = '../uploads/destinations/';
            if (!is_dir($folder)) mkdir($folder, 0755, true);
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $newName = bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $folder . $newName)) {
                $errors[] = "Failed to move uploaded image";
            } else {
                $img_path = 'uploads/destinations/' . $newName;
            }
        }
    }

    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO destinations (title, description, price, category, location, days, nights, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdssiis", $title, $description, $price, $category, $location, $days, $nights, $img_path);
        $stmt->execute();
        header("Location: destinations_list.php");
        exit;
    }
}

function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Create Destination</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width:800px;">
    <h3 class="mb-4">Create New Destination</h3>

    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="card p-4 shadow-sm">
        <label class="form-label">Title</label>
        <input name="title" class="form-control mb-3" required value="<?= e($title) ?>">

        <label class="form-label">Description</label>
        <textarea name="description" class="form-control mb-3" rows="4" required><?= e($description) ?></textarea>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Price (USD)</label>
                <input name="price" type="number" step="0.01" class="form-control" required value="<?= e($price) ?>">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Days</label>
                <input name="days" type="number" min="0" class="form-control" value="<?= e($days) ?>">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Nights</label>
                <input name="nights" type="number" min="0" class="form-control" value="<?= e($nights) ?>">
            </div>
        </div>

        <label class="form-label">Category</label>
        <input name="category" class="form-control mb-3" value="<?= e($category) ?>">

        <label class="form-label">Location</label>
        <input name="location" class="form-control mb-3" value="<?= e($location) ?>">

        <label class="form-label">Image</label>
        <input type="file" name="image" class="form-control mb-3">

        <button class="btn btn-primary w-100">Create Destination</button>
    </form>

    <a href="destinations_list.php" class="btn btn-secondary mt-3">Back</a>
</div>
</body>
</html>
