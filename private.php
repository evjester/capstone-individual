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
  if ($name_chk !== '' && mb_strlen($name_chk) > 100) $errors[] = "Dish name must be ≤ 100 characters.";
  if ($desc_chk !== '' && mb_strlen($desc_chk) > 1000) $errors[] = "Description must be ≤ 1000 characters.";
  if ($price_chk !== '' && !valid_money($price_chk)) $errors[] = "Price must be a number with up to 2 decimals.";
  if ($price_chk !== '' && (float)$price_chk < 0) $errors[] = "Price cannot be negative.";

  $attrs = [];
  if (is_array($raw_attrs)) foreach ($raw_attrs as $a) if (ctype_digit(strval($a))) $attrs[] = (int)$a;

  if (!$errors) {
    $name = clean_string($raw_name);
    $desc = clean_string($raw_desc);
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

      $st = $pdo->prepare("INSERT INTO dishes (name, price, description) VALUES (?, ?, ?)");
      $st->execute([$name, (float)$price, $desc]);
      $dish_id = (int)$pdo->lastInsertId();

      if (!empty($attrs)) {
        $st2 = $pdo->prepare("INSERT INTO dish_attributes (dish_id, attribute_id) VALUES (?, ?)");
        foreach ($attrs as $aid) $st2->execute([$dish_id, $aid]);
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

$attr_rows = $pdo->query("SELECT id, attribute_name FROM attributes ORDER BY attribute_name")->fetchAll();
$active = 'private';
$page_title = 'Add Dish';
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
  <h1 class="mb-3">Add a Dish</h1>

  <?php if ($errors): ?>
    <div class="alert alert-danger"><?php foreach($errors as $e){ echo "<div>".htmlspecialchars($e,ENT_QUOTES)."</div>"; } ?></div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success"><?=htmlspecialchars($success,ENT_QUOTES)?></div>
  <?php endif; ?>

  <form action="private.php" method="POST" novalidate>
    <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['csrf'],ENT_QUOTES)?>">

    <div class="mb-3">
      <label class="form-label">Dish Name</label>
      <input type="text" class="form-control" name="dish_name" maxlength="100" required value="<?=htmlspecialchars($name,ENT_QUOTES)?>">
    </div>

    <div class="mb-3">
      <label class="form-label">Price ($)</label>
      <input type="number" class="form-control" name="dish_price" step="0.01" min="0" max="10000" required value="<?=htmlspecialchars($price,ENT_QUOTES)?>">
    </div>

    <div class="mb-3">
      <label class="form-label">Description</label>
      <textarea class="form-control" name="dish_description" maxlength="1000" required><?=htmlspecialchars($desc,ENT_QUOTES)?></textarea>
    </div>

    <div class="mb-3">
      <label class="form-label">Attributes (Ctrl/Cmd to multi-select)</label>
      <select class="form-select" name="attributes[]" multiple size="6">
        <?php
          $chosen = is_array($attrs) ? $attrs : [];
          foreach($attr_rows as $r){
            $id = (int)$r['id'];
            $txt = htmlspecialchars($r['attribute_name'],ENT_QUOTES);
            $sel = in_array($id,$chosen)?'selected':'';
            echo "<option value='$id' $sel>$txt</option>";
          }
        ?>
      </select>
    </div>

    <button type="submit" name="submit" class="btn btn-primary">Add Dish</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
