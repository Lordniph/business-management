<?php
session_start();

include "../config/database.php";

/* Check login */
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../dashboard/index.php");
    exit();
}

/* Check user ID */
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$user_id = intval($_GET['id']);

/* Prevent Admin from deleting their own account */
if ($user_id == $_SESSION['user_id']) {
    header("Location: index.php");
    exit();
}

/* Delete user */
$stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    header("Location: index.php");
    exit();
} else {
    echo "Error deleting user.";
}
?>