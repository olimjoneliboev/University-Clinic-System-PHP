<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("admin");

// Retrieve inventory transaction history
$sql = "
    SELECT
        inventory_transactions.transaction_id,
        inventory_transactions.transaction_type,
        inventory_transactions.quantity,
        inventory_transactions.transaction_date,
        inventory_transactions.note,

        medical_supplies.supply_name,
        medical_supplies.unit,

        users.full_name AS admin_name

    FROM inventory_transactions

    INNER JOIN medical_supplies
        ON inventory_transactions.supply_id = medical_supplies.supply_id

    INNER JOIN users
        ON inventory_transactions.admin_user_id = users.user_id

    ORDER BY inventory_transactions.transaction_id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$transactions = $stmt->fetchAll();

?>

<?php
$page_title = "Inventory Transaction History";
$base_path = "../";
$active_nav = "history";
require_once "../includes/header.php";
?>

<h1>Inventory Transaction History</h1>

    <p>
        Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <hr>

    <h2>All Stock Transactions</h2>

    <p>
        Total transactions:
        <strong><?php echo count($transactions); ?></strong>
    </p>

    <?php if (count($transactions) > 0): ?>
        <div class="table-wrapper">
            <table border="1" cellpadding="10" cellspacing="0">

            <tr>
                <th>Transaction ID</th>
                <th>Supply Name</th>
                <th>Type</th>
                <th>Quantity</th>
                <th>Administrator</th>
                <th>Date and Time</th>
                <th>Note</th>
            </tr>

            <?php foreach ($transactions as $transaction): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($transaction["transaction_id"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($transaction["supply_name"]); ?>
                    </td>

                    <td>

                        <?php if ($transaction["transaction_type"] === "IN"): ?>

                            <strong style="color: green;">Stock IN</strong>

                        <?php else: ?>

                            <strong style="color: red;">Stock OUT</strong>

                        <?php endif; ?>

                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $transaction["quantity"] . " " . $transaction["unit"]
                        );
                        ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($transaction["admin_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($transaction["transaction_date"]); ?>
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $transaction["note"] ?? ""
                        );
                        ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>
        </div>

    <?php else: ?>

        <p>No inventory transactions have been recorded yet.</p>

    <?php endif; ?>

    <hr>

    <a href="stock_transaction.php">Record New Transaction</a>

    <br><br>

    <a href="supplies.php">Back to Supplies</a>

    <br><br>

    <a href="dashboard.php">Back to Dashboard</a>

    <br><br>

    <a href="../logout.php">Logout</a>

<?php require_once "../includes/footer.php"; ?>
