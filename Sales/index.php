<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$sql = "
    SELECT
        sales.sale_id,
        sales.sale_date,
        sales.total_amount,
        sales.payment_method,
        users.full_name
    FROM sales
    INNER JOIN users
        ON sales.user_id = users.user_id
    ORDER BY sales.sale_id DESC
";

$sales = $conn->query($sql);
?>

<!DOCTYPE html>
<html>

<head>

    <title>Sales</title>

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
            background: white;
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
        .view {
    background-color: #28a745;
    color: white;
    padding: 6px 10px;
    text-decoration: none;
    border-radius: 4px;
}

        .empty {
            text-align: center;
            padding: 20px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Sales Management</h2>

    <a class="add" href="add.php">
        + Record New Sale
    </a>

    <table>

        <tr>
            <th>Sale ID</th>
            <th>Date</th>
            <th>Recorded By</th>
            <th>Total Amount</th>
            <th>Payment Method</th>
            <th>Action</th>
        </tr>

        <?php if ($sales->num_rows > 0) { ?>

            <?php while ($sale = $sales->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $sale['sale_id']; ?>
                    </td>

                    <td>
                        <?php echo $sale['sale_date']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($sale['full_name']); ?>
                    </td>

                    <td>
                        KSh <?php
                        echo number_format($sale['total_amount'], 2);
                        ?>
                    </td>

                   <td>
    <?php echo htmlspecialchars($sale['payment_method']); ?>
</td>

<td>
    <a class="view"
       href="view.php?id=<?php echo $sale['sale_id']; ?>">
        View
    </a>
</td>
                    
                    </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>
                <td colspan="6" class="empty">
                    No sales recorded yet.
                </td>
            </tr>

        <?php } ?>

    </table>

</div>

</body>

</html>