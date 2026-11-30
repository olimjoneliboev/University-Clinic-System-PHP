<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("admin");

$errors = [];
$success = "";

$supply_id = "";
$transaction_type = "";
$quantity = "";
$note = "";

// Handle stock transaction
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $supply_id = trim($_POST["supply_id"] ?? "");
    $transaction_type = trim($_POST["transaction_type"] ?? "");
    $quantity = trim($_POST["quantity"] ?? "");
    $note = trim($_POST["note"] ?? "");

    // Validate supply ID
    if (
        $supply_id === "" ||
        !ctype_digit($supply_id) ||
        (int) $supply_id <= 0
    ) {
        $errors[] = "Please select a valid supply.";
    }

    // Validate transaction type
    if (!in_array($transaction_type, ["IN", "OUT"], true)) {
        $errors[] = "Please select a valid transaction type.";
    }

    // Validate quantity
    if (
        $quantity === "" ||
        !ctype_digit($quantity) ||
        (int) $quantity <= 0
    ) {
        $errors[] = "Quantity must be a positive whole number.";
    }

    // Process transaction
    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            // Lock the supply row to prevent simultaneous stock changes
            $sql = "
                SELECT supply_id, quantity_on_hand
                FROM medical_supplies
                WHERE supply_id = :supply_id
                FOR UPDATE
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":supply_id" => $supply_id
            ]);

            $supply = $stmt->fetch();

            if (!$supply) {

                throw new Exception("Selected supply was not found.");

            }

            $current_quantity = (int) $supply["quantity_on_hand"];
            $transaction_quantity = (int) $quantity;

            // Calculate the new stock quantity
            if ($transaction_type === "IN") {

                $new_quantity = $current_quantity + $transaction_quantity;

            } else {

                if ($transaction_quantity > $current_quantity) {

                    throw new Exception(
                        "Not enough stock available. Current quantity: " .
                        $current_quantity
                    );

                }

                $new_quantity = $current_quantity - $transaction_quantity;

            }

            // Update supply quantity
            $update_sql = "
                UPDATE medical_supplies
                SET quantity_on_hand = :new_quantity,
                    updated_at = CURRENT_TIMESTAMP
                WHERE supply_id = :supply_id
            ";

            $update_stmt = $pdo->prepare($update_sql);

            $update_stmt->execute([
                ":new_quantity" => $new_quantity,
                ":supply_id" => $supply_id
            ]);

            // Record the inventory transaction
            $insert_sql = "
                INSERT INTO inventory_transactions (
                    supply_id,
                    admin_user_id,
                    transaction_type,
                    quantity,
                    note
                )
                VALUES (
                    :supply_id,
                    :admin_user_id,
                    :transaction_type,
                    :quantity,
                    :note
                )
            ";

            $insert_stmt = $pdo->prepare($insert_sql);

            $insert_stmt->execute([
                ":supply_id" => $supply_id,
                ":admin_user_id" => $_SESSION["user_id"],
                ":transaction_type" => $transaction_type,
                ":quantity" => $transaction_quantity,
                ":note" => $note
            ]);

            // Save both database changes
            $pdo->commit();

            $success = "Stock transaction completed successfully.";

            // Clear form values
            $supply_id = "";
            $transaction_type = "";
            $quantity = "";
            $note = "";

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = "Database error. The transaction could not be completed.";

        }
    }
}

// Get available supplies for the form
$sql = "
    SELECT supply_id, supply_name, quantity_on_hand, unit
    FROM medical_supplies
    ORDER BY supply_id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$supplies = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Stock Management</title>
</head>

<body>

    <h1>Stock IN / OUT Management</h1>

    <p>
        Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <hr>

    <!-- Success message -->
    <?php if (!empty($success)): ?>

        <p style="color: green;">
            <?php echo htmlspecialchars($success); ?>
        </p>

    <?php endif; ?>

    <!-- Error messages -->
    <?php if (!empty($errors)): ?>

        <?php foreach ($errors as $error): ?>

            <p style="color: red;">
                <?php echo htmlspecialchars($error); ?>
            </p>

        <?php endforeach; ?>

    <?php endif; ?>

    <h2>Record Stock Transaction</h2>

    <?php if (count($supplies) > 0): ?>

        <form method="POST">

            <label>Select Supply:</label>
            <br>

            <select name="supply_id" required>

                <option value="">-- Select Supply --</option>

                <?php foreach ($supplies as $supply): ?>

                    <option value="<?php echo htmlspecialchars($supply["supply_id"]); ?>" <?php
                       if ((string) $supply_id === (string) $supply["supply_id"]) {
                           echo "selected";
                       }
                       ?>>

                        <?php
                        echo htmlspecialchars(
                            $supply["supply_name"] .
                            " (Available: " .
                            $supply["quantity_on_hand"] .
                            " " .
                            $supply["unit"] .
                            ")"
                        );
                        ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>

            <label>Transaction Type:</label>
            <br>

            <select name="transaction_type" required>

                <option value="">-- Select Type --</option>

                <option value="IN" <?php
                if ($transaction_type === "IN") {
                    echo "selected";
                }
                ?>>
                    Stock IN
                </option>

                <option value="OUT" <?php
                if ($transaction_type === "OUT") {
                    echo "selected";
                }
                ?>>
                    Stock OUT
                </option>

            </select>

            <br><br>

            <label>Quantity:</label>
            <br>

            <input type="number" name="quantity" min="1" step="1" value="<?php echo htmlspecialchars($quantity); ?>"
                required>

            <br><br>

            <label>Note:</label>
            <br>

            <textarea name="note" rows="4" cols="40"
                placeholder="Enter transaction details (optional)"><?php echo htmlspecialchars($note); ?></textarea>

            <br><br>

            <button type="submit">Save Transaction</button>

        </form>

    <?php else: ?>

        <p>No supplies are registered. Add a supply first.</p>

        <a href="add_supply.php">Add New Supply</a>

    <?php endif; ?>

    <hr>

    <a href="supplies.php">Back to Supplies</a>

    <br><br>

    <a href="dashboard.php">Back to Dashboard</a>

    <br><br>

    <a href="../logout.php">Logout</a>

</body>

</html>