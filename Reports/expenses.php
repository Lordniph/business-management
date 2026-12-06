<?php
session_start();

include "../config/database.php";

/* ==============================
   CHECK LOGIN
   ============================== */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}


/* ==============================
   DATE FILTERS
   ============================== */

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';

$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';


/* ==============================
   BUILD EXPENSE QUERY
   ============================== */

$sql = "SELECT
            expenses.expense_id,
            expenses.description,
            expenses.amount,
            expenses.expense_date,
            expense_categories.category_name,
            users.full_name
        FROM expenses
        INNER JOIN expense_categories
        ON expenses.expense_category_id =
           expense_categories.expense_category_id
        INNER JOIN users
        ON expenses.user_id = users.user_id";


$params = [];

$types = "";


/* ==============================
   APPLY DATE FILTER
   ============================== */

if (!empty($start_date) && !empty($end_date)) {

    $sql .= " WHERE expenses.expense_date
              BETWEEN ? AND ?";

    $params[] = $start_date;

    $params[] = $end_date;

    $types = "ss";

}

elseif (!empty($start_date)) {

    $sql .= " WHERE expenses.expense_date >= ?";

    $params[] = $start_date;

    $types = "s";

}

elseif (!empty($end_date)) {

    $sql .= " WHERE expenses.expense_date <= ?";

    $params[] = $end_date;

    $types = "s";

}


$sql .= " ORDER BY expenses.expense_date DESC";


/* ==============================
   EXECUTE QUERY
   ============================== */

$stmt = $conn->prepare($sql);


if (!empty($params)) {

    $stmt->bind_param($types, ...$params);

}


$stmt->execute();

$result = $stmt->get_result();


/* ==============================
   CALCULATE TOTAL EXPENSES
   ============================== */

$total_expenses = 0;

$expense_count = 0;


while ($row = $result->fetch_assoc()) {

    $total_expenses += $row['amount'];

    $expense_count++;

}


/* ==============================
   RUN QUERY AGAIN FOR TABLE
   ============================== */

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Expense Report</title>


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            font-family: Arial, sans-serif;

            background-color: #f4f6f8;

            margin: 0;

            padding: 0;

        }


        /* ==============================
           HEADER
           ============================== */

        .header {

            background-color: #007bff;

            color: white;

            padding: 20px;

            text-align: center;

        }


        .header h1 {

            margin: 0;

        }


        /* ==============================
           CONTAINER
           ============================== */

        .container {

            width: 90%;

            max-width: 1100px;

            margin: 30px auto;

        }


        /* ==============================
           FILTER
           ============================== */

        .filter-box {

            background-color: white;

            padding: 20px;

            border-radius: 8px;

            margin-bottom: 20px;

            box-shadow:
                0 2px 5px rgba(0,0,0,0.1);

        }


        .filter-box h2 {

            margin-top: 0;

        }


        .filter-row {

            display: flex;

            gap: 15px;

            flex-wrap: wrap;

            align-items: end;

        }


        .form-group {

            display: flex;

            flex-direction: column;

        }


        .form-group label {

            margin-bottom: 5px;

            font-weight: bold;

        }


        .form-group input {

            padding: 10px;

            border: 1px solid #ccc;

            border-radius: 4px;

        }


        button {

            padding: 10px 18px;

            border: none;

            border-radius: 4px;

            background-color: #007bff;

            color: white;

            cursor: pointer;

            font-size: 14px;

        }


        button:hover {

            background-color: #0056b3;

        }


        .clear-btn {

            background-color: #6c757d;

            text-decoration: none;

            color: white;

            padding: 10px 18px;

            border-radius: 4px;

            display: inline-block;

        }


        .clear-btn:hover {

            background-color: #545b62;

        }


        .print-btn {

            background-color: #28a745;

            margin-bottom: 20px;

        }


        .print-btn:hover {

            background-color: #1e7e34;

        }


        /* ==============================
           SUMMARY
           ============================== */

        .summary {

            display: grid;

            grid-template-columns: repeat(2, 1fr);

            gap: 20px;

            margin-bottom: 20px;

        }


        .summary-card {

            background-color: white;

            padding: 25px;

            text-align: center;

            border-radius: 8px;

            box-shadow:
                0 2px 5px rgba(0,0,0,0.1);

        }


        .summary-card h3 {

            margin-top: 0;

        }


        .summary-card .value {

            font-size: 24px;

            font-weight: bold;

        }


        /* ==============================
           TABLE
           ============================== */

        .table-container {

            background-color: white;

            padding: 20px;

            border-radius: 8px;

            box-shadow:
                0 2px 5px rgba(0,0,0,0.1);

            overflow-x: auto;

        }


        table {

            width: 100%;

            border-collapse: collapse;

        }


        th {

            background-color: #007bff;

            color: white;

            padding: 12px;

            text-align: left;

        }


        td {

            padding: 12px;

            border-bottom: 1px solid #ddd;

        }


        tr:hover {

            background-color: #f5f5f5;

        }


        .no-data {

            text-align: center;

            padding: 30px;

            color: #666;

        }


        /* ==============================
           NAVIGATION
           ============================== */

        .navigation {

            margin-top: 20px;

            text-align: center;

            padding-bottom: 30px;

        }


        .navigation a {

            display: inline-block;

            margin: 5px;

            padding: 10px 15px;

            background-color: #007bff;

            color: white;

            text-decoration: none;

            border-radius: 4px;

        }


        .navigation a:hover {

            background-color: #0056b3;

        }


        /* ==============================
           PRINT
           ============================== */

        @media print {

            body {

                background-color: white;

            }


            .filter-box,
            .print-btn,
            .navigation {

                display: none;

            }


            .container {

                width: 100%;

                max-width: 100%;

                margin: 0;

            }


            .header {

                background-color: white;

                color: black;

                border-bottom: 2px solid black;

            }


            .summary-card,
            .table-container {

                box-shadow: none;

                border: 1px solid #ddd;

            }

        }


        /* ==============================
           MOBILE
           ============================== */

        @media (max-width: 700px) {

            .summary {

                grid-template-columns: 1fr;

            }


            .container {

                width: 95%;

            }

        }

    </style>

</head>


<body>


    <!-- ==============================
         HEADER
         ============================== -->

    <div class="header">

        <h1>
            Expense Report
        </h1>

    </div>


    <div class="container">


        <!-- ==============================
             FILTER
             ============================== -->

        <div class="filter-box">

            <h2>
                Filter Expenses
            </h2>


            <form method="GET" action="expenses.php">


                <div class="filter-row">


                    <div class="form-group">

                        <label for="start_date">
                            Start Date
                        </label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="<?php
                            echo htmlspecialchars($start_date);
                            ?>"
                        >

                    </div>


                    <div class="form-group">

                        <label for="end_date">
                            End Date
                        </label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="<?php
                            echo htmlspecialchars($end_date);
                            ?>"
                        >

                    </div>


                    <div class="form-group">

                        <button type="submit">
                            Filter
                        </button>

                    </div>


                    <div class="form-group">

                        <a
                            class="clear-btn"
                            href="expenses.php"
                        >
                            Clear
                        </a>

                    </div>


                </div>

            </form>

        </div>



        <!-- ==============================
             PRINT BUTTON
             ============================== -->

        <button
            class="print-btn"
            onclick="window.print()"
        >

            Print Expense Report

        </button>



        <!-- ==============================
             SUMMARY
             ============================== -->

        <div class="summary">


            <div class="summary-card">

                <h3>
                    Number of Expenses
                </h3>


                <div class="value">

                    <?php
                    echo $expense_count;
                    ?>

                </div>

            </div>



            <div class="summary-card">

                <h3>
                    Total Expenses
                </h3>


                <div class="value">

                    KSh
                    <?php
                    echo number_format(
                        $total_expenses,
                        2
                    );
                    ?>

                </div>

            </div>


        </div>



        <!-- ==============================
             EXPENSE TABLE
             ============================== -->

        <div class="table-container">

            <h2>
                Expense Transactions
            </h2>


            <table>

                <thead>

                    <tr>

                        <th>
                            Expense ID
                        </th>

                        <th>
                            Date
                        </th>

                        <th>
                            Category
                        </th>

                        <th>
                            Description
                        </th>

                        <th>
                            Amount
                        </th>

                        <th>
                            Recorded By
                        </th>

                    </tr>

                </thead>


                <tbody>


                    <?php if ($result->num_rows > 0): ?>


                        <?php while ($expense = $result->fetch_assoc()): ?>


                            <tr>

                                <td>

                                    <?php
                                    echo $expense['expense_id'];
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo date(
                                        "d M Y",
                                        strtotime(
                                            $expense['expense_date']
                                        )
                                    );
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo htmlspecialchars(
                                        $expense['category_name']
                                    );
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo htmlspecialchars(
                                        $expense['description']
                                    );
                                    ?>

                                </td>


                                <td>

                                    KSh

                                    <?php
                                    echo number_format(
                                        $expense['amount'],
                                        2
                                    );
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo htmlspecialchars(
                                        $expense['full_name']
                                    );
                                    ?>

                                </td>

                            </tr>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td
                                colspan="6"
                                class="no-data"
                            >

                                No expenses found for
                                the selected period.

                            </td>

                        </tr>


                    <?php endif; ?>


                </tbody>

            </table>

        </div>



        <!-- ==============================
             NAVIGATION
             ============================== -->

        <div class="navigation">


            <a href="../dashboard/index.php">
                Dashboard
            </a>


            <a href="../expenses/index.php">
                Expenses
            </a>


            <a href="../reports/sales.php">
                Sales Report
            </a>


            <a href="../reports/profit_loss.php">
                Profit &amp; Loss
            </a>


        </div>


    </div>


</body>

</html>