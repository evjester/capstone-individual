<?php
require __DIR__ . '/includes/db.php';

/* Locations (optional header) */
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
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Jesters — Menu</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { --w: 880px; }
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; margin: 0; color: #111; }
    header, main { max-width: var(--w); margin: 24px auto; padding: 0 16px; }
    h1 { font-size: 1.75rem; margin: 8px 0 16px; }
    .locs { display: grid; gap: 8px; margin: 12px 0 20px; }
    .loc { padding: 10px 12px; border: 1px solid #eee; border-radius: 12px; }
    .loc strong { display: block; margin-bottom: 4px; }
    .menu { display: grid; gap: 14px; }
    .item { padding-bottom: 14px; border-bottom: 1px solid #eee; }
    .headline { display: grid; grid-template-columns: 1fr max-content; gap: 8px; align-items: baseline; }
    .name { font-weight: 700; }
    .tags { font-size: .9rem; color: #666; margin-left: 8px; }
    .price { font-weight: 700; white-space: nowrap; }
    .desc { color: #444; margin-top: 4px; }
    nav a { margin-right: 12px; }
  </style>
</head>
<body>
  <header>
    <nav>
      <a href="home.php">Home</a>
      <a href="public.php"><strong>Public (Menu)</strong></a>
      <a href="private.php">Private</a>
    </nav>

    <h1>Jesters</h1>
    <div class="locs">
      <?php foreach ($locations as $L): ?>
        <div class="loc">
          <strong><?= htmlspecialchars($L['name']) ?></strong>
          <div><?= htmlspecialchars($L['address']) ?>, <?= htmlspecialchars($L['city']) ?>, <?= htmlspecialchars($L['state']) ?> <?= htmlspecialchars($L['zip']) ?></div>
          <?php if (!empty($L['phone'])): ?><div>P: <?= htmlspecialchars($L['phone']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </header>

  <main>
    <div class="menu">
      <?php foreach ($items as $it): ?>
        <div class="item">
          <div class="headline">
            <div>
              <span class="name"><?= htmlspecialchars($it['name']) ?></span>
              <?php if (!empty($it['attributes'])): ?>
                <span class="tags"><?= htmlspecialchars($it['attributes']) ?></span>
              <?php endif; ?>
            </div>
            <div class="price">$<?= number_format((float)$it['price'], 2) ?></div>
          </div>
          <?php if (!empty($it['description'])): ?>
            <div class="desc"><?= htmlspecialchars($it['description']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </main>
</body>
</html>
