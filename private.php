<?php
require_once __DIR__ . '/includes/connect.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$errors = [];
$success = null;
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$name  = '';
$price = '';
$desc  = '';
$attrs = [];

function clean_string($s) {
  $s = trim($s);
  $s = preg_replace('/[^\P{C}\t\n\r]/u', '', $s);
  $s = strip_tags($s);
  $s = preg_replace('/\s{2,}/', ' ', $s);
  return $s;
}
function valid_money($val) {
  return preg_match('/^\d{1,6}(\.\d{1,2})?$/', $val);
}

if (isset($_POST['submit'])) {
  if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) $errors[] = "Invalid form submission. Please refresh and try again.";
  $raw_name  = $_POST['dish_name'] ?? '';
  $raw_price = $_POST['dish_price'] ?? '';
  $raw_desc  = $_POST['dish_description'] ?? '';
  $raw_attrs = $_POST['attributes'] ?? [];

  $name_chk  = trim($raw_name);
  $price_chk = trim($raw_price);
  $desc_chk  = trim($raw_desc);

  if ($name_chk === '') $errors[] = "Dish name is required.";
  if ($desc_chk === '') $errors[] = "Description is required.";
  if ($price_chk === '') $errors[] = "Price is required.";
  if ($name_chk !== '' && mb_strlen($name_chk) > 100) $errors[] = "Dish name must be ≤ 100 characters.";
  if ($desc_chk !== '' && mb_strlen($desc_chk) > 1000) $errors[] = "Description must be ≤ 1000 characters.";
  if ($price_chk !== '' && !valid_money($price_chk)) $errors[] = "Price must be a valid number with up to 2 decimals.";
  if ($price_chk !== '' && (float)$price_chk < 0) $errors[] = "Price cannot be negative.";

  $attrs = [];
  if (is_array($raw_attrs)) {
    foreach ($raw_attrs as $a) if (ctype_digit(strval($a))) $attrs[] = (int)$a;
  }

  if (!$errors) {
    $name  = clean_string($raw_name);
    $desc  = clean_string($raw_desc);
    $price = trim($raw_price);
    $verified_attrs = [];
    if (!empty($attrs)) {
      $in = implode(',', array_fill(0, count($attrs), '?'));
      $types = str_repeat('i', count($attrs));
      $stmt = $conn->prepare("SELECT id FROM attributes WHERE id IN ($in)");
      $stmt->bind_param($types, ...$attrs);
      $stmt->execute();
      $res = $stmt->get_result();
      while ($r = $res->fetch_assoc()) $verified_attrs[] = (int)$r['id'];
      $stmt->close();
    }
    $attrs = $verified_attrs;

    $conn->begin_transaction();
    try {
      $stmt = $conn->prepare("INSERT INTO dishes (name, price, description) VALUES (?, ?, ?)");
      $price_f = (float)$price;
      $stmt->bind_param("sds", $name, $price_f, $desc);
      $stmt->execute();
      $dish_id = $stmt->insert_id;
      $stmt->close();

      if (!empty($attrs)) {
        $stmt2 = $conn->prepare("INSERT INTO dish_attributes (dish_id, attribute_id) VALUES (?, ?)");
        foreach ($attrs as $aid) {
          $stmt2->bind_param("ii", $dish_id, $aid);
          $stmt2->execute();
        }
        $stmt2->close();
      }

      $conn->commit();
      $success = "Dish added successfully!";
      $name = $desc = $price = '';
      $attrs = [];
      $_SESSION['csrf'] = bin2hex(random_bytes(16));
    } catch (Throwable $e) {
      $conn->rollback();
      $errors[] = "Database error. Please try again.";
    }
  } else {
    $name  = $raw_name;
    $price = $raw_price;
    $desc  = $raw_desc;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Dish (Clean & Insert)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; padding: 1rem; }
    form { max-width: 600px; display: grid; gap: .75rem; }
    label { font-weight: 600; }
    input, textarea, select, button { padding: .6rem; font-size: 1rem; }
    button { cursor: pointer; }
    .errors { border: 1px solid #e00; background: #fee; padding: .75rem; margin-bottom: 1rem; }
    .success { border: 1px solid #0a0; background: #efe; padding: .75rem; margin-bottom: 1rem; }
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

  <?php if ($success): ?>
    <div class="success"><?=htmlspecialchars($success, ENT_QUOTES)?></div>
  <?php endif; ?>

  <form action="private.php" method="POST" novalidate>
    <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['csrf'], ENT_QUOTES)?>">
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
    <button type="submit" name="submit">Add Dish</button>
  </form>
</body>
</html>
