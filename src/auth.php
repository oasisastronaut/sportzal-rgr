<?php
function current_user(): ?array
{
    static $loaded = false, $user = null;
    if ($loaded) return $user;
    $loaded = true;
    $id = positive_id($_SESSION['account_id'] ?? null);
    if (!$id) return null;
    $st = db()->prepare("SELECT a.id_account, a.login, a.role, a.id_client, a.id_trainer,
        c.status AS client_status, t.is_active AS trainer_active
        FROM web_accounts a LEFT JOIN clients c ON c.id_client=a.id_client
        LEFT JOIN trainers t ON t.id_trainer=a.id_trainer WHERE a.id_account=?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row || ($row['role'] === 'client' && $row['client_status'] !== 'активний')
        || ($row['role'] === 'trainer' && (int)$row['trainer_active'] !== 1)) {
        unset($_SESSION['account_id']);
        return null;
    }
    return $user = $row;
}

function require_role(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        flash('err', 'Увійдіть до системи');
        redirect('/login.php');
    }
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        page_header('403 — доступ заборонено');
        echo '<p>Ваша роль не має доступу до цієї операції.</p>';
        page_footer();
        exit;
    }
    return $user;
}

function set_login(int $id): void
{
    session_regenerate_id(true);
    $_SESSION = ['account_id' => $id];
}

function signin(string $login, string $password): bool
{
    if (!preg_match('/^[A-Za-z0-9_]{3,40}$/D', $login) || strlen($password) > 72 || strpos($password, "\0") !== false) return false;
    $st = db()->prepare("SELECT a.id_account, a.password_hash, a.role,
        c.status AS client_status, t.is_active AS trainer_active
        FROM web_accounts a LEFT JOIN clients c ON c.id_client=a.id_client
        LEFT JOIN trainers t ON t.id_trainer=a.id_trainer WHERE a.login=?");
    $st->execute([$login]);
    $row = $st->fetch();
    // Fixed valid bcrypt hash for comparable password verification on an unknown login.
    $hash = $row['password_hash'] ?? '$2y$12$XExfWbkIk5yItV618LaLXOkisz2UKIsYSLZ8quN0dU/4G4YtZJXQK';
    if (!password_verify($password, $hash) || !$row
        || ($row['role'] === 'client' && $row['client_status'] !== 'активний')
        || ($row['role'] === 'trainer' && (int)$row['trainer_active'] !== 1)) return false;
    set_login((int)$row['id_account']);
    return true;
}

function role_name(string $role): string
{
    return ['admin'=>'Адміністратор', 'client'=>'Клієнт', 'trainer'=>'Тренер'][$role] ?? 'Гість';
}
