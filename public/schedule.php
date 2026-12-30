<?php
require __DIR__ . '/../src/bootstrap.php';
$user = current_user();
$rows = fetch_rows("SELECT cl.id_class, cl.name, cl.start_time, cl.duration_minutes, cl.max_participants,
    CONCAT(t.last_name,' ',t.first_name) AS trainer, h.name AS hall,
    (SELECT COUNT(*) FROM enrollments e WHERE e.id_class=cl.id_class AND e.status IN ('записаний','відвідав')) AS booked
    FROM classes cl JOIN trainers t ON t.id_trainer=cl.id_trainer JOIN halls h ON h.id_hall=cl.id_hall
    WHERE cl.status='заплановано' AND cl.start_time>NOW() ORDER BY cl.start_time");
page_header('Розклад майбутніх занять');
if (!$rows) echo '<p>Немає запланованих майбутніх занять.</p>';
else {
    echo '<div class="tablewrap"><table><thead><tr><th>Заняття</th><th>Початок</th><th>Тренер</th><th>Зал</th><th>Вільні місця</th><th>Дія</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $free = max(0, (int)$r['max_participants'] - (int)$r['booked']);
        echo '<tr><td>' . h($r['name']) . '</td><td>' . h($r['start_time']) . ' (' . (int)$r['duration_minutes'] . ' хв)</td><td>' . h($r['trainer']) . '</td><td>' . h($r['hall']) . '</td><td>' . $free . '</td><td>';
        if (($user['role'] ?? '') === 'client' && $free > 0) {
            echo '<form method="post" action="/booking.php">' . csrf_field() . '<input type="hidden" name="class_id" value="' . (int)$r['id_class'] . '"><input type="hidden" name="action" value="book"><button>Записатися</button></form>';
        } elseif (!$user) echo '<a href="/login.php">Увійти для запису</a>';
        else echo '—';
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
}
page_footer();
