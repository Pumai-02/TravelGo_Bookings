<?php
require '../db.php';
require '../auth.php';
require_login();

// Escape output
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$uid = $_SESSION['user_id'];

// Use prepared statement (safer)
$stmt = $conn->prepare("
    SELECT b.*, d.title 
    FROM bookings b 
    LEFT JOIN destinations d ON b.destination_id = d.id
    WHERE b.user_id = ?
    ORDER BY b.id DESC
");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res = $stmt->get_result();
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>My Bookings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h3 class="mb-4">My Bookings</h3>
    <a href="../index.php" class="btn btn-secondary mb-3">← Back</a>

    <div class="card shadow-sm">
        <div class="card-body p-0">

            <table class="table table-striped mb-0">
                <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Destination</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Dates</th>
                </tr>
                </thead>
                <tbody>

                <?php if ($res->num_rows == 0): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No bookings found.</td></tr>
                <?php else: ?>
                    <?php while ($b = $res->fetch_assoc()): ?>
                        <tr>
                            <td><?= $b['id'] ?></td>
                            <td><?= e($b['title']) ?></td>
                            <td>$<?= number_format($b['total'], 2) ?></td>
                            <td><span class="badge bg-primary"><?= e($b['status']) ?></span></td>
                            <td><?= e($b['date_start']) ?> → <?= e($b['date_end']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

</div>

</body>
</html>
