<?php
require __DIR__ . '/../src/bootstrap.php';
$user = require_role('trainer');
$id = (int)$user['id_trainer'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $enrollmentId = positive_id($_POST['enrollment_id'] ?? null);
    $status = $_POST['status'] ?? '';
    if (!$enrollmentId || !in_array($status,['відвідав','не прийшов'],true)) { http_response_code(400); exit('Некоректні дані'); }
    $st = db()->prepare("UPDATE enrollments e JOIN classes cl ON cl.id_class=e.id_class
        SET e.status=? WHERE e.id_enrollment=? AND cl.id_trainer=? AND cl.start_time<=NOW()
        AND cl.status<>'скасовано' AND e.status='записаний'");
    $st->execute([$status,$enrollmentId,$id]);
    flash($st->rowCount() ? 'ok' : 'err', $st->rowCount() ? 'Відвідування відмічено' : 'Запис недоступний для зміни');
    redirect('/trainer.php');
}
page_header('Мої заняття');
render_table(fetch_rows("SELECT cl.name AS Заняття,cl.start_time AS Початок,h.name AS Зал,cl.status AS Статус FROM classes cl JOIN halls h ON h.id_hall=cl.id_hall WHERE cl.id_trainer=? ORDER BY cl.start_time DESC",[$id]));
echo '<section class="section"><h2>Записані клієнти</h2>';
$rows = fetch_rows("SELECT e.id_enrollment, cl.name,cl.start_time, CONCAT(c.last_name,' ',c.first_name) AS client,e.status,
    (cl.start_time<=NOW() AND cl.status<>'скасовано' AND e.status='записаний') AS can_mark
    FROM enrollments e JOIN classes cl ON cl.id_class=e.id_class JOIN clients c ON c.id_client=e.id_client
    WHERE cl.id_trainer=? ORDER BY cl.start_time DESC,c.last_name",[$id]);
if (!$rows) echo '<p>Записів немає.</p>';
else {
    echo '<div class="tablewrap"><table><thead><tr><th>Заняття</th><th>Початок</th><th>Клієнт</th><th>Статус</th><th>Дія</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td>' . h($r['name']) . '</td><td>' . h($r['start_time']) . '</td><td>' . h($r['client']) . '</td><td>' . h($r['status']) . '</td><td>';
        if ((int)$r['can_mark']) echo '<form method="post">' . csrf_field() . '<input type="hidden" name="enrollment_id" value="' . (int)$r['id_enrollment'] . '"><button name="status" value="відвідав">Був</button> <button name="status" value="не прийшов" class="btn secondary">Не був</button></form>';
        else echo '—';
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '</section>';
page_footer();
