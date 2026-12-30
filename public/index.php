<?php
require __DIR__ . '/../src/bootstrap.php';
$user = current_user();
if (($user['role'] ?? '') === 'client') redirect('/client.php');
if (($user['role'] ?? '') === 'trainer') redirect('/trainer.php');
if (!$user) {
    page_header('Спортзал');
    echo '<section class="welcome"><h2>Тренування, розклад і абонементи</h2><p>Переглядайте заняття клубу та обирайте абонемент. Зареєструйтеся, щоб записатися на заняття й бачити власну історію.</p><div class="toolbar"><a class="btn" href="/schedule.php">Переглянути розклад</a><a class="btn secondary" href="/pricing.php">Абонементи</a></div></section>';
    page_footer();
    exit;
}
require_role('admin');
page_header('Панель адміністратора');
echo '<p class="muted">Управління спортивним залом</p><div class="cards">';
foreach (entities() as $k => $e) {
    // Table identifiers only come from the trusted entities configuration.
    $st = db()->prepare('SELECT COUNT(*) FROM `' . $e['table'] . '`');
    $st->execute();
    $n = (int)$st->fetchColumn();
    echo '<a class="card" href="/' . h($k) . '/"><span class="num">' . $n . '</span>' . h($e['title']) . '</a>';
}
echo '</div><div class="section"><h2>Звіти та перевірка</h2><div class="toolbar"><a class="btn" href="/reports.php">Аналітика</a><a class="btn secondary" href="/demo_transaction.php">Демонстрація транзакції</a></div></div>';
page_footer();
