<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $product_name = trim($_POST["product_name"]);
    $category_id = $_POST["category_id"];
    $buying_price = $_POST["buying_price"];
    $selling_price = $_POST["selling_price"];
    $quantity = $_POST["quantity"];

    if (
        empty($product_name) ||
        empty($category_id) ||
        $buying_price === "" ||
        $selling_price === "" ||
        $quantity === ""
    ) {

        $message = "Please fill in all fields.";

    } elseif ($buying_price < 0 || $selling_price < 0 || $quantity < 0) {

        $message = "Prices and quantity cannot be negative.";

    } else {

        $sql = "INSERT INTO products
                (category_id, product_name, buying_price, selling_price, quantity)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "isddi",
            $category_id,
            $product_name,
            $buying_price,
            $selling_price,
            $quantity
        );

        if ($stmt->execute()) {

            header("Location: index.php");
            exit();

        } else {

            $message = "Error adding product: " . $stmt->error;

        }

        $stmt->close();
    }
}

$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Product - Business Management System</title>

    <style>

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 20px;
        }

        .header h2 {
            margin: 0;
        }

        .container {
            width: 600px;
            max-width: 90%;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h2 {
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input,
        select {
            width: 100%;
            padding: 11px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            background: #16a34a;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
        }

        .back {
            display: inline-block;
            margin-left: 10px;
            text-decoration: none;
        }

        .message {
            background: #fee2e2;
            color: #b91c1c;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

    </style>

</head>

<body>

    <div class="header">

        <h2>Business Management System</h2>

    </div>

    <div class="container">

        <h2>Add Product</h2>

        <?php if (!empty($message)): ?>

            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="form-group">

                <label for="product_name">
                    Product Name
                </label>

                <input
                    type="text"
                    id="product_name"
                    name="product_name"
                    placeholder="Enter product name"
                    required
                >

            </div>

            <div class="form-group">

                <label for="category_id">
                    Category
                </label>

                <select
                    id="category_id"
                    name="category_id"
                    required
                >

                    <option value="">
                        Select Category
                    </option>

                    <?php while ($category = $categories->fetch_assoc()): ?>

                        <option value="<?php echo $category['category_id']; ?>">

                            <?php echo htmlspecialchars($category['category_name']); ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="buying_price">
                    Buying Price (KSh)
                </label>

                <input
                    type="number"
                    id="buying_price"
                    name="buying_price"
                    step="0.01"
                    min="0"
                    placeholder="Enter buying price"
                    required
                >

            </div>

            <div class="form-group">

                <label for="selling_price">
                    Selling Price (KSh)
                </label>

                <input
                    type="number"
                    id="selling_price"
                    name="selling_price"
                    step="0.01"
                    min="0"
                    placeholder="Enter selling price"
                    required
                >

            </div>

            <div class="form-group">

                <label for="quantity">
                    Quantity
                </label>

                <input
                    type="number"
                    id="quantity"
                    name="quantity"
                    min="0"
                    placeholder="Enter quantity"
                    required
                >

            </div>

            <button type="submit">
                Save Product
            </button>

            <a href="index.php" class="back">
                Cancel
            </a>

        </form>

    </div>

</body>

</html>