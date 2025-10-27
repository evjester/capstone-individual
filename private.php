<?php
require __DIR__ . '/includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$errors = [];
$success = null;
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$name = $price = $desc = '';
$attrs = [];

function clean_string($s){ $s=trim($s); $s=preg_replace('/[^\P{C}\t\n\r]/u','',$s); $s=strip_tags($s); $s=preg_replace('/\s{2,}/',' ',$s); return $s; }
function valid_money($v){ return preg_match('/^\d{1,6}(\.\d{1,2})?$/',$v); }

if (isset($_POST['submit'])) {
  if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) $errors[] = "Invalid form submission. Refresh and try again.";

  $raw_name  = $_POST['dish_name'] ?? '';
  $raw_price = $_POST['dish_price'] ?? '';
  $raw_desc  = $_POST['dish_description'] ?? '';
  $raw_attrs = $_POST['attributes'] ?? [];

  $name_chk  = trim($raw_name);
  $price_chk = trim($raw_price);
  $desc_chk  = trim($raw_desc);

  if ($name_chk === '') $errors[] = "Dish name is required.";
  if ($price_chk === '') $errors[] = "Price is required.";
  if ($desc_chk === '') $errors[] = "Description is required.";
  if ($name_chk !== '' && mb_strlen($name_chk) > 120) $errors[] = "Dish name must be ≤ 120 characters.";
  if ($desc_chk !== '' && mb_strlen($desc_chk) > 1000) $errors[] = "Description must be ≤ 1000 characters.";
  if ($price_chk !== '' && !valid_money($price_chk)) $errors[] = "Price must be a valid number (up to 2 decimals).";
  if ($price_chk !== '' && (float)$price_chk < 0) $errors[] = "Price cannot be negative.";

  $attrs = [];
  if (is_array($raw_attrs)) foreach ($raw_attrs as $a) if (ctype_digit(strval($a))) $attrs[] = (int)$a;

  if (!$errors) {
    $name  = clean_string($raw_name);
    $desc  = clean_string($raw_desc);
    $price = trim($raw_price);

    $verified = [];
    if (!empty($attrs)) {
      $in = implode(',', array_fill(0, count($attrs), '?'));
      $st = $pdo->prepare("SELECT id FROM attributes WHERE id IN ($in)");
      $st->execute($attrs);
      $verified = array_map(fn($r)=>(int)$r['id'],$st->fetchAll());
    }
    $attrs = $verified;

    try {
      $pdo->beginTransaction();

      // INSERT into menu_items (matches your build.sql)
      $st = $pdo->prepare("INSERT INTO menu_items (name, description, price, is_active) VALUES (?, ?, ?, 1)");
      $st->execute([$name, $desc, (float)$price]);
      $item_id = (int)$pdo->lastInsertId();

      // INSERT attribute links into menu_item_attribute
      if (!empty($attrs)) {
        $st2 = $pdo->prepare("INSERT INTO menu_item_attribute (menu_item_id, attribute_id) VALUES (?, ?)");
        foreach ($attrs as $aid) $st2->execute([$item_id, $aid]);
      }

      $pdo->commit();
      $success = "Dish added successfully!";
      $name = $price = $desc = ''; $attrs = [];
      $_SESSION['csrf'] = bin2hex(random_bytes(16));
    } catch (Throwable $e) {
      $pdo->rollBack();
      $errors[] = "Database error. Please try again.";
    }
  } else {
    $name = $raw_name; $price = $raw_price; $desc = $raw_desc;
  }
}

// Pull attributes using the existing column name `name`
$attr_rows = $pdo->query("SELECT id, name FROM attributes ORDER BY name")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Add Dish (ITP-04)</title>
<style>
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;padding:1rem}
form{max-width:640px;display:grid;gap:.75rem}
label{font-weight:600}
input,textarea,select,button{padding:.6rem;font-size:1rem}
.errors{border:1px solid #e00;background:#fee;padding:.75rem;margin-bottom:1rem}
.success{border:1px solid #0a0;background:#efe;padding:.75rem;margin-bottom:1rem}
</style>
</head><body>
<h1>Add a Dish</h1>

<?php if ($errors): ?><div class="errors"><?php foreach($errors as $e): ?><p><?=htmlspecialchars($e,ENT_QUOTES)?></p><?php endforeach; ?></div><?php endif; ?>
<?php if ($success): ?><div class="success"><?=htmlspecialchars($success,ENT_QUOTES)?></div><?php endif; ?>

<form action="private.php" method="POST" novalidate>
  <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['csrf'],ENT_QUOTES)?>">
  <label>Dish Name</label>
  <input type="text" name="dish_name" maxlength="120" required value="<?=htmlspecialchars($name,ENT_QUOTES)?>">
  <label>Price ($)</label>
  <input type="number" name="dish_price" step="0.01" min="0" max="10000" required value="<?=htmlspecialchars($price,ENT_QUOTES)?>">
  <label>Description</label>
  <textarea name="dish_description" maxlength="1000" required><?=htmlspecialchars($desc,ENT_QUOTES)?></textarea>
  <label>Attributes (Ctrl/Cmd to multi-select)</label>
  <select name="attributes[]" multiple size="6">
    <?php
      $chosen = is_array($attrs) ? $attrs : [];
      foreach($attr_rows as $r){
        $id = (int)$r['id'];
        $txt = htmlspecialchars($r['name'],ENT_QUOTES);
        $sel = in_array($id,$chosen)?'selected':'';
        echo "<option value='$id' $sel>$txt</option>";
      }
    ?>
  </select>
  <button type="submit" name="submit">Add Dish</button>
</form>
</body></html>

