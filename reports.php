<?php
// reports.php - Generate expense reports
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Report type
$report_type = isset($_GET['type']) ? $_GET['type'] : 'category';

// Date range filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // First day of current month
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t'); // Last day of current month

// Get report data based on type
$data = array();
$chart_labels = array();
$chart_values = array();
$chart_colors = array();

if ($report_type == 'category') {
    // Category-wise report
    $query = "SELECT c.name, SUM(e.amount) as total 
              FROM expenses e 
              JOIN categories c ON e.category_id = c.id 
              WHERE e.user_id = ? AND e.expense_date BETWEEN ? AND ? 
              GROUP BY e.category_id 
              ORDER BY total DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
        $chart_labels[] = $row['name'];
        $chart_values[] = $row['total'];
        $chart_colors[] = sprintf('#%06X', mt_rand(0, 0xFFFFFF));
    }
} elseif ($report_type == 'monthly') {
    // Monthly report
    $query = "SELECT DATE_FORMAT(expense_date, '%Y-%m') as month, 
              DATE_FORMAT(expense_date, '%b %Y') as month_name, 
              SUM(amount) as total 
              FROM expenses 
              WHERE user_id = ? AND expense_date BETWEEN ? AND ? 
              GROUP BY month 
              ORDER BY month";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
        $chart_labels[] = $row['month_name'];
        $chart_values[] = $row['total'];
        $chart_colors[] = '#3498db';
    }
} else { // daily
    // Daily report
    $query = "SELECT expense_date, DATE_FORMAT(expense_date, '%d %b') as date_name, SUM(amount) as total 
              FROM expenses 
              WHERE user_id = ? AND expense_date BETWEEN ? AND ? 
              GROUP BY expense_date 
              ORDER BY expense_date";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
        $chart_labels[] = $row['date_name'];
        $chart_values[] = $row['total'];
        $chart_colors[] = '#2ecc71';
    }
}


$query_total = "SELECT SUM(amount) as grand_total FROM expenses WHERE user_id = ? AND expense_date BETWEEN ? AND ?";
 $stmt = $conn->prepare($query_total);
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$result_total = $stmt->get_result();
$grand_total = $result_total->fetch_assoc()['grand_total'] ?? 0;

// Close database connection
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .report-container {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .total-box {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Expense Tracker</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'expenses.php' ? 'active' : ''; ?>" href="expenses.php">Expenses</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>" href="categories.php">Categories</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" href="reports.php">Reports</a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                        <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul> 
               </li>
            </ul>
        </div>
    </div>
</nav>
    <div class="container mt-4">
        <div class="header-actions">
            <h2>Expense Reports</h2>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left"></i> Go to Dashboard
            </a>
        </div>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" action="reports.php">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="type" class="form-label">Report Type</label>
                            <select class="form-select" id="type" name="type">
                                <option value="category" <?= $report_type == 'category' ? 'selected' : '' ?>>By Category</option>
                                <option value="monthly" <?= $report_type == 'monthly' ? 'selected' : '' ?>>Monthly Summary</option>
                                <option value="daily" <?= $report_type == 'daily' ? 'selected' : '' ?>>Daily Summary</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?= $start_date ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="<?= $end_date ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary">Generate Report</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Total Summary -->
        <div class="total-box">
            <h4>Total Expenses: <?= number_format($grand_total, 2) ?></h4>
            <p class="mb-0">From <?= date('M d, Y', strtotime($start_date)) ?> to <?= date('M d, Y', strtotime($end_date)) ?></p>
        </div>
        
        <!-- Chart -->
        <div class="report-container">
            <canvas id="reportChart"></canvas>
        </div>
        
        <!-- Data Table -->
        <div class="report-container">
            <h4 class="mb-4">Detailed Data</h4>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <?php if ($report_type == 'category'): ?>
                                <th>Category</th>
                            <?php elseif ($report_type == 'monthly'): ?>
                                <th>Month</th>
                            <?php else: ?>
                                <th>Date</th>
                            <?php endif; ?>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['name'] ?? $item['month_name'] ?? $item['date_name']) ?></td>
                                <td class="text-end"><?= number_format($item['total'], 2) ?></td>
                                <td class="text-end"><?= $grand_total > 0 ? number_format(($item['total'] / $grand_total) * 100, 1) . '%' : '0%' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Chart.js implementation
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('reportChart').getContext('2d');
            const chart = new Chart(ctx, {
                type: '<?= $report_type == 'category' ? 'pie' : 'bar' ?>',
                data: {
                    labels: <?= json_encode($chart_labels) ?>,
                    datasets: [{
                        label: 'Expenses',
                        data: <?= json_encode($chart_values) ?>,
                        backgroundColor: <?= json_encode($chart_colors) ?>,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    
    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Expense Report - <?= 
                                $report_type == 'category' ? 'By Category' : 
                                ($report_type == 'monthly' ? 'Monthly Summary' : 'Daily Summary') 
                            ?>'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) label += ': ';
                                    label += '$' + context.raw.toFixed(2);
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value;
                                }
                            }
                        }
                    }
                }
            });
        });
        
    </script>
    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>