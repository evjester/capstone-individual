<form action="private.php" method="POST">
  <label>Dish Name:</label>
  <input type="text" name="dish_name" required>

  <label>Price ($):</label>
  <input type="number" step="0.01" name="dish_price" required>

  <label>Description:</label>
  <textarea name="dish_description" required></textarea>

  <label>Attributes:</label>
  <select name="attributes[]" multiple>
    <?php
      $sql = "SELECT id, attribute_name FROM attributes";
      $result = $conn->query($sql);
      while($row = $result->fetch_assoc()) {
        echo "<option value='{$row['id']}'>{$row['attribute_name']}</option>";
      }
    ?>
  </select>

  <input type="submit" name="submit" value="Add Dish">
</form>