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

$sale_id = $_GET['id'];

// Get sale information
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
    WHERE sales.sale_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $sale_id);
$stmt->execute();

$sale_result = $stmt->get_result();

if ($sale_result->num_rows == 0) {
    echo "Sale not found.";
    exit();
}

$sale = $sale_result->fetch_assoc();

// Get products included in the sale
$sql = "
    SELECT
        products.product_name,
        sale_items.quantity,
        sale_items.unit_price,
        sale_items.subtotal
    FROM sale_items
    INNER JOIN products
        ON sale_items.product_id = products.product_id
    WHERE sale_items.sale_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $sale_id);
$stmt->execute();

$items = $stmt->get_result();
?>

<!DOCTYPE html>
<html>

<head>

    <title>Sale Details</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            margin: 40px;
        }

        .container {
            width: 90%;
            max-width: 900px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            text-align: center;
        }

        .sale-info {
            margin-bottom: 25px;
            line-height: 1.8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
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

        .total {
            text-align: right;
            font-size: 18px;
            font-weight: bold;
            margin-top: 20px;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Sale Details</h2>

    <div class="sale-info">

        <strong>Sale ID:</strong>
        <?php echo $sale['sale_id']; ?>
        <br>

        <strong>Date:</strong>
        <?php echo $sale['sale_date']; ?>
        <br>

        <strong>Recorded By:</strong>
        <?php echo htmlspecialchars($sale['full_name']); ?>
        <br>

        <strong>Payment Method:</strong>
        <?php echo htmlspecialchars($sale['payment_method']); ?>

    </div>

    <table>

        <tr>
            <th>Product</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th>Subtotal</th>
        </tr>

        <?php while ($item = $items->fetch_assoc()) { ?>

            <tr>

                <td>
                    <?php echo htmlspecialchars($item['product_name']); ?>
                </td>

                <td>
                    <?php echo $item['quantity']; ?>
                </td>

                <td>
                    KSh <?php
                    echo number_format($item['unit_price'], 2);
                    ?>
                </td>

                <td>
                    KSh <?php
                    echo number_format($item['subtotal'], 2);
                    ?>
                </td>

            </tr>

        <?php } ?>

    </table>

    <div class="total">

        Total:
        KSh <?php
        echo number_format($sale['total_amount'], 2);
        ?>

    </div>

    <a class="back" href="index.php">
        ← Back to Sales
    </a>

</div>

</body>

</html>