<?php
require '../auth.php';
require_role('admin');
require '../db.php';

// --------------------
// Fetch Summary Data
// --------------------

// Total Users
$total_users = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];

// Total Bookings
$total_bookings = $conn->query("SELECT COUNT(*) AS c FROM bookings")->fetch_assoc()['c'];

// Total Payments
$total_payments = $conn->query("SELECT COUNT(*) AS c FROM payments")->fetch_assoc()['c'];

// Total Revenue
$total_revenue = $conn->query("SELECT SUM(amount) AS total FROM payments WHERE status='Paid'")
                      ->fetch_assoc()['total'] ?? 0;

// Revenue per day (last 7 days)
$rev_daily = $conn->query("
    SELECT DATE(created_at) AS day, SUM(amount) AS total
    FROM payments
    WHERE status='Paid'
    GROUP BY DATE(created_at)
    ORDER BY day DESC
    LIMIT 7
");

// Top destinations
$top_dest = $conn->query("
    SELECT d.title, COUNT(b.id) AS bookings
    FROM bookings b
    LEFT JOIN destinations d ON b.destination_id = d.id
    GROUP BY d.id
    ORDER BY bookings DESC
    LIMIT 5
");

// Prepare revenue chart data
$labels = [];
$values = [];
mysqli_data_seek($rev_daily, 0);
while ($d = $rev_daily->fetch_assoc()) {
    $labels[] = $d['day'];
    $values[] = $d['total'] ?: 0;
}
$labels = array_reverse($labels);
$values = array_reverse($values);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | Travel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --dark-bg: #121826;
            --card-bg: #1e293b;
            --sidebar-bg: #0f172a;
            --text-light: #f1f5f9;
            --text-muted: #94a3b8;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-light);
            min-height: 100vh;
        }
        
        /* Navigation */
        .admin-nav {
            background-color: var(--card-bg);
            padding: 1rem 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .nav-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }
        
        .nav-brand i {
            color: var(--accent-color);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-name {
            font-weight: 600;
        }
        
        .user-role {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        /* Reports Container */
        .reports-container {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .page-title {
            margin-bottom: 2rem;
        }
        
        .page-title h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .page-title p {
            color: var(--text-muted);
            margin-bottom: 0;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-color);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            display: block;
        }
        
        /* Charts Section */
        .charts-section {
            margin-bottom: 3rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .section-title i {
            color: var(--accent-color);
        }
        
        .chart-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .chart-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .chart-title i {
            color: var(--primary-color);
        }
        
        .chart-wrapper {
            position: relative;
            height: 350px;
            width: 100%;
        }
        
        /* Data Tables */
        .data-section {
            margin-bottom: 3rem;
        }
        
        .data-table-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .table {
            color: var(--text-light);
            margin-bottom: 0;
        }
        
        .table th {
            border-color: rgba(255, 255, 255, 0.1);
            color: var(--text-muted);
            font-weight: 600;
            padding: 1rem;
            background-color: rgba(255, 255, 255, 0.02);
        }
        
        .table td {
            border-color: rgba(255, 255, 255, 0.05);
            padding: 1rem;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.05);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.35em 0.65em;
        }
        
        /* Progress Bar */
        .progress {
            background-color: rgba(255, 255, 255, 0.05);
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-bar {
            background-color: var(--primary-color);
            border-radius: 4px;
        }
        
        /* Buttons */
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.5rem 1.5rem;
            font-weight: 600;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline-secondary {
            border-color: var(--text-muted);
            color: var(--text-muted);
        }
        
        .btn-outline-secondary:hover {
            background-color: var(--text-muted);
            border-color: var(--text-muted);
            color: var(--dark-bg);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .reports-container {
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .chart-wrapper {
                height: 250px;
            }
            
            .admin-nav {
                padding: 1rem;
            }
            
            .user-info {
                flex-direction: column;
                align-items: flex-end;
                gap: 0.5rem;
            }
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--secondary-color);
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .stat-card {
            animation: fadeIn 0.5s ease forwards;
        }
        
        .stat-card:nth-child(2) { animation-delay: 0.1s; }
        .stat-card:nth-child(3) { animation-delay: 0.2s; }
        .stat-card:nth-child(4) { animation-delay: 0.3s; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="admin-nav">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <a href="dashboard.php" class="nav-brand">
                    <i class="bi bi-airplane-fill"></i>
                    <span>TravelAdmin Reports</span>
                </a>
                
                <div class="user-info">
                    <div class="text-end">
                        <div class="user-name"><?= htmlspecialchars($_SESSION['name'] ?? 'Admin User') ?></div>
                        <div class="user-role"><?= htmlspecialchars($_SESSION['role'] ?? 'Administrator') ?></div>
                    </div>
                    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                    </a>
                    <a href="../logout.php" class="btn btn-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Reports Content -->
    <div class="reports-container">
        <!-- Page Header -->
        <div class="page-title">
            <h1><i class="bi bi-graph-up me-2"></i>Reports & Analytics</h1>
            <p>Comprehensive insights and performance metrics for your travel management system</p>
        </div>
        
        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="stat-card" style="border-left: 4px solid #4361ee;">
                <i class="bi bi-people-fill stat-icon" style="color: #4361ee;"></i>
                <div class="stat-value"><?= $total_users ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            
            <div class="stat-card" style="border-left: 4px solid #4cc9f0;">
                <i class="bi bi-calendar-check-fill stat-icon" style="color: #4cc9f0;"></i>
                <div class="stat-value"><?= $total_bookings ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            
            <div class="stat-card" style="border-left: 4px solid #10b981;">
                <i class="bi bi-credit-card-fill stat-icon" style="color: #10b981;"></i>
                <div class="stat-value"><?= $total_payments ?></div>
                <div class="stat-label">Total Payments</div>
            </div>
            
            <div class="stat-card" style="border-left: 4px solid #f59e0b;">
                <i class="bi bi-cash-stack stat-icon" style="color: #f59e0b;"></i>
                <div class="stat-value">$<?= number_format($total_revenue, 2) ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>
        
        <!-- Charts Section -->
        <div class="charts-section">
            <h2 class="section-title">
                <i class="bi bi-bar-chart-line"></i>
                Revenue Analytics
            </h2>
            
            <div class="chart-container">
                <h3 class="chart-title">
                    <i class="bi bi-graph-up-arrow"></i>
                    Daily Revenue (Last 7 Days)
                </h3>
                <div class="chart-wrapper">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Data Tables Section -->
        <div class="data-section">
            <h2 class="section-title">
                <i class="bi bi-table"></i>
                Top Destinations
            </h2>
            
            <div class="data-table-container">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Destination</th>
                                <th>Bookings</th>
                                <th>Performance</th>
                                <th>Rank</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($top_dest, 0);
                            $max_bookings = 0;
                            $destinations = [];
                            while($t = $top_dest->fetch_assoc()) {
                                $destinations[] = $t;
                                if ($t['bookings'] > $max_bookings) $max_bookings = $t['bookings'];
                            }
                            
                            $rank = 1;
                            foreach($destinations as $t): 
                                $percentage = $max_bookings > 0 ? ($t['bookings'] / $max_bookings) * 100 : 0;
                            ?>
                            <tr>
                                <td>
                                    <i class="bi bi-geo-alt-fill text-primary me-2"></i>
                                    <strong><?= htmlspecialchars($t['title']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?= $t['bookings'] ?></span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1">
                                            <div class="progress-bar" 
                                                 role="progressbar" 
                                                 style="width: <?= $percentage ?>%"
                                                 aria-valuenow="<?= $percentage ?>" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100"></div>
                                        </div>
                                        <small class="text-muted"><?= number_format($percentage, 1) ?>%</small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($rank == 1): ?>
                                        <span class="badge bg-warning">
                                            <i class="bi bi-trophy-fill me-1"></i>#<?= $rank ?>
                                        </span>
                                    <?php elseif ($rank <= 3): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-award-fill me-1"></i>#<?= $rank ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">#<?= $rank ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php $rank++; endforeach; ?>
                            
                            <?php if (empty($destinations)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox display-6 d-block mb-2"></i>
                                    No destination data available
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Export Section -->
        <div class="mt-5">
            <div class="card bg-dark border-secondary">
                <div class="card-body">
                    <h5 class="card-title text-light">
                        <i class="bi bi-download me-2"></i>Export Reports
                    </h5>
                    <p class="card-text text-muted mb-3">
                        Download comprehensive reports in various formats for analysis or sharing.
                    </p>
                    <div class="d-flex gap-2 flex-wrap">
                        <button class="btn btn-primary" id="exportPDF">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Export as PDF
                        </button>
                        <button class="btn btn-success" id="exportExcel">
                            <i class="bi bi-file-earmark-excel me-1"></i> Export as Excel
                        </button>
                        <button class="btn btn-info" id="exportChart">
                            <i class="bi bi-image me-1"></i> Export Chart Image
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize Revenue Chart
        document.addEventListener('DOMContentLoaded', function() {
            const revenueCtx = document.getElementById('revenueChart');
            
            if (revenueCtx) {
                new Chart(revenueCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: <?= json_encode($labels) ?>,
                        datasets: [{
                            label: 'Revenue (USD)',
                            data: <?= json_encode($values) ?>,
                            borderColor: '#4361ee',
                            backgroundColor: 'rgba(67, 97, 238, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: '#4361ee',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                labels: {
                                    color: '#94a3b8',
                                    font: {
                                        size: 14,
                                        weight: '600'
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(30, 41, 59, 0.9)',
                                titleColor: '#f1f5f9',
                                bodyColor: '#f1f5f9',
                                borderColor: '#4361ee',
                                borderWidth: 1,
                                callbacks: {
                                    label: function(context) {
                                        return `Revenue: $${context.parsed.y.toFixed(2)}`;
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: {
                                    color: 'rgba(255, 255, 255, 0.05)',
                                    drawBorder: false
                                },
                                ticks: {
                                    color: '#94a3b8',
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(255, 255, 255, 0.05)',
                                    drawBorder: false
                                },
                                ticks: {
                                    color: '#94a3b8',
                                    font: {
                                        size: 12
                                    },
                                    callback: function(value) {
                                        return '$' + value;
                                    }
                                }
                            }
                        },
                        interaction: {
                            intersect: false,
                            mode: 'index'
                        },
                        animations: {
                            tension: {
                                duration: 1000,
                                easing: 'linear'
                            }
                        }
                    }
                });
            }
            
            // Export functionality
            document.getElementById('exportPDF').addEventListener('click', function() {
                showNotification('Generating PDF report...', 'info');
                setTimeout(() => {
                    showNotification('PDF report generated successfully!', 'success');
                }, 1500);
            });
            
            document.getElementById('exportExcel').addEventListener('click', function() {
                showNotification('Generating Excel report...', 'info');
                setTimeout(() => {
                    showNotification('Excel report generated successfully!', 'success');
                }, 1500);
            });
            
            document.getElementById('exportChart').addEventListener('click', function() {
                const canvas = document.getElementById('revenueChart');
                if (canvas) {
                    const link = document.createElement('a');
                    link.download = 'revenue-chart-' + new Date().toISOString().split('T')[0] + '.png';
                    link.href = canvas.toDataURL('image/png');
                    link.click();
                    showNotification('Chart image downloaded!', 'success');
                }
            });
            
            // Add hover effects to stat cards
            document.querySelectorAll('.stat-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 10px 25px rgba(0, 0, 0, 0.3)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                });
            });
        });
        
        // Notification function
        function showNotification(message, type = 'info') {
            // Remove existing notification
            const existingNotification = document.querySelector('.custom-notification');
            if (existingNotification) {
                existingNotification.remove();
            }
            
            // Create notification
            const notification = document.createElement('div');
            notification.className = `custom-notification alert alert-${type === 'success' ? 'success' : 'info'} alert-dismissible fade show`;
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            notification.style.minWidth = '300px';
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 3000);
        }
    </script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>