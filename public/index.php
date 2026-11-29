<?php
require __DIR__ . '/../src/bootstrap.php';
page_header('Спортзал — панель керування');
echo '<p>CRUD-система над базою даних спортивного залу (лабораторна робота № 4).</p>';
echo '<div class="cards">';
foreach (entities() as $k => $e) {
    $n = (int)db()->query('SELECT COUNT(*) FROM `' . $e['table'] . '`')->fetchColumn();
    echo '<a class="card" href="/' . h($k) . '/"><span class="num">' . $n . '</span>' . h($e['title']) . '</a>';
}
echo '</div>';
page_footer();
