<?php
require_once __DIR__ . '/includes/connect.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$errors = [];
$validated_notice = null;
$name  = '';
$price = '';
$desc  = '';
$attrs = [];

function valid_money($val) {
  return preg_match('/^\d{1,6}(\.\d{1,2})?$/', $val);
}

if (isset($_POST['submit'])) {
  $name  = isset($_POST['dish_name']) ? trim($_POST['dish_name']) : '';
  $price = isset($_POST['dish_price']) ? trim($_POST['dish_price']) : '';
  $desc  = isset($_POST['dish_description']) ? trim($_POST['dish_description']) : '';
  $raw_attrs = $_POST['attributes'] ?? [];

  if ($name === '') $errors[] = "Dish name is required.";
  if ($price === '') $errors[] = "Price is required.";
  if ($desc === '') $errors[] = "Description is required.";
  if ($name !== '' && mb_strlen($name) > 100) $errors[] = "Dish name must be ≤ 100 characters.";
  if ($desc !== '' && mb_strlen($desc) > 1000) $errors[] = "Description must be ≤ 1000 characters.";
  if ($price !== '' && !valid_money($price)) $errors[] = "Price must be a valid number with up to 2 decimals.";
  if ($price !== '' && (float)$price < 0) $errors[] = "Price cannot be negative.";

  $attrs = [];
  if (is_array($raw_attrs)) {
    foreach ($raw_attrs as $a) {
      if (ctype_digit(strval($a))) $attrs[] = (int)$a;
    }
  }

  if (!$errors) $validated_notice = "Validation successful. Next commit will clean and insert into the database.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Dish (Validation)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; padding: 1rem; }
    form { max-width: 600px; display: grid; gap: .75rem; }
    label { font-weight: 600; }
    input, textarea, select, button { padding: .6rem; font-size: 1rem; }
    button { cursor: pointer; }
    .errors { border: 1px solid #e00; background: #fee; padding: .75rem; margin-bottom: 1rem; }
    .notice { border: 1px solid #0a0; background: #efe; padding: .75rem; margin-bottom: 1rem; }
  </style>
</head>
<body>
  <h1>Add a Dish</h1>

  <?php if (!empty($errors)): ?>
    <div class="errors">
      <?php foreach ($errors as $err): ?>
        <p><?=htmlspecialchars($err, ENT_QUOTES)?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($validated_notice): ?>
    <div class="notice"><?=htmlspecialchars($validated_notice, ENT_QUOTES)?></div>
  <?php endif; ?>

  <form action="private.php" method="POST" novalidate>
    <label>Dish Name</label>
    <input type="text" name="dish_name" maxlength="100" required value="<?=htmlspecialchars($name, ENT_QUOTES)?>">
    <label>Price ($)</label>
    <input type="number" name="dish_price" step="0.01" min="0" max="10000" required value="<?=htmlspecialchars($price, ENT_QUOTES)?>">
    <label>Description</label>
    <textarea name="dish_description" maxlength="1000" required><?=htmlspecialchars($desc, ENT_QUOTES)?></textarea>
    <label>Attributes</label>
    <select name="attributes[]" multiple size="6">
      <?php
        $res = $conn->query("SELECT id, attribute_name FROM attributes ORDER BY attribute_name");
        $chosen = is_array($attrs) ? $attrs : [];
        if ($res) {
          while ($row = $res->fetch_assoc()) {
            $id = (int)$row['id'];
            $text = htmlspecialchars($row['attribute_name'], ENT_QUOTES);
            $sel = in_array($id, $chosen) ? 'selected' : '';
            echo "<option value='{$id}' {$sel}>{$text}</option>";
          }
        }
      ?>
    </select>
    <button type="submit" name="submit">Validate</button>
  </form>
</body>
</html>
