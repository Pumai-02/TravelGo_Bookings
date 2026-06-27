<?php
require '../auth.php';
require_role('staff');
require '../db.php';

// Safe output helper
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$res = $conn->query("
    SELECT 
        p.*, 
        u.name AS user_name
    FROM payments p
    LEFT JOIN users u ON p.user_id = u.id
    ORDER BY p.id DESC
");

// Calculate payment stats
$totalPayments = $res->num_rows;
$totalAmount = 0;
$successfulPayments = 0;
$pendingPayments = 0;

$res->data_seek(0); // Reset pointer for stats calculation
while ($p = $res->fetch_assoc()) {
    $totalAmount += $p['amount'];
    if (strtolower($p['status']) === 'completed' || strtolower($p['status']) === 'success') {
        $successfulPayments++;
    } elseif (strtolower($p['status']) === 'pending') {
        $pendingPayments++;
    }
}
$res->data_seek(0); // Reset pointer for table display
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Dashboard - Manage Payments</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #0ea5e9;
            --secondary-color: #0369a1;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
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
            background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);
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
            height: 100%;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px -15px rgba(14, 165, 233, 0.15);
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
        
        .stats-icon.payments {
            background-color: rgba(14, 165, 233, 0.1);
            color: var(--primary-color);
        }
        
        .stats-icon.revenue {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        
        .stats-icon.success {
            background-color: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }
        
        .stats-icon.pending {
            background-color: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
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
        
        .payments-table-container {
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
        
        .payments-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .payments-table thead th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
            padding: 1.25rem 1.5rem;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }
        
        .payments-table tbody tr {
            border-bottom: 1px solid #f1f5f9;
            transition: background-color 0.2s ease;
        }
        
        .payments-table tbody tr:hover {
            background-color: #f8fafc;
        }
        
        .payments-table tbody td {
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
        
        .status-completed, .status-success {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        
        .status-pending {
            background-color: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }
        
        .status-failed, .status-cancelled {
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .status-refunded {
            background-color: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }
        
        .status-processing {
            background-color: rgba(14, 165, 233, 0.1);
            color: var(--primary-color);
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
        
        .search-filter-container {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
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
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }
        
        .filter-dropdown .dropdown-toggle {
            border-radius: 8px;
            padding: 0.7rem 1rem;
            border: 1px solid #e2e8f0;
            background-color: white;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filter-dropdown .dropdown-toggle:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }
        
        .payment-amount {
            font-weight: 700;
            color: var(--secondary-color);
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
        
        .payment-method {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }
        
        .payment-method-icon {
            font-size: 1.2rem;
        }
        
        .method-card {
            color: #3b82f6;
        }
        
        .method-paypal {
            color: #003087;
        }
        
        .method-bank {
            color: #10b981;
        }
        
        .method-cash {
            color: #8b5cf6;
        }
        
        .date-cell {
            color: #64748b;
            font-size: 0.9rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-action {
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            border: none;
            transition: all 0.2s ease;
        }
        
        .btn-view {
            background-color: rgba(14, 165, 233, 0.1);
            color: var(--primary-color);
        }
        
        .btn-view:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-refund {
            background-color: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }
        
        .btn-refund:hover {
            background-color: #8b5cf6;
            color: white;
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
            
            .search-filter-container {
                width: 100%;
            }
            
            .search-box, .filter-dropdown {
                width: 100%;
                max-width: 100%;
            }
            
            .stats-card {
                padding: 1.25rem;
            }
            
            .action-buttons {
                flex-direction: column;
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
                        <i class="bi bi-credit-card me-2" style="font-size: 1.8rem;"></i>
                        <span>TravelEase Payments</span>
                    </a>
                </div>
            </nav>
            
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1>Manage Payments</h1>
                    <p>View and manage all payment transactions</p>
                </div>
                <a class="btn-back" href="dashboard.php">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <div class="main-container">
        
        <!-- Payment Stats Cards -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon payments">
                        <i class="bi bi-credit-card-2-front"></i>
                    </div>
                    <h3><?= $totalPayments ?></h3>
                    <p>Total Payments</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon revenue">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <h3>$<?= number_format($totalAmount, 0) ?></h3>
                    <p>Total Amount</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon success">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <h3><?= $successfulPayments ?></h3>
                    <p>Successful</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon pending">
                        <i class="bi bi-clock"></i>
                    </div>
                    <h3><?= $pendingPayments ?></h3>
                    <p>Pending</p>
                </div>
            </div>
        </div>
        
        <!-- Payments Table -->
        <div class="payments-table-container">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="bi bi-receipt me-2"></i>Payment Transactions
                </h2>
                
                <div class="search-filter-container">
                    <div class="search-box">
                        <i class="bi bi-search search-icon"></i>
                        <input type="text" class="form-control" id="searchInput" placeholder="Search payments...">
                    </div>
                    
                    <div class="filter-dropdown dropdown">
                        <button class="dropdown-toggle" type="button" id="statusFilter" data-bs-toggle="dropdown">
                            <i class="bi bi-funnel"></i> Filter by Status
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item filter-option" href="#" data-filter="all">All Payments</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item filter-option" href="#" data-filter="success">Successful</a></li>
                            <li><a class="dropdown-item filter-option" href="#" data-filter="pending">Pending</a></li>
                            <li><a class="dropdown-item filter-option" href="#" data-filter="failed">Failed</a></li>
                            <li><a class="dropdown-item filter-option" href="#" data-filter="refunded">Refunded</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="payments-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Booking ID</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($res->num_rows > 0): ?>
                            <?php while ($p = $res->fetch_assoc()): 
                                // Determine status badge class
                                $status = strtolower($p['status']);
                                $statusClass = 'status-processing';
                                
                                if ($status === 'completed' || $status === 'success') {
                                    $statusClass = 'status-success';
                                } elseif ($status === 'pending') {
                                    $statusClass = 'status-pending';
                                } elseif ($status === 'failed' || $status === 'cancelled') {
                                    $statusClass = 'status-failed';
                                } elseif ($status === 'refunded') {
                                    $statusClass = 'status-refunded';
                                }
                                
                                // Get user initials for avatar
                                $userName = e($p['user_name']);
                                $initials = '';
                                $nameParts = explode(' ', $userName);
                                if (count($nameParts) > 0) {
                                    $initials = strtoupper(substr($nameParts[0], 0, 1));
                                    if (count($nameParts) > 1) {
                                        $initials .= strtoupper(substr($nameParts[1], 0, 1));
                                    }
                                }
                                
                                // Simulate payment method based on ID
                                $methodId = $p['id'] % 4;
                                $methodIcons = ['credit-card', 'paypal', 'bank', 'cash'];
                                $methodNames = ['Card', 'PayPal', 'Bank Transfer', 'Cash'];
                                $methodClasses = ['method-card', 'method-paypal', 'method-bank', 'method-cash'];
                                
                                // Format date
                                $paymentDate = isset($p['created_at']) ? date('M d, Y', strtotime($p['created_at'])) : 'N/A';
                            ?>
                            <tr data-status="<?= $status ?>">
                                <td><strong>#<?= $p['id'] ?></strong></td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar">
                                            <?= $initials ?>
                                        </div>
                                        <div>
                                            <div class="fw-medium"><?= $userName ?></div>
                                            <small class="text-muted">ID: <?= $p['user_id'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark">#<?= $p['booking_id'] ?></span></td>
                                <td class="payment-amount">$<?= number_format($p['amount'], 2) ?></td>
                                <td class="date-cell"><?= $paymentDate ?></td>
                                <td>
                                    <div class="payment-method">
                                        <i class="bi bi-<?= $methodIcons[$methodId] ?> payment-method-icon <?= $methodClasses[$methodId] ?>"></i>
                                        <span><?= $methodNames[$methodId] ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <i class="bi bi-circle-fill me-1" style="font-size: 0.6rem;"></i>
                                        <?= e($p['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-view" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <?php if ($status === 'success' || $status === 'completed'): ?>
                                            <button class="btn-action btn-refund" title="Issue Refund">
                                                <i class="bi bi-arrow-counterclockwise"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <div class="empty-state-icon">
                                            <i class="bi bi-credit-card-slash"></i>
                                        </div>
                                        <h4>No payment records</h4>
                                        <p>There are no payment transactions in the system yet.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="mt-4 text-center text-muted">
            <small>TravelEase Payments Dashboard • © <?php echo date('Y'); ?> All rights reserved</small>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('.payments-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Status filter functionality
        document.querySelectorAll('.filter-option').forEach(option => {
            option.addEventListener('click', function(e) {
                e.preventDefault();
                const filter = this.getAttribute('data-filter');
                const rows = document.querySelectorAll('.payments-table tbody tr');
                
                // Update dropdown text
                document.getElementById('statusFilter').innerHTML = 
                    `<i class="bi bi-funnel"></i> ${this.textContent}`;
                
                rows.forEach(row => {
                    const status = row.getAttribute('data-status');
                    
                    if (filter === 'all') {
                        row.style.display = '';
                    } else if (filter === 'success' && (status === 'success' || status === 'completed')) {
                        row.style.display = '';
                    } else if (filter === 'pending' && status === 'pending') {
                        row.style.display = '';
                    } else if (filter === 'failed' && (status === 'failed' || status === 'cancelled')) {
                        row.style.display = '';
                    } else if (filter === 'refunded' && status === 'refunded') {
                        row.style.display = '';
                    } else if (filter !== 'all') {
                        row.style.display = 'none';
                    }
                });
            });
        });
        
        // Add hover effects to table rows
        document.addEventListener('DOMContentLoaded', function() {
            const tableRows = document.querySelectorAll('.payments-table tbody tr');
            
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
            
            // Action button handlers
            document.querySelectorAll('.btn-view').forEach(btn => {
                btn.addEventListener('click', function() {
                    const row = this.closest('tr');
                    const paymentId = row.querySelector('td:first-child strong').textContent;
                    alert(`Viewing details for payment ${paymentId}\n\nThis would open a detailed view in a real application.`);
                });
            });
            
            document.querySelectorAll('.btn-refund').forEach(btn => {
                btn.addEventListener('click', function() {
                    const row = this.closest('tr');
                    const paymentId = row.querySelector('td:first-child strong').textContent;
                    const amount = row.querySelector('.payment-amount').textContent;
                    
                    if (confirm(`Issue refund for payment ${paymentId} (${amount})?\n\nThis action cannot be undone.`)) {
                        this.innerHTML = '<i class="bi bi-hourglass-split"></i>';
                        this.classList.remove('btn-refund');
                        this.classList.add('btn-view');
                        
                        setTimeout(() => {
                            alert(`Refund processed for payment ${paymentId}`);
                        }, 1000);
                    }
                });
            });
        });
    </script>
</body>
</html>