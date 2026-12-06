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

$product_id = intval($_GET['id']);

/* Get product */

$sql = "
    SELECT *
    FROM products
    WHERE product_id = $product_id
";

$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: index.php");
    exit();
}

$product = $result->fetch_assoc();

$error = "";

/* Add stock */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $quantity_added = intval($_POST['quantity_added']);

    if ($quantity_added <= 0) {

        $error = "Stock quantity must be greater than zero.";

    } else {

        $sql = "
            UPDATE products
            SET quantity = quantity + $quantity_added
            WHERE product_id = $product_id
        ";

        if ($conn->query($sql)) {

            header("Location: index.php");
            exit();

        } else {

            $error = "Failed to update stock.";

        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Stock In</title>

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

        .info {
            background-color: #f1f3f5;
            padding: 15px;
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
        }

        button {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #198754;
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

    <h2>Stock In / Restock</h2>

    <div class="info">

        <strong>Product:</strong>
        <?php echo htmlspecialchars($product['product_name']); ?>

        <br><br>

        <strong>Current Stock:</strong>
        <?php echo $product['quantity']; ?>

    </div>

    <?php if (!empty($error)) { ?>

        <div class="error">
            <?php echo $error; ?>
        </div>

    <?php } ?>

    <form method="POST">

        <label>Quantity Received</label>

        <input
            type="number"
            name="quantity_added"
            min="1"
            required
        >

        <button type="submit">
            Add Stock
        </button>

    </form>

    <a class="back" href="index.php">
        ← Back to Products
    </a>

</div>

</body>

</html>