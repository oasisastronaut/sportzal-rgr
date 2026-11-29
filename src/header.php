<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> — Спортзал</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<nav class="nav">
  <a href="/">Головна</a>
  <?php foreach (entities() as $k => $e): ?>
    <a href="/<?= h($k) ?>/"><?= h($e['title']) ?></a>
  <?php endforeach; ?>
  <a href="/demo_transaction.php">Транзакція</a>
</nav>
<main>
<?php flash_render(); ?>
<h1><?= h($title) ?></h1>
