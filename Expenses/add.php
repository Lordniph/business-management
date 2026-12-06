<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Get expense categories
$categories = $conn->query("
    SELECT *
    FROM expense_categories
    ORDER BY category_name ASC
");

// Record expense
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $expense_category_id = $_POST['expense_category_id'];
    $description = $_POST['description'];
    $amount = $_POST['amount'];
    $expense_date = $_POST['expense_date'];
    $user_id = $_SESSION['user_id'];

    if ($amount <= 0) {

        $error = "Amount must be greater than zero.";

    } else {

        $sql = "
            INSERT INTO expenses
            (
                expense_category_id,
                user_id,
                description,
                amount,
                expense_date
            )
            VALUES (?, ?, ?, ?, ?)
        ";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "iisss",
            $expense_category_id,
            $user_id,
            $description,
            $amount,
            $expense_date
        );

        if ($stmt->execute()) {

            header("Location: index.php");
            exit();

        } else {

            $error = "Unable to record expense: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html>

<head>

    <title>Record Expense</title>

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

        input,
        select,
        textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
        }

        textarea {
            height: 80px;
            resize: vertical;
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

    <h2>Record New Expense</h2>

    <?php if (isset($error)) { ?>

        <div class="error">
            <?php echo $error; ?>
        </div>

    <?php } ?>

    <form method="POST">

        <label>Expense Category</label>

        <select name="expense_category_id" required>

            <option value="">
                -- Select Expense Category --
            </option>

            <?php while ($category = $categories->fetch_assoc()) { ?>

                <option value="<?php echo $category['expense_category_id']; ?>">

                    <?php
                    echo htmlspecialchars($category['category_name']);
                    ?>

                </option>

            <?php } ?>

        </select>


        <label>Description</label>

        <textarea
            name="description"
            placeholder="Enter expense description"
            required
        ></textarea>


        <label>Amount (KSh)</label>

        <input
            type="number"
            name="amount"
            step="0.01"
            min="0.01"
            placeholder="Enter amount"
            required
        >


        <label>Expense Date</label>

        <input
            type="date"
            name="expense_date"
            value="<?php echo date('Y-m-d'); ?>"
            required
        >


        <button type="submit">
            Record Expense
        </button>

    </form>

    <a class="back" href="index.php">
        ← Back to Expenses
    </a>

</div>

</body>

</html>