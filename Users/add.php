<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

/* Only Admin can add users */

if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../dashboard/index.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $status = $_POST['status'];

    /* Basic validation */

    if (empty($full_name) || empty($email) || empty($password)) {

        $error = "Please fill in all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 6) {

        $error = "Password must contain at least 6 characters.";

    } else {

        /* Check if email already exists */

        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "A user with this email already exists.";

        } else {

            /* Secure password hashing */

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare("
                INSERT INTO users
                (full_name, email, password, role, status)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "sssss",
                $full_name,
                $email,
                $hashed_password,
                $role,
                $status
            );

            if ($stmt->execute()) {

                header("Location: index.php");
                exit();

            } else {

                $error = "Failed to create user.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Add User</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            margin: 40px;
        }

        .container {
            width: 500px;
            margin: auto;
            background-color: white;
            padding: 25px;
        }

        h2 {
            text-align: center;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
        }

        button {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            cursor: pointer;
        }

        .back {
            display: inline-block;
            margin-top: 15px;
            color: #6c757d;
            text-decoration: none;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            margin-bottom: 15px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Add User</h2>

    <?php if (!empty($error)) { ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php } ?>

    <form method="POST">

        <label>Full Name</label>

        <input
            type="text"
            name="full_name"
            required
        >


        <label>Email</label>

        <input
            type="email"
            name="email"
            required
        >


        <label>Password</label>

        <input
            type="password"
            name="password"
            minlength="6"
            required
        >


        <label>Role</label>

        <select name="role" required>

            <option value="Staff">
                Staff
            </option>

            <option value="Admin">
                Admin
            </option>

        </select>


        <label>Status</label>

        <select name="status" required>

            <option value="Active">
                Active
            </option>

            <option value="Inactive">
                Inactive
            </option>

        </select>


        <button type="submit">
            Create User
        </button>

    </form>

    <a class="back" href="index.php">
        ← Back to Users
    </a>

</div>

</body>

</html>