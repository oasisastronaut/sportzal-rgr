<?php
require __DIR__ . '/../src/bootstrap.php';
$user = require_role('client');
$id = (int)$user['id_client'];
$profile = fetch_rows("SELECT CONCAT(last_name,' ',first_name) AS Імя,phone AS Телефон,email AS Email FROM clients WHERE id_client=?",[$id])[0];
$enrollments = fetch_rows("SELECT cl.id_class,cl.name,cl.start_time,e.status,
    (cl.start_time>NOW() AND cl.status='заплановано' AND e.status='записаний') AS cancellable
    FROM enrollments e JOIN classes cl ON cl.id_class=e.id_class WHERE e.id_client=? ORDER BY cl.start_time DESC",[$id]);
page_header('Мій кабінет');
echo '<p>Вітаємо, ' . h($profile['Імя']) . '!</p><a class="btn" href="/schedule.php">Записатися на заняття</a>';
echo '<section class="section"><h2>Мої записи на заняття</h2>';
if (!$enrollments) echo '<p>Записів ще немає.</p>';
else {
    echo '<div class="tablewrap"><table><thead><tr><th>Заняття</th><th>Дата</th><th>Статус</th><th>Дія</th></tr></thead><tbody>';
    foreach ($enrollments as $r) {
        echo '<tr><td>' . h($r['name']) . '</td><td>' . h($r['start_time']) . '</td><td>' . h($r['status']) . '</td><td>';
        if ((int)$r['cancellable']) echo '<form method="post" action="/booking.php">' . csrf_field() . '<input type="hidden" name="class_id" value="' . (int)$r['id_class'] . '"><input type="hidden" name="action" value="cancel"><button class="danger">Скасувати</button></form>';
        else echo '—';
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '</section><section class="section"><h2>Мої абонементи</h2>';
render_table(fetch_rows("SELECT t.name AS Тип,m.start_date AS Початок,m.end_date AS Кінець,m.status AS Статус FROM memberships m JOIN membership_types t ON t.id_type=m.id_type WHERE m.id_client=? ORDER BY m.start_date DESC",[$id]));
echo '</section><section class="section"><h2>Мої відвідування</h2>';
render_table(fetch_rows("SELECT v.visit_datetime AS Дата,v.entry_type AS Тип,cl.name AS Заняття FROM visits v LEFT JOIN classes cl ON cl.id_class=v.id_class WHERE v.id_client=? ORDER BY v.visit_datetime DESC",[$id]));
echo '</section><section class="section"><h2>Мої платежі</h2>';
render_table(fetch_rows("SELECT payment_date AS Дата,amount AS `Сума, грн`,payment_method AS Спосіб,status AS Статус FROM payments WHERE id_client=? ORDER BY payment_date DESC",[$id]));
echo '</section>';
page_footer();
