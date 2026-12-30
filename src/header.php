<?php $user = current_user(); ?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> — Спортзал</title>
<link rel="stylesheet" href="/style.css">
<script src="/app.js" defer></script>
</head>
<body>
<header class="site-header">
  <div class="topbar">
    <a href="/" class="brand"><span class="brand-mark">S</span> Спортзал</a>
    <div class="account">
      <?php if ($user): ?>
        <span><?= h($user['login']) ?> · <?= h(role_name($user['role'])) ?></span>
        <form method="post" action="/logout.php"><?= csrf_field() ?><button class="btn ghost" type="submit">Вийти</button></form>
      <?php else: ?>
        <a class="btn ghost" href="/login.php">Увійти</a><a class="btn" href="/register.php">Реєстрація</a>
      <?php endif; ?>
    </div>
  </div>
  <nav class="nav" aria-label="Основна навігація">
    <a href="/">Головна</a>
    <a href="/schedule.php">Розклад</a>
    <a href="/pricing.php">Абонементи клубу</a>
    <?php if (($user['role'] ?? '') === 'admin'): ?>
      <?php foreach (entities() as $k => $e): ?>
        <a href="/<?= h($k) ?>/"><?= h($e['title']) ?></a>
      <?php endforeach; ?>
      <a href="/reports.php">Аналітика</a>
      <a href="/demo_transaction.php">Транзакція</a>
    <?php elseif (($user['role'] ?? '') === 'client'): ?>
      <a href="/client.php">Мій кабінет</a>
    <?php elseif (($user['role'] ?? '') === 'trainer'): ?>
      <a href="/trainer.php">Мої заняття</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php flash_render(); ?>
<h1><?= h($title) ?></h1>
