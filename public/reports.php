<?php
require __DIR__ . '/../src/bootstrap.php';
require_role('admin');
function valid_date($v): bool
{
    if (!is_string($v)) return false;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}
$bounds = fetch_rows("SELECT MIN(DATE(payment_date)) AS first_date, MAX(DATE(payment_date)) AS last_date FROM payments")[0];
$from = $_GET['from'] ?? ($bounds['first_date'] ?? date('Y-m-01'));
$to = $_GET['to'] ?? max(date('Y-m-d'), $bounds['last_date'] ?? date('Y-m-d'));
if (!valid_date($from) || !valid_date($to) || $from > $to) {
    flash('err','Вкажіть коректний період: дата початку не пізніше завершення.');
    redirect('/reports.php');
}
$params = [$from,$to];
$paid = fetch_rows("SELECT COUNT(*) AS n,COALESCE(SUM(amount),0) AS total FROM payments
    WHERE status='оплачено' AND payment_date>=? AND payment_date<DATE_ADD(?,INTERVAL 1 DAY)",$params)[0];
$visits = fetch_rows("SELECT COUNT(*) AS n FROM visits WHERE visit_datetime>=? AND visit_datetime<DATE_ADD(?,INTERVAL 1 DAY)",$params)[0];
$methods = fetch_rows("SELECT payment_method AS Спосіб, COUNT(*) AS `Кількість оплат`, SUM(amount) AS `Оплачено, грн`
    FROM payments WHERE status='оплачено' AND payment_date>=? AND payment_date<DATE_ADD(?,INTERVAL 1 DAY)
    GROUP BY payment_method ORDER BY SUM(amount) DESC",$params);
$attendance = fetch_rows("SELECT cl.name AS Заняття, DATE_FORMAT(cl.start_time,'%d.%m.%Y %H:%i') AS Початок,
    CONCAT(t.last_name,' ',t.first_name) AS Тренер, h.name AS Зал,cl.max_participants AS Місць,
    COUNT(e.id_enrollment) AS Записів, SUM(CASE WHEN e.status='відвідав' THEN 1 ELSE 0 END) AS Відвідали
    FROM classes cl JOIN trainers t ON t.id_trainer=cl.id_trainer JOIN halls h ON h.id_hall=cl.id_hall
    LEFT JOIN enrollments e ON e.id_class=cl.id_class AND e.status<>'скасовано'
    WHERE cl.start_time>=? AND cl.start_time<DATE_ADD(?,INTERVAL 1 DAY) AND cl.status<>'скасовано'
    GROUP BY cl.id_class,cl.name,cl.start_time,t.last_name,t.first_name,h.name,cl.max_participants
    ORDER BY cl.start_time DESC",$params);
$expiring = fetch_rows("SELECT CONCAT(c.last_name,' ',c.first_name) AS Клієнт, t.name AS Тип, m.end_date AS Закінчення
    FROM memberships m JOIN clients c ON c.id_client=m.id_client JOIN membership_types t ON t.id_type=m.id_type
    WHERE m.status='активний' AND m.end_date>=? AND m.end_date<=? ORDER BY m.end_date", $params);
if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payments-report.csv"');
    $out = fopen('php://output','w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out,['Спосіб','Кількість оплат','Оплачено, грн'],';', '"', '');
    foreach ($methods as $row) fputcsv($out,array_values($row),';','"','');
    fclose($out);
    exit;
}
page_header('Звіти та аналітика');
?>
<form method="get" class="filters">
  <div><label for="from">Період з</label><input type="date" id="from" name="from" value="<?= h($from) ?>" required></div>
  <div><label for="to">до</label><input type="date" id="to" name="to" value="<?= h($to) ?>" required></div>
  <button type="submit">Застосувати</button>
  <a class="btn secondary" href="?<?= h(http_build_query(['from'=>$from,'to'=>$to,'format'=>'csv'])) ?>">Експорт CSV</a>
</form>
<div class="cards metrics">
  <div class="card"><span class="muted">Оплачені надходження</span><span class="num"><?= h(number_format((float)$paid['total'],2,',',' ')) ?> грн</span></div>
  <div class="card"><span class="muted">Успішні платежі</span><span class="num"><?= (int)$paid['n'] ?></span></div>
  <div class="card"><span class="muted">Відвідування</span><span class="num"><?= (int)$visits['n'] ?></span></div>
</div>
<section class="section"><h2>Платежі за способом оплати</h2><?php render_table($methods); ?></section>
<section class="section"><h2>Відвідуваність занять</h2><?php render_table($attendance); ?></section>
<section class="section"><h2>Активні абонементи, які закінчуються у вибраному періоді</h2><?php render_table($expiring); ?></section>
<?php page_footer(); ?>
