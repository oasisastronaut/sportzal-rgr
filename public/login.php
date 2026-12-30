<?php
require __DIR__ . '/../src/bootstrap.php';
if (current_user()) redirect('/');
$err = '';
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $now = time();
    $attempts = array_values(array_filter($_SESSION['login_attempts'] ?? [], fn($t) => $t > $now - 60));
    if (count($attempts) >= 5) {
        $err = 'Забагато спроб входу. Зачекайте хвилину.';
    } elseif (signin($login, $password)) {
        flash('ok', 'Вхід виконано');
        redirect('/');
    } else {
        $attempts[] = $now;
        $_SESSION['login_attempts'] = $attempts;
        $err = 'Неправильний логін або пароль';
    }
}
page_header('Вхід до системи');
?>
<form class="form auth-form" method="post">
<?= csrf_field() ?>
<?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
<div class="row"><label for="login">Логін</label><input id="login" name="login" value="<?= h($login) ?>" maxlength="40" autocomplete="username" required></div>
<div class="row"><label for="password">Пароль</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
<button type="submit">Увійти</button> <a href="/register.php">Створити обліковий запис</a>
</form>
<?php page_footer(); ?>
