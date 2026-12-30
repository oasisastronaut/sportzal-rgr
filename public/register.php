<?php
require __DIR__ . '/../src/bootstrap.php';
if (current_user()) redirect('/');
$fields = ['login'=>'Логін','last_name'=>'Прізвище','first_name'=>'Ім’я','phone'=>'Телефон','email'=>'Email'];
$values = array_fill_keys(array_keys($fields), '');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $k => $label) $values[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
    if (!preg_match('/^[A-Za-z0-9_]{3,40}$/D', $values['login'])) $errors['login'] = '3–40 латинських літер, цифр або _';
    foreach (['last_name','first_name'] as $k) {
        if (!mb_check_encoding($values[$k], 'UTF-8') || !preg_match("/^[\\p{L}][\\p{L}\\p{M} '\\x{2019}\\x{002D}]{0,49}$/uD", $values[$k])) $errors[$k] = 'Введіть коректне ім’я або прізвище (до 50 символів)';
    }
    if (!preg_match('/^\\+?[0-9]{10,15}$/D', $values['phone'])) $errors['phone'] = '10–15 цифр, можна з +';
    if (strlen($values['email']) > 100 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Введіть коректну електронну адресу';
    if (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) $errors['password'] = 'Пароль: від 8 до 72 байтів';
    elseif ($password !== $confirm) $errors['confirm'] = 'Паролі не збігаються';
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO clients (last_name,first_name,phone,email,registration_date,status)
              VALUES (?,?,?,?,CURRENT_DATE,'активний')")->execute([$values['last_name'], $values['first_name'], $values['phone'], $values['email']]);
            $clientId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO web_accounts (login,password_hash,role,id_client) VALUES (?,?,'client',?)")
                ->execute([$values['login'],password_hash($password, PASSWORD_DEFAULT),$clientId]);
            $accountId = (int)$pdo->lastInsertId();
            $pdo->commit();
            set_login($accountId);
            flash('ok', 'Реєстрацію завершено');
            redirect('/client.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ((int)($ex->errorInfo[1] ?? 0) === 1062) {
                // Database constraint handles concurrent registrations; do not disclose internal SQL.
                $errors['_'] = 'Такий логін, телефон або email уже зареєстровано.';
            } else {
                error_log($ex->getMessage());
                $errors['_'] = 'Помилка реєстрації. Спробуйте ще раз.';
            }
        }
    }
}
page_header('Реєстрація клієнта');
?>
<form class="form auth-form" method="post" novalidate>
<?= csrf_field() ?>
<?php if (isset($errors['_'])): ?><div class="flash err"><?= h($errors['_']) ?></div><?php endif; ?>
<?php foreach ($fields as $key=>$label): ?>
<div class="row"><label for="<?= h($key) ?>"><?= h($label) ?> *</label><input id="<?= h($key) ?>" name="<?= h($key) ?>" type="<?= $key === 'email' ? 'email' : 'text' ?>" value="<?= h($values[$key]) ?>" required>
<?php if (isset($errors[$key])): ?><div class="err"><?= h($errors[$key]) ?></div><?php endif; ?></div>
<?php endforeach; ?>
<div class="row"><label for="password">Пароль *</label><input type="password" id="password" name="password" autocomplete="new-password" required><?php if (isset($errors['password'])): ?><div class="err"><?= h($errors['password']) ?></div><?php endif; ?></div>
<div class="row"><label for="confirm">Повторіть пароль *</label><input type="password" id="confirm" name="confirm" autocomplete="new-password" required><?php if (isset($errors['confirm'])): ?><div class="err"><?= h($errors['confirm']) ?></div><?php endif; ?></div>
<button type="submit">Зареєструватися</button>
</form>
<?php page_footer(); ?>
