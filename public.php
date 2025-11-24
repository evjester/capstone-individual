<?php
require __DIR__ . '/includes/db.php';

$items = $pdo->query("
  SELECT
    d.id, d.name, d.price, d.description,
    COALESCE(GROUP_CONCAT(DISTINCT a.attribute_name ORDER BY a.attribute_name SEPARATOR ', '), '') AS attributes
  FROM dishes d
  LEFT JOIN dish_attributes da ON d.id = da.dish_id
  LEFT JOIN attributes a ON a.id = da.attribute_id
  GROUP BY d.id, d.name, d.price, d.description
  ORDER BY d.created_at DESC, d.id DESC
")->fetchAll();

$active = 'public';
$page_title = 'Menu';
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
  <h1 class="mb-3">Menu</h1>

  <?php if (empty($items)): ?>
    <div class="alert alert-info">No dishes yet. Add one on the Private page.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped table-hover">
        <thead class="table-dark">
          <tr>
            <th>Dish</th>
            <th>Price</th>
            <th>Attributes</th>
            <th>Description</th>
            <th>Edit</th>
            <th>Delete</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($items as $it): ?>
          <tr>
            <td><?=htmlspecialchars($it['name'],ENT_QUOTES)?></td>
            <td>$<?=number_format((float)$it['price'],2)?></td>
            <td><?=htmlspecialchars($it['attributes'],ENT_QUOTES)?></td>
            <td><?=htmlspecialchars($it['description'],ENT_QUOTES)?></td>
            <td><a href="edit.php?id=<?=$it['id']?>" class="btn btn-sm btn-primary">Edit</a></td>
            <td><a href="delete.php?id=<?=$it['id']?>" class="btn btn-sm btn-danger">Delete</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>