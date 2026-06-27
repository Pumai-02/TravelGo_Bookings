<?php
require '../auth.php';
require_role('admin');
require '../db.php';

// Fetch all users
$users = $conn->query("SELECT * FROM users ORDER BY id DESC");
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h3 class="mb-4">Manage Users</h3>

    <a href="users_create.php" class="btn btn-success mb-3">➕ Create User</a>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back</a>

    <table class="table table-bordered table-striped align-middle shadow-sm">
        <thead class="table-dark">
            <tr>
                <th width="60">ID</th>
                <th width="70">Photo</th>
                <th>Name</th>
                <th>Email</th>
                <th width="120">Role</th>
                <th width="180">Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($u = $users->fetch_assoc()): ?>
            <tr>

                <td><?= $u['id'] ?></td>

                <!-- Profile Picture -->
                <td>
                    <?php if ($u['profile_pic'] && file_exists("../" . $u['profile_pic'])): ?>
                        <img src="../<?= $u['profile_pic'] ?>" 
                             width="50" height="50" 
                             class="rounded-circle border">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/50?text=No+Img" 
                             class="rounded-circle border">
                    <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($u['name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>

                <td>
                    <span class="badge bg-primary"><?= htmlspecialchars($u['role']) ?></span>
                </td>

                <td>
                    <a href="users_edit.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-primary">
                        Edit
                    </a>

                    <a href="users_delete.php?id=<?= $u['id'] ?>" 
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Delete this user?');">
                        Delete
                    </a>
                </td>

            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

</div>

</body>
</html>
