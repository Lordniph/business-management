<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

/* Check expense ID */

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$expense_id = intval($_GET['id']);

/* Get expense */

$sql = "
    SELECT *
    FROM expenses
    WHERE expense_id = $expense_id
";

$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: index.php");
    exit();
}

$expense = $result->fetch_assoc();

/* Get expense categories */

$categories = $conn->query("
    SELECT *
    FROM expense_categories
    ORDER BY category_name ASC
");

/* Update expense */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $category_id = intval($_POST['expense_category_id']);
    $description = trim($_POST['description']);
    $amount = floatval($_POST['amount']);
    $expense_date = $_POST['expense_date'];

    if ($amount <= 0) {

        $error = "Amount must be greater than zero.";

    } else {

        $sql = "
            UPDATE expenses
            SET
                expense_category_id = $category_id,
                description = '$description',
                amount = $amount,
                expense_date = '$expense_date'
            WHERE expense_id = $expense_id
        ";

        if ($conn->query($sql)) {

            header("Location: index.php");
            exit();

        } else {

            $error = "Failed to update expense.";

        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Edit Expense</title>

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

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
        }

        button {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #007bff;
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

    <h2>Edit Expense</h2>

    <?php if (isset($error)) { ?>

        <div class="error">
            <?php echo $error; ?>
        </div>

    <?php } ?>

    <form method="POST">

        <label>Expense Category</label>

        <select name="expense_category_id" required>

            <?php while ($category = $categories->fetch_assoc()) { ?>

                <option
                    value="<?php echo $category['expense_category_id']; ?>"
                    <?php
                    if ($category['expense_category_id']
                        == $expense['expense_category_id']) {
                        echo "selected";
                    }
                    ?>
                >
                    <?php echo htmlspecialchars($category['category_name']); ?>
                </option>

            <?php } ?>

        </select>


        <label>Description</label>

        <textarea
            name="description"
            rows="4"
        ><?php echo htmlspecialchars($expense['description']); ?></textarea>


        <label>Amount</label>

        <input
            type="number"
            name="amount"
            step="0.01"
            min="0.01"
            value="<?php echo $expense['amount']; ?>"
            required
        >


        <label>Expense Date</label>

        <input
            type="date"
            name="expense_date"
            value="<?php echo $expense['expense_date']; ?>"
            required
        >


        <button type="submit">
            Update Expense
        </button>

    </form>

    <a class="back" href="index.php">
        ← Back to Expenses
    </a>

</div>

</body>

</html>