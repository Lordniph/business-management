<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<link rel="stylesheet" href="/business_management/assets/css/style.css">

<div class="sidebar">

    <h2>Business Management</h2>

    <ul class="sidebar-menu">

        <li>
            <a href="/business_management/dashboard/index.php">
                🏠 Dashboard
            </a>
        </li>

        <li>
            <a href="/business_management/products/index.php">
                📦 Products
            </a>
        </li>

        <li>
            <a href="/business_management/sales/index.php">
                💰 Sales
            </a>
        </li>

        <li>
            <a href="/business_management/expenses/index.php">
                💸 Expenses
            </a>
        </li>

        <li class="menu-title">
            📊 Reports
        </li>

        <li>
            <a href="/business_management/reports/sales.php">
                Sales Report
            </a>
        </li>

        <li>
            <a href="/business_management/reports/expenses.php">
                Expense Report
            </a>
        </li>

        <li>
            <a href="/business_management/reports/profit_loss.php">
                Profit &amp; Loss
            </a>
        </li>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>

            <li class="menu-title">
                ⚙ Administration
            </li>

            <li>
                <a href="/business_management/users/index.php">
                    👥 User Management
                </a>
            </li>

        <?php endif; ?>

        <li class="logout-menu">
            <a href="/business_management/auth/logout.php">
                🚪 Logout
            </a>
        </li>

    </ul>

</div>