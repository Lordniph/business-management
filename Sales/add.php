<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Get available products
$products = $conn->query("
    SELECT product_id, product_name, selling_price, quantity
    FROM products
    WHERE status = 'Active' AND quantity > 0
    ORDER BY product_name ASC
");

// Record sale
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $payment_method = $_POST['payment_method'];
    $user_id = $_SESSION['user_id'];

    // Get product information
    $stmt = $conn->prepare("
        SELECT selling_price, quantity
        FROM products
        WHERE product_id = ?
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $product = $result->fetch_assoc();

    if (!$product) {
        $error = "Product not found.";
    } elseif ($quantity <= 0) {
        $error = "Quantity must be greater than zero.";
    } elseif ($quantity > $product['quantity']) {
        $error = "Not enough stock available.";
    } else {

        $unit_price = $product['selling_price'];
        $subtotal = $unit_price * $quantity;

        // Start transaction
        $conn->begin_transaction();

        try {

            // Insert sale
            $stmt = $conn->prepare("
                INSERT INTO sales
                (user_id, total_amount, payment_method)
                VALUES (?, ?, ?)
            ");

            $stmt->bind_param(
                "ids",
                $user_id,
                $subtotal,
                $payment_method
            );

            $stmt->execute();

            $sale_id = $conn->insert_id;

            // Insert sale item
            $stmt = $conn->prepare("
                INSERT INTO sale_items
                (sale_id, product_id, quantity, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iiidd",
                $sale_id,
                $product_id,
                $quantity,
                $unit_price,
                $subtotal
            );

            $stmt->execute();

            // Reduce product stock
            $stmt = $conn->prepare("
                UPDATE products
                SET quantity = quantity - ?
                WHERE product_id = ?
            ");

            $stmt->bind_param(
                "ii",
                $quantity,
                $product_id
            );

            $stmt->execute();

            // Complete transaction
            $conn->commit();

            header("Location: index.php");
            exit();

        } catch (Exception $e) {

            $conn->rollback();

            $error = "Unable to record sale.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Record Sale</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            margin: 40px;
        }

        .container {
            width: 500px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            text-align: center;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        select,
        input {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            background-color: #007bff;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background-color: #0056b3;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            margin-bottom: 15px;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 15px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Record Sale</h2>

    <?php if (isset($error)) { ?>

        <div class="error">
            <?php echo $error; ?>
        </div>

    <?php } ?>

    <form method="POST">

        <label>Product</label>

        <select name="product_id" required>

            <option value="">-- Select Product --</option>

            <?php while ($product = $products->fetch_assoc()) { ?>

                <option value="<?php echo $product['product_id']; ?>">

                    <?php
                    echo htmlspecialchars($product['product_name']);
                    ?>

                    - KSh <?php
                    echo number_format($product['selling_price'], 2);
                    ?>

                    (Stock: <?php
                    echo $product['quantity'];
                    ?>)

                </option>

            <?php } ?>

        </select>

        <label>Quantity</label>

        <input
            type="number"
            name="quantity"
            min="1"
            required
        >

        <label>Payment Method</label>

        <select name="payment_method" required>

            <option value="">-- Select Payment Method --</option>
            <option value="Cash">Cash</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Bank">Bank</option>
            <option value="Other">Other</option>

        </select>

        <button type="submit">
            Record Sale
        </button>

    </form>

    <a class="back" href="index.php">
        ← Back to Sales
    </a>

</div>

</body>
</html>