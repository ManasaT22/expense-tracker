<?php
// dashboard.php - Main dashboard page
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week'));
$month_start = date('Y-m-01');
$year_start = date('Y-01-01');

// Get today's expenses
$query_today = "SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date = ?";
$stmt = $conn->prepare($query_today);
$stmt->bind_param("is", $user_id, $today);
$stmt->execute();
$result = $stmt->get_result();
$today_expenses = $result->fetch_assoc()['total'] ?? 0;

// Get weekly expenses
$query_weekly = "SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date >= ?";
$stmt = $conn->prepare($query_weekly);
$stmt->bind_param("is", $user_id, $week_start);
$stmt->execute();
$result = $stmt->get_result();
$weekly_expenses = $result->fetch_assoc()['total'] ?? 0;

// Get monthly expenses
$query_monthly = "SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date >= ?";
$stmt = $conn->prepare($query_monthly);
$stmt->bind_param("is", $user_id, $month_start);
$stmt->execute();
$result = $stmt->get_result();
$monthly_expenses = $result->fetch_assoc()['total'] ?? 0;

// Get yearly expenses
$query_yearly = "SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date >= ?";
$stmt = $conn->prepare($query_yearly);
$stmt->bind_param("is", $user_id, $year_start);
$stmt->execute();
$result = $stmt->get_result();
$yearly_expenses = $result->fetch_assoc()['total'] ?? 0;

// Get recent expenses (last 5)
$query_recent = "SELECT e.id, e.amount, e.description, e.expense_date, c.name as category 
                FROM expenses e 
                JOIN categories c ON e.category_id = c.id 
                WHERE e.user_id = ? 
                ORDER BY e.expense_date DESC, e.id DESC 
                LIMIT 5";
$stmt = $conn->prepare($query_recent);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_expenses = $stmt->get_result();

// Get category-wise total expenses
$query_categories = "SELECT c.name, SUM(e.amount) as total 
                    FROM expenses e 
                    JOIN categories c ON e.category_id = c.id 
                    WHERE e.user_id = ? 
                    GROUP BY e.category_id 
                    ORDER BY total DESC";
$stmt = $conn->prepare($query_categories);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$category_expenses = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Expense Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Include navbar -->
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container py-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                <p class="text-muted">Track and manage your expenses efficiently</p>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Today's Expenses</h5>
                        <h3 class="card-text">$<?php echo number_format($today_expenses, 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Weekly Expenses</h5>
                        <h3 class="card-text">$<?php echo number_format($weekly_expenses, 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Monthly Expenses</h5>
                        <h3 class="card-text">$<?php echo number_format($monthly_expenses, 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-dark text-white">
                    <div class="card-body">
                        <h5 class="card-title">Yearly Expenses</h5>
                        <h3 class="card-text">$<?php echo number_format($yearly_expenses, 2); ?></h3>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-7">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Expenses</h5>
                        <a href="add_expense.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Add Expense
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_expenses->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Category</th>
                                            <th>Description</th>
                                            <th>Amount</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($expense = $recent_expenses->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($expense['category']); ?></td>
                                                <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                                <td>$<?php echo number_format($expense['amount'], 2); ?></td>
                                                <td>
                                                    <a href="edit_expense.php?id=<?php echo $expense['id']; ?>" class="btn btn-sm btn-warning">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="delete_expense.php?id=<?php echo $expense['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this expense?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-end mt-3">
                                <a href="expenses.php" class="btn btn-outline-primary">View All Expenses</a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                No recent expenses found. <a href="add_expense.php">Add your first expense!</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Expenses by Category</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($category_expenses->num_rows > 0): ?>
                            <ul class="list-group">
                                <?php while ($category = $category_expenses->fetch_assoc()): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                        <span class="badge bg-primary rounded-pill">$<?php echo number_format($category['total'], 2); ?></span>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                            <div class="text-end mt-3">
                                <a href="reports.php" class="btn btn-outline-primary">View Full Reports</a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                No category expenses found yet.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Include footer -->
    
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>