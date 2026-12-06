<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$sql = "
    SELECT
        expenses.expense_id,
        expenses.description,
        expenses.amount,
        expenses.expense_date,
        expense_categories.category_name,
        users.full_name
    FROM expenses
    INNER JOIN expense_categories
        ON expenses.expense_category_id = expense_categories.expense_category_id
    INNER JOIN users
        ON expenses.user_id = users.user_id
    ORDER BY expenses.expense_id DESC
";

$expenses = $conn->query($sql);
?>

<!DOCTYPE html>
<html>

<head>

    <title>Expenses</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            margin: 40px;
        }

        .container {
            width: 90%;
            margin: auto;
        }

        h2 {
            text-align: center;
        }

        .add {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            margin-bottom: 20px;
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

        .empty {
            text-align: center;
            padding: 20px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Expense Management</h2>

    <a class="add" href="add.php">
        + Record New Expense
    </a>

    <table>

        <tr>
            <th>Expense ID</th>
            <th>Date</th>
            <th>Category</th>
            <th>Description</th>
            <th>Amount</th>
           <th>Recorded By</th>
<th>Action</th>
        </tr>

        <?php if ($expenses->num_rows > 0) { ?>

            <?php while ($expense = $expenses->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $expense['expense_id']; ?>
                    </td>

                    <td>
                        <?php echo $expense['expense_date']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($expense['category_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($expense['description']); ?>
                    </td>

                    <td>
                        KSh <?php
                        echo number_format($expense['amount'], 2);
                        ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($expense['full_name']); ?>
                    </td>
                    <td>

    <a href="edit.php?id=<?php echo $expense['expense_id']; ?>">
        Edit
    </a>

    |

    <a
        href="delete.php?id=<?php echo $expense['expense_id']; ?>"
        onclick="return confirm('Are you sure you want to delete this expense?');"
    >
        Delete
    </a>

</td>

                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>
                <td colspan="7" class="empty">
                    No expenses recorded yet.
                </td>
            </tr>

        <?php } ?>

    </table>

</div>

</body>

</html>