<?php

function h($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}


function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flash_render(): void
{
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="flash ' . h($f[0]) . '">' . h($f[1]) . '</div>';
    }
    unset($_SESSION['flash']);
}


function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['csrf'] ?? '';
    $expected = $_SESSION['csrf'] ?? null;
    if (!is_string($expected) || $expected === '' || !is_string($t) || !hash_equals($expected, $t)) {
        http_response_code(403);
        exit('403: недійсний або відсутній CSRF-токен');
    }
}

function page_header(string $title): void
{
    include __DIR__ . '/header.php';
}

function page_footer(): void
{
    include __DIR__ . '/footer.php';
}


function positive_id($value): int
{
    return is_scalar($value) && ctype_digit((string)$value) && (int)$value > 0
        ? (int)$value : 0;
}

function fetch_rows(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function render_table(array $rows): void
{
    if (!$rows) {
        echo '<p class="empty">Записів не знайдено.</p>';
        return;
    }
    echo '<div class="tablewrap"><table><thead><tr>';
    foreach (array_keys($rows[0]) as $column) echo '<th>' . h($column) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $value) echo '<td>' . ($value === null ? '—' : h($value)) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
