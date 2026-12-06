<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

/* ==============================
   TOTAL SALES
   ============================== */

$sql = "SELECT COALESCE(SUM(total_amount), 0) AS total_sales
        FROM sales";

$result = $conn->query($sql);
$row = $result->fetch_assoc();

$total_sales = $row['total_sales'];


/* ==============================
   COST OF GOODS SOLD
   ============================== */

$sql = "SELECT COALESCE(
            SUM(sale_items.quantity * products.buying_price),
            0
        ) AS cogs
        FROM sale_items
        INNER JOIN products
        ON sale_items.product_id = products.product_id";

$result = $conn->query($sql);
$row = $result->fetch_assoc();

$cogs = $row['cogs'];


/* ==============================
   GROSS PROFIT
   ============================== */

$gross_profit = $total_sales - $cogs;


/* ==============================
   TOTAL EXPENSES
   ============================== */

$sql = "SELECT COALESCE(SUM(amount), 0) AS total_expenses
        FROM expenses";

$result = $conn->query($sql);
$row = $result->fetch_assoc();

$total_expenses = $row['total_expenses'];


/* ==============================
   NET PROFIT
   ============================== */

$net_profit = $gross_profit - $total_expenses;


/* ==============================
   TOTAL ACTIVE PRODUCTS
   ============================== */

$sql = "SELECT COUNT(*) AS total_products
        FROM products
        WHERE status = 'Active'";

$result = $conn->query($sql);
$row = $result->fetch_assoc();

$total_products = $row['total_products'];


/* ==============================
   LOW STOCK PRODUCTS
   ============================== */

$sql = "SELECT COUNT(*) AS low_stock
        FROM products
        WHERE status = 'Active'
        AND quantity BETWEEN 1 AND 5";

$result = $conn->query($sql);
$row = $result->fetch_assoc();

$low_stock = $row['low_stock'];


/* ==============================
   OUT OF STOCK PRODUCTS
   ============================== */

$sql = "SELECT COUNT(*) AS out_of_stock
        FROM products
        WHERE status = 'Active'
        AND quantity <= 0";

$result = $conn->query($sql);
$row = $result->fetch_assoc();

$out_of_stock = $row['out_of_stock'];


/* ==============================
   MONTHLY SALES DATA
   ============================== */

$monthly_sales = [];

$sql = "SELECT
            DATE_FORMAT(sale_date, '%Y-%m') AS month,
            SUM(total_amount) AS total
        FROM sales
        GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
        ORDER BY month ASC";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $monthly_sales[$row['month']] = (float)$row['total'];
}


/* ==============================
   MONTHLY EXPENSE DATA
   ============================== */

$monthly_expenses = [];

$sql = "SELECT
            DATE_FORMAT(expense_date, '%Y-%m') AS month,
            SUM(amount) AS total
        FROM expenses
        GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
        ORDER BY month ASC";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $monthly_expenses[$row['month']] = (float)$row['total'];
}


/* ==============================
   COMBINE MONTHS
   ============================== */

$months = array_unique(
    array_merge(
        array_keys($monthly_sales),
        array_keys($monthly_expenses)
    )
);

sort($months);


/* ==============================
   PREPARE MONTHLY CHART DATA
   ============================== */

$month_labels = [];
$sales_data = [];
$expenses_data = [];
$profit_data = [];

foreach ($months as $month) {

    $month_labels[] = date("M Y", strtotime($month . "-01"));

    $sales = $monthly_sales[$month] ?? 0;

    $expenses = $monthly_expenses[$month] ?? 0;

    $profit = $sales - $expenses;

    $sales_data[] = $sales;

    $expenses_data[] = $expenses;

    $profit_data[] = $profit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Business Management Dashboard</title>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
           SIDEBAR
        ============================== */

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #1f2937;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            padding: 20px 0;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar h2 {
            text-align: center;
            font-size: 20px;
            margin: 0 15px 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #374151;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin: 3px 10px;
        }

        .sidebar-menu a {
            display: block;
            color: #ffffff;
            text-decoration: none;
            padding: 12px 15px;
            border-radius: 6px;
            transition: 0.2s;
        }

        .sidebar-menu a:hover {
            background: #374151;
        }

        .menu-title {
            color: #9ca3af;
            font-size: 13px;
            font-weight: bold;
            padding: 15px 15px 5px;
            text-transform: uppercase;
        }

        .logout-menu {
            margin-top: 20px !important;
            border-top: 1px solid #374151;
            padding-top: 10px;
        }

        /* ==============================
           MAIN CONTENT
        ============================== */

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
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
           WELCOME
        ============================== */

        .welcome {
            text-align: center;
            margin-bottom: 30px;
        }

        .welcome h2 {
            margin-bottom: 5px;
        }

        .welcome p {
            color: #666;
        }

        /* ==============================
           DASHBOARD CARDS
        ============================== */

        .cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .card {
            background-color: white;
            padding: 25px;
            text-align: center;
            border-radius: 8px;

            box-shadow:
                0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .card h3 {
            margin-top: 0;
            margin-bottom: 15px;
        }

        .amount {
            font-size: 24px;
            font-weight: bold;
        }

        /* ==============================
           NET PROFIT
        ============================== */

        .net-profit {
            grid-column: span 2;
        }

        /* ==============================
           CHART CARDS
        ============================== */

        .chart-card {
            grid-column: span 2;
            margin-top: 10px;
        }

        .chart-card h3 {
            margin-bottom: 25px;
        }

        .chart-container {
            position: relative;
            width: 100%;
            height: 350px;
        }

        /* ==============================
           MOBILE RESPONSIVE
        ============================== */

        @media (max-width: 700px) {

            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 200px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .net-profit {
                grid-column: span 1;
            }

            .chart-card {
                grid-column: span 1;
            }

            .container {
                width: 95%;
            }

            .chart-container {
                height: 300px;
            }
        }

    </style>

</head>

<body>

    <!-- ==============================
         SIDEBAR
    ============================== -->

    <?php include "../includes/sidebar.php"; ?>


    <!-- ==============================
         MAIN CONTENT
    ============================== -->

    <div class="main-content">

        <!-- HEADER -->

        <div class="header">

            <h1>
                Business Management System
            </h1>

        </div>


        <div class="container">

            <!-- ==============================
                 WELCOME SECTION
            ============================== -->

            <div class="welcome">

                <h2>

                    Welcome,

                    <?php
                    echo htmlspecialchars($_SESSION['full_name']);
                    ?>

                </h2>

                <p>
                    Business Financial Dashboard
                </p>

            </div>


            <!-- ==============================
                 DASHBOARD CARDS
            ============================== -->

            <div class="cards">


                <!-- TOTAL SALES -->

                <div class="card">

                    <h3>
                        Total Sales
                    </h3>

                    <div class="amount">

                        KSh

                        <?php
                        echo number_format($total_sales, 2);
                        ?>

                    </div>

                </div>


                <!-- ACTIVE PRODUCTS -->

                <div class="card">

                    <h3>
                        Active Products
                    </h3>

                    <div class="amount">

                        <?php
                        echo $total_products;
                        ?>

                    </div>

                </div>


                <!-- TOTAL EXPENSES -->

                <div class="card">

                    <h3>
                        Total Expenses
                    </h3>

                    <div class="amount">

                        KSh

                        <?php
                        echo number_format($total_expenses, 2);
                        ?>

                    </div>

                </div>


                <!-- GROSS PROFIT -->

                <div class="card">

                    <h3>
                        Gross Profit
                    </h3>

                    <div class="amount">

                        KSh

                        <?php
                        echo number_format($gross_profit, 2);
                        ?>

                    </div>

                </div>


                <!-- COST OF GOODS SOLD -->

                <div class="card">

                    <h3>
                        Cost of Goods Sold
                    </h3>

                    <div class="amount">

                        KSh

                        <?php
                        echo number_format($cogs, 2);
                        ?>

                    </div>

                </div>


                <!-- LOW STOCK -->

                <div class="card">

                    <h3>
                        Low Stock
                    </h3>

                    <div class="amount">

                        <?php
                        echo $low_stock;
                        ?>

                    </div>

                </div>


                <!-- OUT OF STOCK -->

                <div class="card">

                    <h3>
                        Out of Stock
                    </h3>

                    <div class="amount">

                        <?php
                        echo $out_of_stock;
                        ?>

                    </div>

                </div>


                <!-- NET PROFIT -->

                <div class="card net-profit">

                    <h3>
                        Net Profit
                    </h3>

                    <div class="amount">

                        KSh

                        <?php
                        echo number_format($net_profit, 2);
                        ?>

                    </div>

                </div>


                <!-- ==============================
                     FINANCIAL PERFORMANCE CHART
                ============================== -->

                <div class="card chart-card">

                    <h3>
                        Financial Performance
                    </h3>

                    <div class="chart-container">

                        <canvas id="financialChart"></canvas>

                    </div>

                </div>


                <!-- ==============================
                     MONTHLY FINANCIAL ANALYSIS
                ============================== -->

                <div class="card chart-card">

                    <h3>
                        Monthly Financial Analysis
                    </h3>

                    <div class="chart-container">

                        <canvas id="monthlyChart"></canvas>

                    </div>

                </div>


            </div>

        </div>

    </div>


    <!-- ==============================
         FINANCIAL PERFORMANCE CHART
    ============================== -->

    <script>

        const financialCtx =
            document.getElementById('financialChart');


        new Chart(financialCtx, {

            type: 'bar',

            data: {

                labels: [
                    'Sales',
                    'Expenses',
                    'Gross Profit',
                    'Net Profit'
                ],

                datasets: [

                    {

                        label: 'Amount (KSh)',

                        data: [

                            <?php
                            echo $total_sales;
                            ?>,

                            <?php
                            echo $total_expenses;
                            ?>,

                            <?php
                            echo $gross_profit;
                            ?>,

                            <?php
                            echo $net_profit;
                            ?>

                        ],

                        borderWidth: 1

                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                scales: {

                    y: {

                        beginAtZero: true,

                        title: {

                            display: true,

                            text: 'Amount (KSh)'

                        }

                    },

                    x: {

                        title: {

                            display: true,

                            text: 'Financial Category'

                        }

                    }

                },

                plugins: {

                    legend: {

                        display: true

                    }

                }

            }

        });

    </script>


    <!-- ==============================
         MONTHLY FINANCIAL CHART
    ============================== -->

    <script>

        const monthlyCtx =
            document.getElementById('monthlyChart');


        new Chart(monthlyCtx, {

            type: 'line',

            data: {

                labels:

                    <?php
                    echo json_encode($month_labels);
                    ?>,

                datasets: [

                    {

                        label: 'Sales (KSh)',

                        data:

                            <?php
                            echo json_encode($sales_data);
                            ?>,

                        borderWidth: 2,

                        fill: false,

                        tension: 0.3

                    },

                    {

                        label: 'Expenses (KSh)',

                        data:

                            <?php
                            echo json_encode($expenses_data);
                            ?>,

                        borderWidth: 2,

                        fill: false,

                        tension: 0.3

                    },

                    {

                        label: 'Profit (KSh)',

                        data:

                            <?php
                            echo json_encode($profit_data);
                            ?>,

                        borderWidth: 2,

                        fill: false,

                        tension: 0.3

                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                scales: {

                    y: {

                        beginAtZero: true,

                        title: {

                            display: true,

                            text: 'Amount (KSh)'

                        }

                    },

                    x: {

                        title: {

                            display: true,

                            text: 'Month'

                        }

                    }

                },

                plugins: {

                    legend: {

                        display: true

                    }

                }

            }

        });

    </script>


</body>

</html>