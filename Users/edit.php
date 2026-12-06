<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

/* Only Admin can edit users */
if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../dashboard/index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$user_id = intval($_GET['id']);

/* Get user details */
$stmt = $conn->prepare("
    SELECT user_id, full_name, email, role, status
    FROM users
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$user = $result->fetch_assoc();

$error = "";

/* Update user */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    $password = $_POST['password'];

    if (empty($full_name) || empty($email)) {

        $error = "Full name and email are required.";

    } else {

        /* Check whether another user already uses this email */
        $check = $conn->prepare("
            SELECT user_id
            FROM users
            WHERE email = ? AND user_id != ?
        ");

        $check->bind_param("si", $email, $user_id);
        $check->execute();

        $check_result = $check->get_result();

        if ($check_result->num_rows > 0) {

            $error = "Another user already uses this email.";

        } else {

            /* Update password only if a new password was entered */
            if (!empty($password)) {

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $update = $conn->prepare("
                    UPDATE users
                    SET full_name = ?,
                        email = ?,
                        password = ?,
                        role = ?,
                        status = ?
                    WHERE user_id = ?
                ");

                $update->bind_param(
                    "sssssi",
                    $full_name,
                    $email,
                    $hashed_password,
                    $role,
                    $status,
                    $user_id
                );

            } else {

                $update = $conn->prepare("
                    UPDATE users
                    SET full_name = ?,
                        email = ?,
                        role = ?,
                        status = ?
                    WHERE user_id = ?
                ");

                $update->bind_param(
                    "ssssi",
                    $full_name,
                    $email,
                    $role,
                    $status,
                    $user_id
                );
            }

            if ($update->execute()) {
                header("Location: index.php");
                exit();
            } else {
                $error = "Failed to update user.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit User</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 40px;
        }

        .container {
            width: 500px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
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
            margin-top: 6px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 25px;
            background: #007bff;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 4px;
        }

        button:hover {
            background: #0056b3;
        }

        .back {
            display: block;
            margin-top: 15px;
            text-align: center;
            text-decoration: none;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }

        .note {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Edit User</h2>

    <?php if (!empty($error)): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Full Name</label>
        <input
            type="text"
            name="full_name"
            value="<?php echo htmlspecialchars($user['full_name']); ?>"
            required
        >

        <label>Email</label>
        <input
            type="email"
            name="email"
            value="<?php echo htmlspecialchars($user['email']); ?>"
            required
        >

        <label>New Password</label>
        <input
            type="password"
            name="password"
            placeholder="Leave blank to keep current password"
        >

        <div class="note">
            Leave the password field blank if you do not want to change it.
        </div>

        <label>Role</label>
        <select name="role">

            <option value="Staff"
                <?php if ($user['role'] === 'Staff') echo 'selected'; ?>>
                Staff
            </option>

            <option value="Admin"
                <?php if ($user['role'] === 'Admin') echo 'selected'; ?>>
                Admin
            </option>

        </select>

        <label>Status</label>
        <select name="status">

            <option value="Active"
                <?php if ($user['status'] === 'Active') echo 'selected'; ?>>
                Active
            </option>

            <option value="Inactive"
                <?php if ($user['status'] === 'Inactive') echo 'selected'; ?>>
                Inactive
            </option>

        </select>

        <button type="submit">
            Update User
        </button>

    </form>

    <a class="back" href="index.php">
        ← Back to Users
    </a>

</div>

</body>
</html>