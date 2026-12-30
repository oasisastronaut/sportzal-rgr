<?php
require __DIR__ . '/../src/bootstrap.php';
$user = require_role('client');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
csrf_check();
$classId = positive_id($_POST['class_id'] ?? null);
$action = $_POST['action'] ?? '';
if (!$classId || !in_array($action, ['book','cancel'], true)) { http_response_code(400); exit('Некоректний запит'); }
$clientId = (int)$user['id_client'];
$pdo = db();
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT id_class,max_participants FROM classes WHERE id_class=? AND status='заплановано' AND start_time>NOW() FOR UPDATE");
    $st->execute([$classId]);
    $class = $st->fetch();
    if (!$class) throw new DomainException('Заняття недоступне для запису або скасування.');
    $st = $pdo->prepare("SELECT id_enrollment,status FROM enrollments WHERE id_client=? AND id_class=? FOR UPDATE");
    $st->execute([$clientId,$classId]);
    $existing = $st->fetch();
    if ($action === 'cancel') {
        if (!$existing || $existing['status'] !== 'записаний') throw new DomainException('Активний запис не знайдено.');
        $pdo->prepare("UPDATE enrollments SET status='скасовано' WHERE id_enrollment=?")->execute([$existing['id_enrollment']]);
        $msg = 'Запис скасовано';
    } else {
        if ($existing && $existing['status'] !== 'скасовано') throw new DomainException('Ви вже маєте запис на це заняття.');
        // Locking the class serializes bookings through this endpoint.
        $st = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE id_class=? AND status IN ('записаний','відвідав')");
        $st->execute([$classId]);
        if ((int)$st->fetchColumn() >= (int)$class['max_participants']) throw new DomainException('Вільних місць немає.');
        if ($existing) $pdo->prepare("UPDATE enrollments SET status='записаний',enrollment_date=NOW() WHERE id_enrollment=?")->execute([$existing['id_enrollment']]);
        else $pdo->prepare("INSERT INTO enrollments (id_client,id_class,status) VALUES (?,?,'записаний')")->execute([$clientId,$classId]);
        $msg = 'Ви записані на заняття';
    }
    $pdo->commit();
    flash('ok',$msg);
} catch (DomainException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('err',$ex->getMessage());
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($ex->getMessage());
    flash('err','Не вдалося змінити запис.');
}
redirect('/client.php');
