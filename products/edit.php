<?php
include "../config/database.php";

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$product_id = $_GET['id'];

// Get product details
$sql = "SELECT * FROM products WHERE product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "Product not found.";
    exit();
}

$product = $result->fetch_assoc();

// Get categories
$categories = $conn->query("SELECT * FROM categories");

// Update product
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $category_id = $_POST['category_id'];
    $product_name = $_POST['product_name'];
    $buying_price = $_POST['buying_price'];
    $selling_price = $_POST['selling_price'];
    $quantity = $_POST['quantity'];

    $sql = "UPDATE products 
            SET category_id = ?, 
                product_name = ?, 
                buying_price = ?, 
                selling_price = ?, 
                quantity = ?
            WHERE product_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "isddii",
        $category_id,
        $product_name,
        $buying_price,
        $selling_price,
        $quantity,
        $product_id
    );

    if ($stmt->execute()) {
        header("Location: index.php");
        exit();
    } else {
        echo "Error updating product: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            background-color: #f4f6f8;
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

        input, select {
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

        .back {
            display: block;
            margin-top: 15px;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Edit Product</h2>

    <form method="POST">

        <label>Product Name</label>
        <input type="text"
               name="product_name"
               value="<?php echo htmlspecialchars($product['product_name']); ?>"
               required>

        <label>Category</label>

        <select name="category_id" required>

            <?php while ($category = $categories->fetch_assoc()) { ?>

                <option value="<?php echo $category['category_id']; ?>"
                    <?php
                    if ($category['category_id'] == $product['category_id']) {
                        echo "selected";
                    }
                    ?>>
                    <?php echo htmlspecialchars($category['category_name']); ?>
                </option>

            <?php } ?>

        </select>

        <label>Buying Price</label>
        <input type="number"
               step="0.01"
               name="buying_price"
               value="<?php echo $product['buying_price']; ?>"
               required>

        <label>Selling Price</label>
        <input type="number"
               step="0.01"
               name="selling_price"
               value="<?php echo $product['selling_price']; ?>"
               required>

        <label>Quantity</label>

<input
    type="number"
    name="quantity"
    min="0"
    value="<?php echo $product['quantity']; ?>"
    required
>

        <button type="submit">Update Product</button>

    </form>

    <a class="back" href="index.php">← Back to Products</a>

</div>

</body>
</html>