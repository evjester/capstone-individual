<?php
// includes/db.php
$DB_HOST = 'db.luddy.indiana.edu';
$DB_NAME = 'i494f25_evjester';
$DB_USER = 'i494f25_evjester';
$DB_PASS = 'neddy3344plumy';

try {
  $pdo = new PDO(
    "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
    $DB_USER,
    $DB_PASS,
    [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
  );
} catch (PDOException $e) {
  http_response_code(500);
  echo "Database connection failed.";
  exit;
}
