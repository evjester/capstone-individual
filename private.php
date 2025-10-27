<?php
include 'includes/db.php';

$errors = [];
$success_message = "";

// Handle form submission
if (isset($_POST['submit'])) {
    // Get form data
    $dish_name = $_POST['dish_name'];
    $dish_price = $_POST['dish_price'];
    $dish_description = $_POST['dish_description'];
    $attributes = isset($_POST['attributes']) ? $_POST['attributes'] : [];

    // Validation
    // Validate dish name (must be a string, not empty)
    if (empty(trim($dish_name))) {
        $errors[] = "Dish name cannot be empty.";
    } elseif (!preg_match("/^[a-zA-Z0-9\s\-']+$/", $dish_name)) {
        $errors[] = "Dish name can only contain letters, numbers, spaces, hyphens, and apostrophes.";
    }

    // Validate dish price (must be a positive number with up to 2 decimal places)
    if (empty($dish_price)) {
        $errors[] = "Dish price cannot be empty.";
    } elseif (!is_numeric($dish_price)) {
        $errors[] = "Dish price must be a number.";
    } elseif ($dish_price <= 0) {
        $errors[] = "Dish price must be greater than zero.";
    } elseif (!preg_match("/^\d+(\.\d{1,2})?$/", $dish_price)) {
        $errors[] = "Dish price must be a valid decimal number with up to 2 decimal places.";
    }

    // Validate dish description (must not be empty)
    if (empty(trim($dish_description))) {
        $errors[] = "Dish description cannot be empty.";
    }

    // Validate attributes (at least one must be selected)
    if (empty($attributes)) {
        $errors[] = "Please select at least one attribute for the dish.";
    }

    // If no errors, clean the data and insert into database
    if (empty($errors)) {
        try {
            // Clean data
            // Remove leading/trailing spaces
            $dish_name = trim($dish_name);
            $dish_description = trim($dish_description);
            
            // Remove special characters that could be harmful
            $dish_name = preg_replace('/[^a-zA-Z0-9\s\-\']/', '', $dish_name);
            
            // PDO automatically handles escaping with prepared statements
            // Insert into MenuItems table
            $insert_query = "INSERT INTO MenuItems (item_name, item_price, item_description, location_id) 
                            VALUES (:dish_name, :dish_price, :dish_description, 1)";
            
            $stmt = $pdo->prepare($insert_query);
            $stmt->execute([
                ':dish_name' => $dish_name,
                ':dish_price' => $dish_price,
                ':dish_description' => $dish_description
            ]);
            
            $menu_item_id = $pdo->lastInsertId();

            // Insert attributes into junction table
            $attr_query = "INSERT INTO ItemAttributes (item_id, attribute_id) VALUES (:item_id, :attribute_id)";
            $attr_stmt = $pdo->prepare($attr_query);
            
            foreach ($attributes as $attribute_id) {
                $attr_stmt->execute([
                    ':item_id' => $menu_item_id,
                    ':attribute_id' => $attribute_id
                ]);
            }

            $success_message = "Menu item added successfully!";
            // Clear form data
            unset($_POST);
            
        } catch (PDOException $e) {
            $errors[] = "Error adding menu item: " . htmlspecialchars($e->getMessage());
        }
    }
}

// Fetch attributes from database for the form
$attributes_query = "SELECT attribute_id, attribute_name FROM Attributes";
$attributes_stmt = $pdo->query($attributes_query);
$attributes = $attributes_stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container mt-5">
    <h2>Add New Menu Item</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please fix the following errors:</strong>
            <ul>
                <?php foreach($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success" role="alert">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="private.php" class="mt-4">
        <div class="mb-3">
            <label for="dish_name" class="form-label">Dish Name</label>
            <input type="text" class="form-control" id="dish_name" name="dish_name" 
                   value="<?php echo isset($_POST['dish_name']) ? htmlspecialchars($_POST['dish_name']) : ''; ?>" required>
        </div>

        <div class="mb-3">
            <label for="dish_price" class="form-label">Dish Price</label>
            <input type="text" class="form-control" id="dish_price" name="dish_price" 
                   value="<?php echo isset($_POST['dish_price']) ? htmlspecialchars($_POST['dish_price']) : ''; ?>" required>
        </div>

        <div class="mb-3">
            <label for="dish_description" class="form-label">Dish Description</label>
            <textarea class="form-control" id="dish_description" name="dish_description" rows="3" required><?php echo isset($_POST['dish_description']) ? htmlspecialchars($_POST['dish_description']) : ''; ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Dish Attributes</label>
            <?php foreach($attributes as $attr): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="attributes[]" 
                           value="<?php echo $attr['attribute_id']; ?>" 
                           id="attr_<?php echo $attr['attribute_id']; ?>"
                           <?php echo (isset($_POST['attributes']) && in_array($attr['attribute_id'], $_POST['attributes'])) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="attr_<?php echo $attr['attribute_id']; ?>">
                        <?php echo htmlspecialchars($attr['attribute_name']); ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="submit" name="submit" class="btn btn-primary">Add Menu Item</button>
    </form>
</div>

<?php
include 'includes/footer.php';
?>