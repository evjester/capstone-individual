<?php
include 'includes/db.php';

// Query to get menu items with their attributes
$query = "SELECT DISTINCT m.item_id, m.item_name, m.item_price, m.item_description, 
          GROUP_CONCAT(a.attribute_name SEPARATOR ', ') as attributes
          FROM MenuItems m
          LEFT JOIN ItemAttributes ia ON m.item_id = ia.item_id
          LEFT JOIN Attributes a ON ia.attribute_id = a.attribute_id
          GROUP BY m.item_id, m.item_name, m.item_price, m.item_description
          ORDER BY m.item_id";

$stmt = $pdo->query($query);
$menu_items = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container mt-5">
    <h2 class="text-center mb-4">Our Menu</h2>
    
    <div class="row">
        <div class="col-12">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Dish Name</th>
                            <th>Price</th>
                            <th>Category</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (count($menu_items) > 0) {
                            foreach($menu_items as $row) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['item_name']) . "</td>";
                                echo "<td>$" . number_format($row['item_price'], 2) . "</td>";
                                echo "<td>" . htmlspecialchars($row['attributes'] ?? 'N/A') . "</td>";
                                echo "<td>" . htmlspecialchars($row['item_description']) . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center'>No menu items available</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row mt-5">
        <div class="col-12">
            <h3>Food Gallery</h3>
        </div>
    </div>
    <div class="row mt-3">
        <div class="col-md-3 col-sm-6 mb-3">
            <img src="img/burgar.jpg" class="img-fluid" alt="Food 1">
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <img src="img/dessert.jpg" class="img-fluid" alt="Food 2">
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <img src="img/pizza.jpg" class="img-fluid" alt="Food 3">
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <img src="img/salad.jpg" class="img-fluid" alt="Food 4">
        </div>
    </div>
</div>

<?php
include 'includes/footer.php';
?>