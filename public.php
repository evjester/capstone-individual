<?php
require __DIR__ . '/includes/db.php';

/* Page state for header include */
$active = 'public';
$page_title = 'Jesters — Menu';

/* Locations (optional listing under the page heading) */
$locations = $pdo->query("
  SELECT name, address, city, state, zip, phone
  FROM locations
  ORDER BY id ASC
")->fetchAll();

/* Items + comma-separated attributes */
$items = $pdo->query("
  SELECT
    mi.id, mi.name, mi.price, mi.description,
    COALESCE(GROUP_CONCAT(DISTINCT a.name ORDER BY a.name SEPARATOR ', '), '') AS attributes
  FROM menu_items mi
  LEFT JOIN menu_item_attribute mia ON mi.id = mia.menu_item_id
  LEFT JOIN attributes a ON a.id = mia.attribute_id
  WHERE mi.is_active = 1
  GROUP BY mi.id, mi.name, mi.price, mi.description
  ORDER BY mi.name ASC
")->fetchAll();

/* Bring in the header (opens <html>, <body>, and <main>) */
include __DIR__ . '/includes/header.php';
?>

<h1 class="mb-3">Jesters</h1>

<?php if (!empty($locations)): ?>
  <div class="locs mb-4">
    <?php foreach ($locations as $L): ?>
      <div class="loc p-3 border rounded-3">
        <strong><?= htmlspecialchars($L['name']) ?></strong>
        <div><?= htmlspecialchars($L['address']) ?>, <?= htmlspecialchars($L['city']) ?>, <?= htmlspecialchars($L['state']) ?> <?= htmlspecialchars($L['zip']) ?></div>
        <?php if (!empty($L['phone'])): ?><div>P: <?= htmlspecialchars($L['phone']) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="menu">
  <?php foreach ($items as $it): ?>
    <div class="item pb-3 mb-3 border-bottom">
      <div class="headline d-grid" style="grid-template-columns:1fr max-content;gap:8px;align-items:baseline;">
        <div>
          <span class="name fw-bold"><?= htmlspecialchars($it['name']) ?></span>
          <?php if (!empty($it['attributes'])): ?>
            <span class="tags text-muted ms-2"><?= htmlspecialchars($it['attributes']) ?></span>
          <?php endif; ?>
        </div>
        <div class="price fw-bold">$<?= number_format((float)$it['price'], 2) ?></div>
      </div>
      <?php if (!empty($it['description'])): ?>
        <div class="desc text-muted mt-1"><?= htmlspecialchars($it['description']) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php
/* Close out the page with the footer (closes </main>, scripts, </body></html>) */
include __DIR__ . '/includes/footer.php';
