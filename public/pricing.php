<?php
require __DIR__ . '/../src/bootstrap.php';
$rows = fetch_rows("SELECT name AS Назва, duration_days AS Днів, price AS `Ціна, грн`, description AS Опис FROM membership_types WHERE is_active=1 ORDER BY price");
page_header('Абонементи клубу');
render_table($rows);
echo '<p class="muted">Оформлення та оплата абонементів здійснюються в адміністратора клубу.</p>';
page_footer();
