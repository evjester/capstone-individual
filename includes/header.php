<?php
  if (!isset($active)) { $active = ''; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($page_title) ? htmlspecialchars($page_title) : 'Website Base' ?></title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Custom CSS -->
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="home.php">My Site</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?php echo ($active==='home')?'active':''; ?>" href="home.php">Home</a></li>
        <li class="nav-item"><a class="nav-link <?php echo ($active==='public')?'active':''; ?>" href="public.php">Public</a></li>
        <li class="nav-item"><a class="nav-link <?php echo ($active==='private')?'active':''; ?>" href="private.php">Private</a></li>
      </ul>
      <button class="btn btn-outline-success" onclick="checkDiscount()">Check Discount</button>
    </div>
  </div>
</nav>

<main class="container py-4">
