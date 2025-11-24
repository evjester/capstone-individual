<?php
require __DIR__ . '/includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$errors = [];
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

// Validate ID from GET
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
  header('Location: public.php');
  exit;
}

// Load existing record to show confirmation
try {
  $stmt = $pdo->prepare("
    SELECT d.id, d.name, d.price, d.description,
           COALESCE(GROUP_CONCAT(DISTINCT a.attribute_name ORDER BY a.attribute_name SEPARATOR ', '), '') AS attributes
    FROM dishes d
    LEFT JOIN dish_attributes da ON d.id = da.dish_id
    LEFT JOIN attributes a ON a.id = da.attribute_id
    WHERE d.id = ?
    GROUP BY d.id, d.name, d.price, d.description
  ");
  $stmt->execute([$id]);
  $dish = $stmt->fetch();
  
  if (!$dish) {
    header('Location: public.php');
    exit;
  }
} catch (Throwable $e) {
  $errors[] = "Database error loading dish.";
  $dish = null;
}

// Handle POST submission (actual delete)
if (isset($_POST['confirm_delete'])) {
  if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    $errors[] = "Invalid form submission. Refresh and try again.";
  }

  if (!$errors && $dish) {
    try {
      $pdo->beginTransaction();

      // Delete related attributes first (foreign key constraint)
      $stmt = $pdo->prepare("DELETE FROM dish_attributes WHERE dish_id = ?");
      $stmt->execute([$id]);

      // Delete the dish
      $stmt = $pdo->prepare("DELETE FROM dishes WHERE id = ?");
      $stmt->execute([$id]);

      $pdo->commit();
      
      // Redirect to public.php after successful deletion
      header('Location: public.php');
      exit;
    } catch (Throwable $e) {
      $pdo->rollBack();
      $errors[] = "Database error. Could not delete dish.";
    }
  }
}

$active = '';
$page_title = 'Delete Dish';
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
  <h1 class="mb-3">Delete Dish</h1>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <?php foreach($errors as $e){ echo "<div>".htmlspecialchars($e,ENT_QUOTES)."</div>"; } ?>
    </div>
  <?php endif; ?>

  <?php if ($dish): ?>
    <div class="alert alert-warning">
      <h5>Are you sure you want to delete this dish?</h5>
      <p class="mb-0">This action cannot be undone.</p>
    </div>

    <div class="card mb-4">
      <div class="card-body">
        <h5 class="card-title"><?= htmlspecialchars($dish['name'], ENT_QUOTES) ?></h5>
        <p class="card-text">
          <strong>Price:</strong> $<?= number_format((float)$dish['price'], 2) ?><br>
          <strong>Attributes:</strong> <?= htmlspecialchars($dish['attributes'] ?: 'None', ENT_QUOTES) ?><br>
          <strong>Description:</strong> <?= htmlspecialchars($dish['description'], ENT_QUOTES) ?>
        </p>
      </div>
    </div>

    <form action="delete.php?id=<?= $id ?>" method="POST">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES) ?>">
      <button type="submit" name="confirm_delete" class="btn btn-danger">Yes, Delete This Dish</button>
      <a href="public.php" class="btn btn-secondary">Cancel</a>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>