<?php
// delete_expense.php - Delete an expense
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: expenses.php");
    exit;
}

$expense_id = $_GET['id'];

// Delete expense if it belongs to the current user
$delete_query = "DELETE FROM expenses WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($delete_query);
$stmt->bind_param("ii", $expense_id, $user_id);
$stmt->execute();

// Redirect back to expenses page
header("Location: expenses.php?msg=deleted");
exit;
?>