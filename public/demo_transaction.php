<?php
require __DIR__ . '/../src/bootstrap.php';
require_role('admin');

// Таблиці, пов'язані з клієнтом: [таблиця, поле, підпис]
$tables = [
    ['visits', 'id_client', 'Відвідування'],
    ['enrollments', 'id_client', 'Записи на заняття'],
    ['payments', 'id_client', 'Платежі'],
    ['memberships', 'id_client', 'Абонементи'],
    ['clients', 'id_client', 'Клієнт'],
];

function related_counts(PDO $pdo, array $tables, int $id): array
{
    $res = [];
    foreach ($tables as $t) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM `' . $t[0] . '` WHERE `' . $t[1] . '` = :id');
        $st->execute([':id' => $id]);
        $res[$t[0]] = (int)$st->fetchColumn();
    }
    return $res;
}

$result = $_SESSION['transaction_demo'] ?? null;
unset($_SESSION['transaction_demo']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = positive_id($_POST['id_client'] ?? null);
    if (!$id) { http_response_code(400); exit('Некоректний клієнт'); }
    $pdo = db();
    $before = related_counts($pdo, $tables, $id);
    $inside = null;
    $error = null;
    try {
        $pdo->beginTransaction();
        foreach ($tables as $t) {
            $pdo->prepare('DELETE FROM `' . $t[0] . '` WHERE `' . $t[1] . '` = :id')->execute([':id' => $id]);
        }
        $inside = related_counts($pdo, $tables, $id);
        // Імітація збою ПІСЛЯ видалення: commit не виконується
        throw new RuntimeException('Імітація збою після видалення всіх пов’язаних записів');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof RuntimeException && !($ex instanceof PDOException)) {
            $error = 'Імітація збою після видалення всіх пов’язаних записів';
        } else {
            error_log($ex->getMessage());
            $error = 'Помилка бази даних';
        }
    }
    $after = related_counts($pdo, $tables, $id);
    $_SESSION['transaction_demo'] = compact('before', 'inside', 'after', 'error');
    redirect('/demo_transaction.php');
}

$clients = db()->query("SELECT id_client, CONCAT(last_name, ' ', first_name) AS name FROM clients ORDER BY last_name")->fetchAll();

page_header('Демонстрація транзакції (rollback)');
echo '<p>Усі записи клієнта (відвідування, записи, платежі, абонементи й сам клієнт) видаляються в одній транзакції, '
   . 'після чого навмисно виникає помилка. Транзакція відкочується, тож дані мають залишитися на місці.</p>';
echo '<form method="post" class="form">' . csrf_field() . '<div class="row"><label for="id_client">Клієнт</label><select id="id_client" name="id_client">';
foreach ($clients as $c) {
    echo '<option value="' . (int)$c['id_client'] . '">' . h($c['name']) . '</option>';
}
echo '</select></div><div class="row"><button type="submit">Видалити з імітацією збою</button></div></form>';

if ($result) {
    echo '<div class="flash err">Помилка: ' . h($result['error']) . ' — виконано rollBack()</div>';
    echo '<table><thead><tr><th>Таблиця</th><th>До видалення</th><th>Усередині транзакції</th><th>Після rollBack</th></tr></thead><tbody>';
    foreach ($tables as $t) {
        echo '<tr><td>' . h($t[2]) . '</td><td>' . $result['before'][$t[0]] . '</td><td>'
           . ($result['inside'][$t[0]] ?? '—') . '</td><td>' . $result['after'][$t[0]] . '</td></tr>';
    }
    echo '</tbody></table>';
}
page_footer();
