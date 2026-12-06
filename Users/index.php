<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

/* Only Admin can manage users */

if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../dashboard/index.php");
    exit();
}

$sql = "
    SELECT
        user_id,
        full_name,
        email,
        role,
        status,
        created_at
    FROM users
    ORDER BY user_id DESC
";

$users = $conn->query($sql);
?>

<!DOCTYPE html>
<html>

<head>

    <title>Users Management</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            margin: 40px;
        }

        .container {
            width: 95%;
            margin: auto;
        }

        h2 {
            text-align: center;
        }

        .add,
        .back {
            display: inline-block;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            margin-bottom: 20px;
        }

        .add {
            background-color: #007bff;
        }

        .back {
            background-color: #6c757d;
            margin-left: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background-color: #007bff;
            color: white;
        }

        .active {
            color: #198754;
            font-weight: bold;
        }

        .inactive {
            color: #dc3545;
            font-weight: bold;
        }

        .edit {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Users Management</h2>

    <a class="add" href="add.php">
        + Add User
    </a>

    <a class="back" href="../dashboard/index.php">
        ← Dashboard
    </a>

    <table>

        <tr>
            <th>User ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Created At</th>
            <th>Action</th>
        </tr>

        <?php if ($users->num_rows > 0) { ?>

            <?php while ($user = $users->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $user['user_id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user['full_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user['email']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user['role']); ?>
                    </td>

                    <td>

                        <?php if ($user['status'] === 'Active') { ?>

                            <span class="active">
                                Active
                            </span>

                        <?php } else { ?>

                            <span class="inactive">
                                Inactive
                            </span>

                        <?php } ?>

                    </td>

                    <td>
                        <?php echo $user['created_at']; ?>
                    </td>

                    <td>

                       <td>
    <a class="edit" href="edit.php?id=<?php echo $user['user_id']; ?>">
        Edit
    </a>

    |

    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>

        <a
            class="delete"
            href="delete.php?id=<?php echo $user['user_id']; ?>"
            onclick="return confirm('Are you sure you want to delete this user?');"
        >
            Delete
        </a>

    <?php endif; ?>
</td>

                    </td>

                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>

                <td colspan="7" style="text-align:center;">
                    No users found.
                </td>

            </tr>

        <?php } ?>

    </table>

</div>

</body>

</html>