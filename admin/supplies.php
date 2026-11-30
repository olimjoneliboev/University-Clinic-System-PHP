<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("admin");

// Get all medical supplies
$sql = "
    SELECT
        supply_id,
        supply_name,
        category,
        unit,
        quantity_on_hand,
        minimum_quantity,
        updated_at
    FROM medical_supplies
    ORDER BY supply_id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$supplies = $stmt->fetchAll();

?>

<?php
$page_title = "Medical Supplies";
$base_path = "../";
$active_nav = "supplies";
require_once "../includes/header.php";
?>

<h1>Medical Supplies Management</h1>

    <?php if (isset($_GET["added"]) && $_GET["added"] === "1"): ?>
        <div class="alert alert-success">Medical supply added successfully.</div>
    <?php endif; ?>

    <p>
        Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <hr>

    <h2>Inventory Overview</h2>

    <p>
        Total supplies:
        <strong><?php echo count($supplies); ?></strong>
    </p>

    <p>
    <p>
        <a href="add_supply.php">Add New Supply</a>
        |
        <a href="stock_transaction.php">Manage Stock</a>
        |
        <a href="transaction_history.php">Transaction History</a>
    </p>
    </p>

    <hr>

    <?php if (count($supplies) > 0): ?>
        <div class="table-wrapper">
            <table border="1" cellpadding="10" cellspacing="0">

            <tr>
                <th>Supply ID</th>
                <th>Supply Name</th>
                <th>Category</th>
                <th>Unit</th>
                <th>Available Quantity</th>
                <th>Minimum Quantity</th>
                <th>Stock Status</th>
                <th>Last Updated</th>
            </tr>

            <?php foreach ($supplies as $supply): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($supply["supply_id"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($supply["supply_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($supply["category"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($supply["unit"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($supply["quantity_on_hand"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($supply["minimum_quantity"]); ?>
                    </td>

                    <td>

                        <?php if (
                            $supply["quantity_on_hand"] <= $supply["minimum_quantity"]
                        ): ?>

                            <?php echo status_badge("low stock"); ?>

                        <?php else: ?>

                            <?php echo status_badge("in stock"); ?>

                        <?php endif; ?>

                    </td>

                    <td>
                        <?php echo htmlspecialchars($supply["updated_at"]); ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>
        </div>

    <?php else: ?>

        <p>No medical supplies have been registered yet.</p>

    <?php endif; ?>

    <hr>

    <a href="dashboard.php">Back to Dashboard</a>

    <br><br>

    <a href="../logout.php">Logout</a>

<?php require_once "../includes/footer.php"; ?>
