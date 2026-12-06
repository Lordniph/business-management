<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$expense_id = intval($_GET['id']);

$sql = "DELETE FROM expenses WHERE expense_id = $expense_id";

if ($conn->query($sql)) {
    header("Location: index.php");
    exit();
} else {
    echo "Failed to delete expense.";
}
?>