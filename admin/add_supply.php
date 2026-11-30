<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

require_role("admin");

// Reject POST requests that do not contain a valid security token.
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    !verify_csrf_token($_POST["csrf_token"] ?? null)
) {
    http_response_code(400);
    exit("Invalid or expired form submission. Please go back and try again.");
}

$errors = [];

$supply_name = "";
$category = "";
$unit = "";
$quantity_on_hand = "0";
$minimum_quantity = "0";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $supply_name = trim($_POST["supply_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $unit = trim($_POST["unit"] ?? "");
    $quantity_on_hand = trim($_POST["quantity_on_hand"] ?? "");
    $minimum_quantity = trim($_POST["minimum_quantity"] ?? "");

    // Validate supply name
    if ($supply_name === "") {
        $errors[] = "Please enter the supply name.";
    }

    // Validate category
    if ($category === "") {
        $errors[] = "Please enter the supply category.";
    }

    // Validate unit
    if ($unit === "") {
        $errors[] = "Please enter the supply unit.";
    }

    // Validate quantities
    if (
        $quantity_on_hand === "" ||
        !ctype_digit($quantity_on_hand)
    ) {
        $errors[] = "Initial quantity must be a non-negative whole number.";
    }

    if (
        $minimum_quantity === "" ||
        !ctype_digit($minimum_quantity)
    ) {
        $errors[] = "Minimum quantity must be a non-negative whole number.";
    }

    // Check for duplicate supply name
    if (empty($errors)) {

        $sql = "
            SELECT supply_id
            FROM medical_supplies
            WHERE supply_name = :supply_name
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":supply_name" => $supply_name
        ]);

        if ($stmt->fetch()) {
            $errors[] = "A supply with this name already exists.";
        }
    }

    // Insert new supply
    if (empty($errors)) {

        try {

            $sql = "
                INSERT INTO medical_supplies (
                    supply_name,
                    category,
                    unit,
                    quantity_on_hand,
                    minimum_quantity
                )
                VALUES (
                    :supply_name,
                    :category,
                    :unit,
                    :quantity_on_hand,
                    :minimum_quantity
                )
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":supply_name" => $supply_name,
                ":category" => $category,
                ":unit" => $unit,
                ":quantity_on_hand" => $quantity_on_hand,
                ":minimum_quantity" => $minimum_quantity
            ]);

            header("Location: supplies.php?added=1");
            exit();

        } catch (PDOException $e) {

            $errors[] = "Unable to add the supply. Please try again.";

        }
    }
}

?>

<?php
$page_title = "Add Medical Supply";
$base_path = "../";
$active_nav = "supplies";
require_once "../includes/header.php";
?>

<h1>Add New Medical Supply</h1>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <hr>

    <?php if (!empty($errors)): ?>

        <?php foreach ($errors as $error): ?>

            <p style="color: red;">
                <?php echo htmlspecialchars($error); ?>
            </p>

        <?php endforeach; ?>

    <?php endif; ?>

    <form method="POST">
            <?php echo csrf_field(); ?>

        <label>Supply Name:</label>
        <br>

        <input type="text" name="supply_name" value="<?php echo htmlspecialchars($supply_name); ?>" required>

        <br><br>

        <label>Category:</label>
        <br>

        <input type="text" name="category" value="<?php echo htmlspecialchars($category); ?>" required>

        <br><br>

        <label>Unit:</label>
        <br>

        <input type="text" name="unit" value="<?php echo htmlspecialchars($unit); ?>"
            placeholder="e.g. pieces, boxes, bottles" required>

        <br><br>

        <label>Initial Quantity:</label>
        <br>

        <input type="number" name="quantity_on_hand" min="0" step="1"
            value="<?php echo htmlspecialchars($quantity_on_hand); ?>" required>

        <br><br>

        <label>Minimum Quantity:</label>
        <br>

        <input type="number" name="minimum_quantity" min="0" step="1"
            value="<?php echo htmlspecialchars($minimum_quantity); ?>" required>

        <br><br>

        <button type="submit">Add Supply</button>

    </form>

    <hr>

    <a href="supplies.php">Back to Supplies</a>

    <br><br>

    <a href="dashboard.php">Back to Dashboard</a>

<?php require_once "../includes/footer.php"; ?>
