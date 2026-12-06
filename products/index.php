<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$sql = "
    SELECT
        products.product_id,
        products.product_name,
        products.buying_price,
        products.selling_price,
        products.quantity,
        products.status,
        categories.category_name
    FROM products
    INNER JOIN categories
        ON products.category_id = categories.category_id
    ORDER BY products.product_id DESC
";

$products = $conn->query($sql);
?>

<!DOCTYPE html>
<html>

<head>

    <title>Products Management</title>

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

        .add {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            margin-bottom: 20px;
        }

        .back {
            display: inline-block;
            background-color: #6c757d;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            margin-bottom: 20px;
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

        .low-stock {
            color: #dc3545;
            font-weight: bold;
        }

        .out-stock {
            color: #dc3545;
            font-weight: bold;
        }

        .available {
            color: #198754;
            font-weight: bold;
        }

        .edit {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }

        .delete {
            color: #dc3545;
            text-decoration: none;
            font-weight: bold;
        }

        .empty {
            text-align: center;
            padding: 20px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Products Management</h2>

    <a class="add" href="add.php">
        + Add Product
    </a>

    <a class="back" href="../dashboard/index.php">
        ← Dashboard
    </a>

    <table>

        <tr>
            <th>Product ID</th>
            <th>Product Name</th>
            <th>Category</th>
            <th>Buying Price</th>
            <th>Selling Price</th>
            <th>Quantity</th>
            <th>Stock Status</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php if ($products->num_rows > 0) { ?>

            <?php while ($product = $products->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $product['product_id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($product['product_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($product['category_name']); ?>
                    </td>

                    <td>
                        KSh <?php
                        echo number_format($product['buying_price'], 2);
                        ?>
                    </td>

                    <td>
                        KSh <?php
                        echo number_format($product['selling_price'], 2);
                        ?>
                    </td>

                    <td>
                        <?php echo $product['quantity']; ?>
                    </td>

                    <td>

                        <?php if ($product['quantity'] <= 0) { ?>

                            <span class="out-stock">
                                Out of Stock
                            </span>

                        <?php } elseif ($product['quantity'] <= 5) { ?>

                            <span class="low-stock">
                                Low Stock
                            </span>

                        <?php } else { ?>

                            <span class="available">
                                Available
                            </span>

                        <?php } ?>

                    </td>

                    <td>
                        <?php echo htmlspecialchars($product['status']); ?>
                    </td>

                    <td>

                        <a
                            class="edit"
                            href="edit.php?id=<?php echo $product['product_id']; ?>"
                        >
                            Edit
                        </a>
                        |

<a
    href="stock_in.php?id=<?php echo $product['product_id']; ?>"
    style="color: #198754; text-decoration: none; font-weight: bold;"
>
    Stock In
</a>

                        |

                        <a
                            class="delete"
                            href="delete.php?id=<?php echo $product['product_id']; ?>"
                            onclick="return confirm('Are you sure you want to delete this product?');"
                        >
                            Delete
                        </a>

                    </td>

                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>

                <td colspan="9" class="empty">
                    No products found.
                </td>

            </tr>

        <?php } ?>

    </table>

</div>

</body>

</html>