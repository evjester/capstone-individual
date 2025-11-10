<?php
require __DIR__ . '/includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$errors = [];
$success = null;
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$field_errors = [];

function clean_string($s){
  $s = trim($s);
  $s = preg_replace('/[^\P{C}\t\n\r]/u','',$s);
  $s = strip_tags($s);
  $s = preg_replace('/\s{2,}/',' ',$s);
  return $s;
}
function valid_money($v){ return preg_match('/^\d{1,6}(\.\d{1,2})?$/',$v); }

// Validate ID from GET
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
  header('Location: public.php');
  exit;
}

// Load existing record
try {
  $stmt = $pdo->prepare("
    SELECT id, name, price, description
    FROM dishes
    WHERE id = ?
  ");
  $stmt->execute([$id]);
  $dish = $stmt->fetch();
  
  if (!$dish) {
    header('Location: public.php');
    exit;
  }
  
  // Load current attributes
  $stmt = $pdo->prepare("
    SELECT attribute_id
    FROM dish_attributes
    WHERE dish_id = ?
  ");
  $stmt->execute([$id]);
  $current_attrs = array_map(fn($r) => (int)$r['attribute_id'], $stmt->fetchAll());
  
} catch (Throwable $e) {
  header('Location: public.php');
  exit;
}

// Pre-populate form variables
$name = $dish['name'];
$price = $dish['price'];
$desc = $dish['description'];
$attrs = $current_attrs;

// Handle POST submission
if (isset($_POST['submit'])) {
  if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    $errors[] = "Invalid form submission. Refresh and try again.";
  }

  $raw_name  = $_POST['dish_name'] ?? '';
  $raw_price = $_POST['dish_price'] ?? '';
  $raw_desc  = $_POST['dish_description'] ?? '';
  $raw_attrs = $_POST['attributes'] ?? [];

  $name_chk  = trim($raw_name);
  $price_chk = trim($raw_price);
  $desc_chk  = trim($raw_desc);

  if ($name_chk === '') { $errors[] = "Dish name is required."; $field_errors['name'] = true; }
  if ($price_chk === '') { $errors[] = "Price is required."; $field_errors['price'] = true; }
  if ($desc_chk === '') { $errors[] = "Description is required."; $field_errors['description'] = true; }
  if ($name_chk !== '' && mb_strlen($name_chk) > 100) { $errors[] = "Dish name must be ≤ 100 characters."; $field_errors['name'] = true; }
  if ($desc_chk !== '' && mb_strlen($desc_chk) > 1000) { $errors[] = "Description must be ≤ 1000 characters."; $field_errors['description'] = true; }
  if ($price_chk !== '' && !valid_money($price_chk)) { $errors[] = "Price must be a number with up to 2 decimals."; $field_errors['price'] = true; }
  if ($price_chk !== '' && (float)$price_chk <= 0) { $errors[] = "Price must be greater than zero."; $field_errors['price'] = true; }

  $attrs = [];
  if (is_array($raw_attrs)) {
    foreach ($raw_attrs as $a) {
      if (ctype_digit(strval($a))) $attrs[] = (int)$a;
    }
  }

  if (!$errors) {
    $name = clean_string($raw_name);
    $desc = clean_string($raw_desc);
    $price = trim($raw_price);

    $verified = [];
    if (!empty($attrs)) {
      $in = implode(',', array_fill(0, count($attrs), '?'));
      $st = $pdo->prepare("SELECT id FROM attributes WHERE id IN ($in)");
      $st->execute($attrs);
      $verified = array_map(fn($r)=>(int)$r['id'], $st->fetchAll());
    }
    $attrs = $verified;

    try {
      $pdo->beginTransaction();

      $st = $pdo->prepare("UPDATE dishes SET name = ?, price = ?, description = ? WHERE id = ?");
      $st->execute([$name, (float)$price, $desc, $id]);

      // Delete existing attributes and re-insert
      $st2 = $pdo->prepare("DELETE FROM dish_attributes WHERE dish_id = ?");
      $st2->execute([$id]);

      if (!empty($attrs)) {
        $st3 = $pdo->prepare("INSERT INTO dish_attributes (dish_id, attribute_id) VALUES (?, ?)");
        foreach ($attrs as $aid) {
          $st3->execute([$id, $aid]);
        }
      }

      $pdo->commit();
      header('Location: public.php');
      exit;
    } catch (Throwable $e) {
      $pdo->rollBack();
      $errors[] = "Database error. Please try again.";
    }
  } else {
    $name = $raw_name;
    $price = $raw_price;
    $desc = $raw_desc;
  }
}

$attr_rows = $pdo->query("SELECT id, attribute_name FROM attributes ORDER BY attribute_name")->fetchAll();
$active = '';
$page_title = 'Edit Dish';
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
  <h1 class="mb-3">Edit Dish</h1>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <?php foreach($errors as $e){ echo "<div>".htmlspecialchars($e,ENT_QUOTES)."</div>"; } ?>
    </div>
  <?php endif; ?>

  <form action="edit.php?id=<?= $id ?>" method="POST" novalidate>
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'],ENT_QUOTES) ?>">

    <div class="mb-3">
      <label class="form-label">Dish Name</label>
      <input type="text"
             class="form-control <?= isset($field_errors['name']) ? 'is-invalid' : '' ?>"
             name="dish_name"
             maxlength="100"
             required
             value="<?= htmlspecialchars($name,ENT_QUOTES) ?>">
    </div>

    <div class="mb-3">
      <label class="form-label">Price ($)</label>
      <input type="number"
             class="form-control <?= isset($field_errors['price']) ? 'is-invalid' : '' ?>"
             name="dish_price"
             step="0.01"
             min="0.01"
             max="10000"
             required
             value="<?= htmlspecialchars($price,ENT_QUOTES) ?>">
    </div>

    <div class="mb-3">
      <label class="form-label">Description</label>
      <textarea class="form-control <?= isset($field_errors['description']) ? 'is-invalid' : '' ?>"
                name="dish_description"
                maxlength="1000"
                required><?= htmlspecialchars($desc,ENT_QUOTES) ?></textarea>
    </div>

    <div class="mb-3">
      <label class="form-label">Attributes (Ctrl/Cmd to multi-select)</label>
      <select class="form-select" name="attributes[]" multiple size="6">
        <?php
          $chosen = is_array($attrs) ? $attrs : [];
          foreach($attr_rows as $r){
            $id_attr = (int)$r['id'];
            $txt = htmlspecialchars($r['attribute_name'],ENT_QUOTES);
            $sel = in_array($id_attr,$chosen) ? 'selected' : '';
            echo "<option value='$id_attr' $sel>$txt</option>";
          }
        ?>
      </select>
    </div>

    <button type="submit" name="submit" class="btn btn-primary">Update Dish</button>
    <a href="public.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
