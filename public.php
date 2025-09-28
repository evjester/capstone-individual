<?php $active = 'public'; include 'includes/header.php'; ?>

<h1 class="mb-4">Menu (Public)</h1>

<!-- 4 x 5 grid: 4 columns (headers) x 5 rows (1 header row + 4 data rows) -->
<section aria-labelledby="menu-heading" class="mb-5">
  <h2 id="menu-heading" class="h4 mb-3">Today’s Dishes</h2>

  <!-- Header row -->
  <div class="row fw-semibold border-bottom py-2 bg-light">
    <div class="col-12 col-md-3">Dish Name</div>
    <div class="col-12 col-md-2">Dish Price</div>
    <div class="col-12 col-md-2">Dish Category</div>
    <div class="col-12 col-md-5">Dish Description</div>
  </div>

  <!-- Data rows (fake info) -->
  <div class="row py-2 border-bottom align-items-center">
    <div class="col-12 col-md-3">Classic Burger</div>
    <div class="col-12 col-md-2">$10.00</div>
    <div class="col-12 col-md-2">Main</div>
    <div class="col-12 col-md-5">Grilled beef patty, cheddar, lettuce, tomato, brioche bun.</div>
  </div>

  <div class="row py-2 border-bottom align-items-center">
    <div class="col-12 col-md-3">Margherita Pizza</div>
    <div class="col-12 col-md-2">$12.50</div>
    <div class="col-12 col-md-2">Main</div>
    <div class="col-12 col-md-5">Tomato sauce, fresh mozzarella, basil, olive oil.</div>
  </div>

  <div class="row py-2 border-bottom align-items-center">
    <div class="col-12 col-md-3">Caesar Salad</div>
    <div class="col-12 col-md-2">$8.50</div>
    <div class="col-12 col-md-2">Appetizer</div>
    <div class="col-12 col-md-5">Romaine, parmesan, croutons, house dressing.</div>
  </div>

  <div class="row py-2 border-bottom align-items-center">
    <div class="col-12 col-md-3">Chocolate Mousse</div>
    <div class="col-12 col-md-2">$6.00</div>
    <div class="col-12 col-md-2">Dessert</div>
    <div class="col-12 col-md-5">Rich chocolate mousse with whipped cream.</div>
  </div>
</section>

<!-- Photo grid (uses images placed in /img) -->
<section aria-labelledby="photos-heading">
  <h2 id="photos-heading" class="h4 mb-3">Gallery</h2>
  <div class="row g-3">
    <div class="col-6 col-md-3">
      <img src="img/burger.jpg" class="img-fluid rounded shadow-sm" alt="Classic burger with cheese">
    </div>
    <div class="col-6 col-md-3">
      <img src="img/pizza.jpg" class="img-fluid rounded shadow-sm" alt="Margherita pizza with basil">
    </div>
    <div class="col-6 col-md-3">
      <img src="img/salad.jpg" class="img-fluid rounded shadow-sm" alt="Caesar salad with croutons">
    </div>
    <div class="col-6 col-md-3">
      <img src="img/dessert.jpg" class="img-fluid rounded shadow-sm" alt="Chocolate mousse in a glass">
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
