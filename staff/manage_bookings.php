<?php
require '../auth.php';
require_role('staff');
require '../db.php';

// Safe HTML output
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$sql = "
    SELECT 
        b.*, 
        u.name AS user_name, 
        d.title AS destination
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN destinations d ON b.destination_id = d.id
    ORDER BY b.id DESC
";
$res = $conn->query($sql);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Dashboard - Manage Bookings</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --success-color: #4cc9f0;
            --light-bg: #f8fafc;
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
            --border-radius: 12px;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background-color: #f9fafb;
            color: #333;
            padding-top: 0;
        }
        
        .navbar-brand {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 2.5rem 0;
            margin-bottom: 2.5rem;
            border-radius: 0 0 var(--border-radius) var(--border-radius);
            box-shadow: var(--card-shadow);
        }
        
        .dashboard-header h1 {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
        }
        
        .dashboard-header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .main-container {
            padding: 0 1.5rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .stats-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            margin-bottom: 1.5rem;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px -15px rgba(67, 97, 238, 0.15);
        }
        
        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1rem;
        }
        
        .stats-icon.bookings {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
        }
        
        .stats-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .stats-card p {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 0;
        }
        
        .bookings-table-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-top: 1.5rem;
        }
        
        .table-header {
            padding: 1.5rem 1.5rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .table-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.5rem;
            color: #1e293b;
            margin: 0;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .bookings-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .bookings-table thead th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
            padding: 1.25rem 1.5rem;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }
        
        .bookings-table tbody tr {
            border-bottom: 1px solid #f1f5f9;
            transition: background-color 0.2s ease;
        }
        
        .bookings-table tbody tr:hover {
            background-color: #f8fafc;
        }
        
        .bookings-table tbody td {
            padding: 1.25rem 1.5rem;
            vertical-align: middle;
            color: #334155;
        }
        
        .status-badge {
            padding: 0.5rem 0.9rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        
        .status-confirmed {
            background-color: rgba(72, 187, 120, 0.1);
            color: #48bb78;
        }
        
        .status-pending {
            background-color: rgba(246, 173, 85, 0.1);
            color: #f6ad55;
        }
        
        .status-cancelled {
            background-color: rgba(245, 101, 101, 0.1);
            color: #f56565;
        }
        
        .status-completed {
            background-color: rgba(66, 153, 225, 0.1);
            color: #4299e1;
        }
        
        .btn-view {
            background-color: var(--primary-color);
            color: white;
            border-radius: 8px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-view:hover {
            background-color: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn-back {
            background-color: #e2e8f0;
            color: #475569;
            border-radius: 8px;
            padding: 0.7rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-back:hover {
            background-color: #cbd5e1;
            color: #334155;
            transform: translateY(-2px);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #64748b;
        }
        
        .empty-state-icon {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1.5rem;
        }
        
        .empty-state h4 {
            color: #475569;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            max-width: 400px;
            margin: 0 auto 1.5rem;
        }
        
        .search-box {
            max-width: 300px;
            position: relative;
        }
        
        .search-box input {
            border-radius: 8px;
            padding: 0.7rem 1rem 0.7rem 2.8rem;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        
        .search-box input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }
        
        .total-amount {
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #475569;
            margin-right: 0.75rem;
        }
        
        .user-cell {
            display: flex;
            align-items: center;
        }
        
        .destination-cell {
            font-weight: 500;
            color: #1e293b;
        }
        
        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1.5rem 0;
                border-radius: 0;
            }
            
            .dashboard-header h1 {
                font-size: 1.8rem;
            }
            
            .main-container {
                padding: 0 1rem;
            }
            
            .table-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .search-box {
                max-width: 100%;
                width: 100%;
            }
            
            .stats-card {
                padding: 1.25rem;
            }
        }
    </style>
</head>
<body>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="main-container">
            <nav class="navbar navbar-expand-lg navbar-dark p-0 mb-4">
                <div class="container-fluid p-0">
                    <a class="navbar-brand d-flex align-items-center" href="#">
                        <i class="bi bi-compass me-2" style="font-size: 1.8rem;"></i>
                        <span>TravelEase Staff</span>
                    </a>
                </div>
            </nav>
            
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1>Manage Bookings</h1>
                    <p>View and manage all travel bookings from customers</p>
                </div>
                <a class="btn-back" href="dashboard.php">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <div class="main-container">
        
        <!-- Stats Cards -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon bookings">
                        <i class="bi bi-journal-text"></i>
                    </div>
                    <h3><?php echo $res->num_rows; ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon bookings">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <h3>
                        <?php
                        $totalRevenue = 0;
                        $res->data_seek(0); // Reset pointer
                        while ($r = $res->fetch_assoc()) {
                            $totalRevenue += $r['total'];
                        }
                        $res->data_seek(0); // Reset pointer again for table display
                        echo '$' . number_format($totalRevenue, 0);
                        ?>
                    </h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon bookings">
                        <i class="bi bi-person-check"></i>
                    </div>
                    <h3>
                        <?php
                        $confirmedCount = 0;
                        $res_temp = $conn->query($sql);
                        while ($r = $res_temp->fetch_assoc()) {
                            if (strtolower($r['status']) === 'confirmed') {
                                $confirmedCount++;
                            }
                        }
                        echo $confirmedCount;
                        ?>
                    </h3>
                    <p>Confirmed Bookings</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon bookings">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <h3>
                        <?php
                        $pendingCount = 0;
                        $res_temp = $conn->query($sql);
                        while ($r = $res_temp->fetch_assoc()) {
                            if (strtolower($r['status']) === 'pending') {
                                $pendingCount++;
                            }
                        }
                        echo $pendingCount;
                        ?>
                    </h3>
                    <p>Pending Bookings</p>
                </div>
            </div>
        </div>
        
        <!-- Bookings Table -->
        <div class="bookings-table-container">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="bi bi-table me-2"></i>All Bookings
                </h2>
                
                <div class="search-box">
                    <i class="bi bi-search search-icon"></i>
                    <input type="text" class="form-control" id="searchInput" placeholder="Search bookings...">
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Destination</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($res->num_rows > 0): ?>
                            <?php while ($r = $res->fetch_assoc()): 
                                // Determine status badge class
                                $statusClass = 'status-info';
                                $status = strtolower($r['status']);
                                if ($status === 'confirmed') {
                                    $statusClass = 'status-confirmed';
                                } else if ($status === 'pending') {
                                    $statusClass = 'status-pending';
                                } else if ($status === 'cancelled') {
                                    $statusClass = 'status-cancelled';
                                } else if ($status === 'completed') {
                                    $statusClass = 'status-completed';
                                }
                                
                                // Get user initials for avatar
                                $userName = e($r['user_name']);
                                $initials = '';
                                $nameParts = explode(' ', $userName);
                                if (count($nameParts) > 0) {
                                    $initials = strtoupper(substr($nameParts[0], 0, 1));
                                    if (count($nameParts) > 1) {
                                        $initials .= strtoupper(substr($nameParts[1], 0, 1));
                                    }
                                }
                            ?>
                            <tr>
                                <td><strong>#<?= $r['id'] ?></strong></td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar">
                                            <?= $initials ?>
                                        </div>
                                        <div>
                                            <div class="fw-medium"><?= $userName ?></div>
                                            <small class="text-muted">ID: <?= $r['user_id'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="destination-cell"><?= e($r['destination']) ?></td>
                                <td class="total-amount">$<?= number_format($r['total'], 2) ?></td>
                                <td>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <i class="bi bi-circle-fill me-1" style="font-size: 0.6rem;"></i>
                                        <?= e($r['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a class="btn btn-view" href="view_booking.php?id=<?= $r['id'] ?>">
                                        <i class="bi bi-eye me-1"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <div class="empty-state-icon">
                                            <i class="bi bi-journal-x"></i>
                                        </div>
                                        <h4>No bookings found</h4>
                                        <p>There are no travel bookings in the system yet.</p>
                                        <a href="dashboard.php" class="btn btn-primary">
                                            <i class="bi bi-plus-circle me-1"></i> Create Booking
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="mt-4 text-center text-muted">
            <small>TravelEase Staff Dashboard • © <?php echo date('Y'); ?> All rights reserved</small>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('.bookings-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Add hover effects to table rows
        document.addEventListener('DOMContentLoaded', function() {
            const tableRows = document.querySelectorAll('.bookings-table tbody tr');
            
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    </script>
</body>
</html>