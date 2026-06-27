<?php
require '../auth.php';
require_role('admin');
require '../db.php';

function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

$res = $conn->query("SELECT * FROM destinations ORDER BY id DESC");
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Destinations</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">🌎 Destinations</h3>
        <div>
            <a class="btn btn-success" href="destinations_create.php">➕ Create</a>
            <a class="btn btn-secondary" href="dashboard.php">Back</a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-striped mb-0">
                <thead class="table-dark">
                <tr>
                    <th width="60">ID</th>
                    <th>Title</th>
                    <th>Location</th>
                    <th>Price</th>
                    <th>Days / Nights</th>
                    <th width="120">Image</th>
                    <th width="180">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php while($d = $res->fetch_assoc()): ?>
                <tr>
                    <td><?= $d['id'] ?></td>
                    <td><?= e($d['title']) ?></td>
                    <td><?= e($d['location']) ?></td>
                    <td>$<?= number_format($d['price'],2) ?></td>
                    <td><?= (int)$d['days'] ?> / <?= (int)$d['nights'] ?></td>
                    <td>
                        <?php $img = $d['image']; if($img && file_exists('../'.$img)): ?>
                            <img src="../<?= e($img) ?>" style="height:60px;object-fit:cover;border-radius:4px;">
                        <?php else: ?>
                            <span class="text-muted">No image</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a class="btn btn-sm btn-primary" href="destinations_edit.php?id=<?= $d['id'] ?>">Edit</a>
                        <a class="btn btn-sm btn-danger" href="destinations_delete.php?id=<?= $d['id'] ?>" onclick="return confirm('Delete this destination?')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
