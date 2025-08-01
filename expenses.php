<?php
// expenses.php - List all expenses
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? $_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Filtering
$where_clause = "e.user_id = ?";
$params = array($user_id);
$param_types = "i";

// Date range filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

if (!empty($start_date)) {
    $where_clause .= " AND e.expense_date >= ?";
    $params[] = $start_date;
    $param_types .= "s";
}

if (!empty($end_date)) {
    $where_clause .= " AND e.expense_date <= ?";
    $params[] = $end_date;
    $param_types .= "s";
}

// Category filter
$category_id = isset($_GET['category_id']) ? $_GET['category_id'] : '';
if (!empty($category_id) && $category_id != 'all') {
    $where_clause .= " AND e.category_id = ?";
    $params[] = $category_id;
    $param_types .= "i";
}

// Get expenses with pagination
$query_expenses = "SELECT e.id, e.amount, e.description, e.expense_date, c.name as category 
                   FROM expenses e 
                   JOIN categories c ON e.category_id = c.id 
                   WHERE $where_clause 
                   ORDER BY e.expense_date DESC, e.id DESC 
                   LIMIT ?, ?";

$stmt = $conn->prepare($query_expenses);
$params[] = $offset;
$params[] = $records_per_page;
$param_types .= "ii";

// Bind parameters dynamically
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$expenses = $stmt->get_result();

// Count total records for pagination
$query_count = "SELECT COUNT(*) as total FROM expenses e WHERE $where_clause";
$stmt = $conn->prepare($query_count);
// Remove the last two parameters (offset and limit)
array_pop($params);
array_pop($params);
$stmt->bind_param(substr($param_types, 0, -2), ...$params);
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get all categories for filter dropdown
$query_categories = "SELECT id, name FROM categories WHERE user_id = ? ORDER BY name";
$stmt = $conn->prepare($query_categories);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$categories = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses - Expense Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Include navbar -->
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container py-4">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2>My Expenses</h2>
            </div>
            <div class="col-md-6 text-end">
                <a href="add_expense.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Expense
                </a>
            </div>
        </div>
        
        <!-- Filter form -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Filter Expenses</h5>
            </div>
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="get" class="row g-3">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="all">All Categories</option>
                            <?php 
                            $categories->data_seek(0); // Reset pointer
                            while ($category = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo ($category_id == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Apply Filter</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Expenses table -->
        <div class="card">
            <div class="card-body">
                <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                    <div class="alert alert-success">Expense deleted successfully!</div>
                <?php endif; ?>
                
                <?php if ($expenses->num_rows > 0): ?>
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
                                <?php while ($expense = $expenses->fetch_assoc()): ?>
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
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page-1; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&category_id=<?php echo $category_id; ?>">Previous</a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&category_id=<?php echo $category_id; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page+1; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&category_id=<?php echo $category_id; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        No expenses found for the selected criteria. <a href="add_expense.php" class="alert-link">Add an expense</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Include footer -->
    
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>