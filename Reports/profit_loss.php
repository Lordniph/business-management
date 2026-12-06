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
   BUILD DATE CONDITIONS
   ============================== */

$sales_condition = "";

$expense_condition = "";

$sales_params = [];

$expense_params = [];

$sales_types = "";

$expense_types = "";


/* ==============================
   SALES DATE FILTER
   ============================== */

if (!empty($start_date) && !empty($end_date)) {

    $sales_condition = " WHERE DATE(sale_date)
                          BETWEEN ? AND ?";

    $sales_params[] = $start_date;

    $sales_params[] = $end_date;

    $sales_types = "ss";

}

elseif (!empty($start_date)) {

    $sales_condition = " WHERE DATE(sale_date) >= ?";

    $sales_params[] = $start_date;

    $sales_types = "s";

}

elseif (!empty($end_date)) {

    $sales_condition = " WHERE DATE(sale_date) <= ?";

    $sales_params[] = $end_date;

}


/* ==============================
   EXPENSE DATE FILTER
   ============================== */

if (!empty($start_date) && !empty($end_date)) {

    $expense_condition = " WHERE expense_date
                           BETWEEN ? AND ?";

    $expense_params[] = $start_date;

    $expense_params[] = $end_date;

    $expense_types = "ss";

}

elseif (!empty($start_date)) {

    $expense_condition = " WHERE expense_date >= ?";

    $expense_params[] = $start_date;

    $expense_types = "s";

}

elseif (!empty($end_date)) {

    $expense_condition = " WHERE expense_date <= ?";

    $expense_params[] = $end_date;

    $expense_types = "s";

}


/* ==============================
   TOTAL SALES
   ============================== */

$sql = "SELECT COALESCE(SUM(total_amount), 0)
        AS total_sales
        FROM sales"
        . $sales_condition;


$stmt = $conn->prepare($sql);


if (!empty($sales_params)) {

    $stmt->bind_param(
        $sales_types,
        ...$sales_params
    );

}


$stmt->execute();

$result = $stmt->get_result();

$row = $result->fetch_assoc();

$total_sales = (float)$row['total_sales'];


/* ==============================
   COST OF GOODS SOLD
   ============================== */

$sql = "SELECT COALESCE(
            SUM(
                sale_items.quantity
                * products.buying_price
            ),
            0
        ) AS cogs

        FROM sale_items

        INNER JOIN sales
        ON sale_items.sale_id = sales.sale_id

        INNER JOIN products
        ON sale_items.product_id = products.product_id";


if (!empty($start_date) && !empty($end_date)) {

    $sql .= " WHERE DATE(sales.sale_date)
              BETWEEN ? AND ?";

}

elseif (!empty($start_date)) {

    $sql .= " WHERE DATE(sales.sale_date) >= ?";

}

elseif (!empty($end_date)) {

    $sql .= " WHERE DATE(sales.sale_date) <= ?";

}


$stmt = $conn->prepare($sql);


if (!empty($sales_params)) {

    $stmt->bind_param(
        $sales_types,
        ...$sales_params
    );

}


$stmt->execute();

$result = $stmt->get_result();

$row = $result->fetch_assoc();

$cogs = (float)$row['cogs'];


/* ==============================
   GROSS PROFIT
   ============================== */

$gross_profit = $total_sales - $cogs;


/* ==============================
   TOTAL EXPENSES
   ============================== */

$sql = "SELECT COALESCE(SUM(amount), 0)
        AS total_expenses

        FROM expenses"
        . $expense_condition;


$stmt = $conn->prepare($sql);


if (!empty($expense_params)) {

    $stmt->bind_param(
        $expense_types,
        ...$expense_params
    );

}


$stmt->execute();

$result = $stmt->get_result();

$row = $result->fetch_assoc();

$total_expenses = (float)$row['total_expenses'];


/* ==============================
   NET PROFIT
   ============================== */

$net_profit = $gross_profit - $total_expenses;


/* ==============================
   PROFIT MARGIN
   ============================== */

if ($total_sales > 0) {

    $profit_margin =
        ($net_profit / $total_sales) * 100;

} else {

    $profit_margin = 0;

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Profit & Loss Report</title>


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
           REPORT
           ============================== */

        .report {

            background-color: white;

            padding: 30px;

            border-radius: 8px;

            box-shadow:
                0 2px 5px rgba(0,0,0,0.1);

        }


        .report-title {

            text-align: center;

            margin-bottom: 30px;

        }


        .report-title h2 {

            margin-bottom: 5px;

        }


        .report-title p {

            color: #666;

        }


        /* ==============================
           FINANCIAL TABLE
           ============================== */

        .financial-table {

            width: 100%;

            border-collapse: collapse;

            margin-top: 20px;

        }


        .financial-table th {

            background-color: #007bff;

            color: white;

            padding: 14px;

            text-align: left;

        }


        .financial-table td {

            padding: 14px;

            border-bottom: 1px solid #ddd;

        }


        .amount {

            text-align: right;

            font-weight: bold;

        }


        .gross-profit {

            background-color: #f1f8f4;

        }


        .net-profit {

            background-color: #e8f5e9;

            font-size: 18px;

        }


        .loss {

            background-color: #fdecea;

        }


        /* ==============================
           PROFIT MARGIN
           ============================== */

        .margin-box {

            margin-top: 25px;

            padding: 20px;

            text-align: center;

            background-color: #f4f6f8;

            border-radius: 6px;

        }


        .margin-value {

            font-size: 28px;

            font-weight: bold;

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


            .report {

                box-shadow: none;

                border: 1px solid #ddd;

            }

        }


        /* ==============================
           MOBILE
           ============================== */

        @media (max-width: 700px) {

            .container {

                width: 95%;

            }


            .report {

                padding: 15px;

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
            Profit &amp; Loss Report
        </h1>

    </div>


    <div class="container">


        <!-- ==============================
             FILTER
             ============================== -->

        <div class="filter-box">

            <h2>
                Select Report Period
            </h2>


            <form method="GET"
                  action="profit_loss.php">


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
                            echo htmlspecialchars(
                                $start_date
                            );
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
                            echo htmlspecialchars(
                                $end_date
                            );
                            ?>"
                        >

                    </div>


                    <div class="form-group">

                        <button type="submit">
                            Generate Report
                        </button>

                    </div>


                    <div class="form-group">

                        <a
                            class="clear-btn"
                            href="profit_loss.php"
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

            Print Profit &amp; Loss Report

        </button>



        <!-- ==============================
             REPORT
             ============================== -->

        <div class="report">


            <div class="report-title">

                <h2>
                    Business Profit &amp; Loss Statement
                </h2>


                <?php if (
                    !empty($start_date)
                    || !empty($end_date)
                ): ?>

                    <p>

                        Reporting Period:

                        <?php
                        if (!empty($start_date)) {
                            echo date(
                                "d M Y",
                                strtotime($start_date)
                            );
                        } else {
                            echo "Beginning";
                        }
                        ?>

                        -

                        <?php
                        if (!empty($end_date)) {
                            echo date(
                                "d M Y",
                                strtotime($end_date)
                            );
                        } else {
                            echo "Present";
                        }
                        ?>

                    </p>

                <?php else: ?>

                    <p>
                        Overall Financial Performance
                    </p>

                <?php endif; ?>

            </div>



            <!-- ==============================
                 FINANCIAL TABLE
                 ============================== -->

            <table class="financial-table">


                <thead>

                    <tr>

                        <th>
                            Financial Item
                        </th>

                        <th class="amount">
                            Amount (KSh)
                        </th>

                    </tr>

                </thead>


                <tbody>


                    <!-- SALES -->

                    <tr>

                        <td>
                            Total Sales / Revenue
                        </td>

                        <td class="amount">

                            KSh
                            <?php
                            echo number_format(
                                $total_sales,
                                2
                            );
                            ?>

                        </td>

                    </tr>



                    <!-- COGS -->

                    <tr>

                        <td>
                            Less: Cost of Goods Sold
                        </td>

                        <td class="amount">

                            KSh
                            <?php
                            echo number_format(
                                $cogs,
                                2
                            );
                            ?>

                        </td>

                    </tr>



                    <!-- GROSS PROFIT -->

                    <tr class="gross-profit">

                        <td>
                            <strong>
                                Gross Profit
                            </strong>
                        </td>

                        <td class="amount">

                            <strong>

                                KSh
                                <?php
                                echo number_format(
                                    $gross_profit,
                                    2
                                );
                                ?>

                            </strong>

                        </td>

                    </tr>



                    <!-- EXPENSES -->

                    <tr>

                        <td>
                            Less: Operating Expenses
                        </td>

                        <td class="amount">

                            KSh
                            <?php
                            echo number_format(
                                $total_expenses,
                                2
                            );
                            ?>

                        </td>

                    </tr>



                    <!-- NET PROFIT -->

                    <tr class="net-profit">

                        <td>
                            <strong>
                                Net Profit / (Loss)
                            </strong>
                        </td>

                        <td class="amount">

                            <strong>

                                KSh
                                <?php
                                echo number_format(
                                    $net_profit,
                                    2
                                );
                                ?>

                            </strong>

                        </td>

                    </tr>


                </tbody>

            </table>



            <!-- ==============================
                 PROFIT MARGIN
                 ============================== -->

            <div class="margin-box">

                <h3>
                    Net Profit Margin
                </h3>


                <div class="margin-value">

                    <?php
                    echo number_format(
                        $profit_margin,
                        2
                    );
                    ?>%

                </div>

            </div>


        </div>



        <!-- ==============================
             NAVIGATION
             ============================== -->

        <div class="navigation">


            <a href="../dashboard/index.php">
                Dashboard
            </a>


            <a href="../reports/sales.php">
                Sales Report
            </a>


            <a href="../reports/expenses.php">
                Expense Report
            </a>


            <a href="../expenses/index.php">
                Expenses
            </a>


            <a href="../sales/index.php">
                Sales
            </a>


        </div>


    </div>


</body>

</html>