<?php

function entities(): array
{
    static $all = null;
    if ($all === null) {
        $all = require __DIR__ . '/entities.php';
    }
    return $all;
}

function entity(string $key): array
{
    $all = entities();
    if (!isset($all[$key])) {
        http_response_code(404);
        exit('Невідомий розділ');
    }
    return $all[$key] + ['key' => $key];
}


function default_values(array $e): array
{
    $v = [];
    foreach ($e['fields'] as $n => $f) {
        $d = $f['default'] ?? '';
        if ($d === 'today') {
            $d = date('Y-m-d');
        } elseif ($d === 'now') {
            $d = date('Y-m-d H:i');
        }
        $v[$n] = $d;
    }
    return $v;
}

function read_input(array $e): array
{
    $d = [];
    foreach ($e['fields'] as $n => $f) {
        $t = $f['type'];
        if ($t === 'bool') {
            $d[$n] = isset($_POST[$n]) ? '1' : '0';
            continue;
        }
        $v = (isset($_POST[$n]) && is_string($_POST[$n])) ? trim($_POST[$n]) : '';
        if ($t === 'datetime') {
            $v = str_replace('T', ' ', $v);
        }
        if ($t === 'decimal') {
            $v = str_replace(',', '.', $v);
        }
        $d[$n] = $v;
    }
    return $d;
}

function fk_exists(array $f, int $id): bool
{
    $st = db()->prepare("SELECT COUNT(*) FROM {$f['ref_from']} WHERE {$f['ref_id']} = :v");
    $st->execute([':v' => $id]);
    return (int)$st->fetchColumn() > 0;
}

function validate(array $e, array &$d): array
{
    $err = [];
    foreach ($e['fields'] as $n => $f) {
        $t = $f['type'];
        if ($t === 'bool') {
            continue;
        }
        $label = $f['label'];
        $v = $d[$n];
        if ($v === '' || $v === null) {
            if (!empty($f['required'])) {
                $err[$n] = "Поле «{$label}» обов’язкове";
            }
            $d[$n] = null;
            continue;
        }
        switch ($t) {
            case 'text':
            case 'textarea':
            case 'email':
                if (!mb_check_encoding($v, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $v)) {
                    $err[$n] = 'Некоректні символи';
                } elseif (mb_strlen($v) > ($f['max'] ?? 255)) {
                    $err[$n] = "Поле «{$label}»: максимум " . ($f['max'] ?? 255) . ' символів';
                } elseif ($t === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    $err[$n] = 'Некоректний формат email';
                } elseif (isset($f['pattern']) && !preg_match($f['pattern'], $v)) {
                    $err[$n] = $f['hint'] ?? "Некоректний формат поля «{$label}»";
                }
                break;
            case 'int':
                if (!preg_match('/^-?\d+$/', $v)) {
                    $err[$n] = "Поле «{$label}» має бути цілим числом";
                } else {
                    $d[$n] = (int)$v;
                    if ($d[$n] < ($f['min'] ?? PHP_INT_MIN) || $d[$n] > ($f['max_value'] ?? PHP_INT_MAX)) {
                        $err[$n] = "Поле «{$label}»: значення поза допустимим діапазоном";
                    }
                }
                break;
            case 'decimal':
                if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $v)) {
                    $err[$n] = "Поле «{$label}»: число з не більш як 2 знаками після коми";
                } elseif ((float)$v < ($f['min'] ?? 0)) {
                    $err[$n] = "Поле «{$label}» має бути більшим за нуль";
                }
                break;
            case 'date':
                $dt = DateTime::createFromFormat('Y-m-d', $v);
                if (!$dt || $dt->format('Y-m-d') !== $v) {
                    $err[$n] = "Поле «{$label}»: некоректна дата";
                }
                break;
            case 'datetime':
                $dt = DateTime::createFromFormat('Y-m-d H:i', $v) ?: DateTime::createFromFormat('Y-m-d H:i:s', $v);
                if (!$dt || !in_array($v, [$dt->format('Y-m-d H:i'), $dt->format('Y-m-d H:i:s')], true)) {
                    $err[$n] = "Поле «{$label}»: некоректні дата й час";
                } else {
                    $d[$n] = $dt->format('Y-m-d H:i:s');
                }
                break;
            case 'select':
                if (!in_array($v, $f['options'], true)) {
                    $err[$n] = "Поле «{$label}»: недопустиме значення";
                }
                break;
            case 'fk':
                if (!ctype_digit($v) || !fk_exists($f, (int)$v)) {
                    $err[$n] = "Поле «{$label}»: вибраного запису не існує";
                } else {
                    $d[$n] = (int)$v;
                }
                break;
        }
    }
    if (!$err && isset($e['validate'])) {
        $err = ($e['validate'])($d);
    }
    return $err;
}

function save(array $e, array $d, ?int $id): void
{
    $cols = array_keys($e['fields']);
    $params = [];
    foreach ($cols as $c) {
        $params[':' . $c] = $d[$c];
    }
    if ($id === null) {
        $sql = 'INSERT INTO `' . $e['table'] . '` (`' . implode('`, `', $cols) . '`) VALUES ('
            . implode(', ', array_keys($params)) . ')';
    } else {
        $set = implode(', ', array_map(fn($c) => "`$c` = :$c", $cols));
        $sql = 'UPDATE `' . $e['table'] . '` SET ' . $set . ' WHERE `' . $e['pk'] . '` = :row_id';
        $params[':row_id'] = $id;
    }
    db()->prepare($sql)->execute($params);
}

function db_errors(PDOException $ex, array $e): array
{
    $code = (int)($ex->errorInfo[1] ?? 0);
    $msg = (string)($ex->errorInfo[2] ?? '');
    if ($code === 1062) {
        if (preg_match("/for key '(?:[^'.]*\.)?([^']+)'/", $msg, $m) && isset($e['fields'][$m[1]])) {
            return [$m[1] => 'Таке значення вже існує'];
        }
        return ['_' => 'Такий запис уже існує (дублікат унікального значення)'];
    }
    if ($code === 1452) {
        return ['_' => 'Вибраний пов’язаний запис не існує'];
    }
    if ($code === 3819) {
        return ['_' => 'Значення порушують обмеження бази даних (CHECK)'];
    }
    error_log($ex->getMessage());
    return ['_' => 'Помилка бази даних. Спробуйте ще раз'];
}

function render_form(array $e, array $vals, array $errors, string $submit): void
{
    echo '<form method="post" class="form" novalidate>';
    echo csrf_field();
    if (!empty($errors['_'])) {
        echo '<div class="flash err">' . h($errors['_']) . '</div>';
    }
    foreach ($e['fields'] as $n => $f) {
        $t = $f['type'];
        $v = $vals[$n] ?? '';
        $id = 'f_' . $n;
        echo '<div class="row"><label for="' . h($id) . '">' . h($f['label']) . (!empty($f['required']) ? ' *' : '') . '</label>';
        if ($t === 'textarea') {
            echo '<textarea id="' . h($id) . '" name="' . h($n) . '" rows="3">' . h($v) . '</textarea>';
        } elseif ($t === 'bool') {
            $checked = in_array($v, [1, '1', true], true) ? ' checked' : '';
            echo '<input type="checkbox" id="' . h($id) . '" name="' . h($n) . '" value="1"' . $checked . '>';
        } elseif ($t === 'select') {
            echo '<select id="' . h($id) . '" name="' . h($n) . '">';
            foreach ($f['options'] as $o) {
                $sel = ((string)$v === (string)$o) ? ' selected' : '';
                echo '<option value="' . h($o) . '"' . $sel . '>' . h($o) . '</option>';
            }
            echo '</select>';
        } elseif ($t === 'fk') {
            $rows = db()->query("SELECT {$f['ref_id']} AS v, {$f['ref_label']} AS l FROM {$f['ref_from']} ORDER BY l")->fetchAll();
            echo '<select id="' . h($id) . '" name="' . h($n) . '">';
            echo '<option value="">— не вибрано —</option>';
            foreach ($rows as $r) {
                $sel = ((string)$v === (string)$r['v']) ? ' selected' : '';
                echo '<option value="' . h($r['v']) . '"' . $sel . '>' . h($r['l']) . '</option>';
            }
            echo '</select>';
        } else {
            $type = ['text' => 'text', 'email' => 'text', 'date' => 'date', 'datetime' => 'datetime-local',
                'int' => 'number', 'decimal' => 'text'][$t];
            if ($t === 'datetime' && $v !== '' && $v !== null) {
                $v = str_replace(' ', 'T', substr((string)$v, 0, 16));
            }
            echo '<input type="' . $type . '" id="' . h($id) . '" name="' . h($n) . '" value="' . h($v) . '"'
                . (isset($f['max']) && in_array($t, ['text', 'email'], true) ? ' maxlength="' . (int)$f['max'] . '"' : '')
                . '>';
        }
        if (!empty($errors[$n])) {
            echo '<div class="err">' . h($errors[$n]) . '</div>';
        }
        echo '</div>';
    }
    echo '<div class="row"><button type="submit">' . h($submit) . '</button> <a class="btn secondary" href="/' . h($e['key']) . '/">Скасувати</a></div>';
    echo '</form>';
}


function crud_index(string $key): void
{
    require_role('admin');
    $e = entity($key);
    $L = $e['list'];
    $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $page = max(1, positive_id($_GET['page'] ?? 1));
    if (!mb_check_encoding($q, 'UTF-8') || mb_strlen($q) > 100) {
        flash('err', 'Пошуковий запит має містити не більше 100 символів');
        redirect('/' . $key . '/');
    }
    $per = 10;

    $where = '';
    $params = [];
    if ($q !== '') {
        $parts = [];
        foreach ($L['search'] as $i => $col) {
            $parts[] = "$col LIKE :q$i";
            $params[":q$i"] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $where = ' WHERE (' . implode(' OR ', $parts) . ')';
    }

    $cnt = db()->prepare("SELECT COUNT(*) FROM {$L['from']}$where");
    $cnt->execute($params);
    $total = (int)$cnt->fetchColumn();
    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per;

    $st = db()->prepare("SELECT {$L['select']} FROM {$L['from']}$where ORDER BY {$L['order']} LIMIT :lim OFFSET :off");
    foreach ($params as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->bindValue(':lim', $per, PDO::PARAM_INT);
    $st->bindValue(':off', $offset, PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll();

    page_header($e['title']);
    echo '<div class="toolbar"><a class="btn" href="/' . h($key) . '/create.php">+ Додати</a>';
    echo '<form method="get" class="search"><input type="text" name="q" value="' . h($q) . '" placeholder="Пошук…" maxlength="100">';
    echo '<button type="submit">Знайти</button>';
    if ($q !== '') {
        echo ' <a class="btn secondary" href="/' . h($key) . '/">Скинути</a>';
    }
    echo '</form></div>';

    if (!$rows) {
        echo '<p>Записів не знайдено.</p>';
    } else {
        echo '<div class="tablewrap"><table><thead><tr>';
        foreach (array_keys($rows[0]) as $col) {
            if ($col !== 'id') {
                echo '<th>' . h($col) . '</th>';
            }
        }
        echo '<th>Дії</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr>';
            foreach ($r as $col => $val) {
                if ($col !== 'id') {
                    echo '<td>' . ($val === null ? '—' : h($val)) . '</td>';
                }
            }
            echo '<td class="actions"><a href="/' . h($key) . '/edit.php?id=' . (int)$r['id'] . '">Змінити</a> ';
            echo '<form method="post" action="/' . h($key) . '/delete.php" data-confirm="Видалити запис?">';
            echo csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '">';
            echo '<button type="submit" class="danger">Видалити</button></form></td></tr>';
        }
        echo '</tbody></table></div>';
    }

    echo '<div class="pager">Усього: ' . $total . ' · Сторінка ' . $page . ' з ' . $pages . ' ';
    if ($page > 1) {
        echo '<a href="?' . h(http_build_query(['q' => $q, 'page' => $page - 1])) . '">← Назад</a> ';
    }
    if ($page < $pages) {
        echo '<a href="?' . h(http_build_query(['q' => $q, 'page' => $page + 1])) . '">Далі →</a>';
    }
    echo '</div>';
    page_footer();
}


function crud_create(string $key): void
{
    require_role('admin');
    $e = entity($key);
    $vals = default_values($e);
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $vals = read_input($e);
        $d = $vals;
        $errors = validate($e, $d);
        if (!$errors) {
            try {
                save($e, $d, null);
                flash('ok', 'Запис створено');
                redirect('/' . $key . '/');
            } catch (PDOException $ex) {
                $errors = db_errors($ex, $e);
            }
        }
    }
    page_header('Новий запис — ' . $e['title']);
    render_form($e, $vals, $errors, 'Створити');
    page_footer();
}


function crud_edit(string $key): void
{
    require_role('admin');
    $e = entity($key);
    $id = (isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id'])) ? (int)$_GET['id'] : 0;

    $cols = '`' . implode('`, `', array_keys($e['fields'])) . '`';
    $st = db()->prepare("SELECT $cols FROM `{$e['table']}` WHERE `{$e['pk']}` = :id");
    $st->execute([':id' => $id]);
    $row = $st->fetch();
    if (!$row) {
        http_response_code(404);
        page_header('404 — запис не знайдено');
        echo '<p>Запису з таким номером не існує.</p><p><a href="/' . h($key) . '/">← До списку</a></p>';
        page_footer();
        return;
    }

    $vals = $row;
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $vals = read_input($e);
        $d = $vals;
        $errors = validate($e, $d);
        if (!$errors) {
            try {
                save($e, $d, $id);
                flash('ok', 'Зміни збережено');
                redirect('/' . $key . '/');
            } catch (PDOException $ex) {
                $errors = db_errors($ex, $e);
            }
        }
    }
    page_header('Редагування запису №' . $id . ' — ' . $e['title']);
    render_form($e, $vals, $errors, 'Зберегти');
    page_footer();
}


function crud_delete(string $key): void
{
    require_role('admin');
    $e = entity($key);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('405: видалення дозволене лише методом POST');
    }
    csrf_check();
    $id = positive_id($_POST['id'] ?? null);
    if (!$id) { http_response_code(400); exit('Некоректний ідентифікатор'); }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        foreach ($e['cascade'] ?? [] as $c) {
            $pdo->prepare('DELETE FROM `' . $c[0] . '` WHERE `' . $c[1] . '` = :id')->execute([':id' => $id]);
        }
        $st = $pdo->prepare('DELETE FROM `' . $e['table'] . '` WHERE `' . $e['pk'] . '` = :id');
        $st->execute([':id' => $id]);
        if ($st->rowCount() === 0) {
            $pdo->rollBack();
            flash('err', 'Запис не знайдено');
        } else {
            $pdo->commit();
            flash('ok', 'Запис видалено' . (!empty($e['cascade']) ? ' разом із пов’язаними записами' : ''));
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int)($ex->errorInfo[1] ?? 0) === 1451) {
            flash('err', 'Неможливо видалити: на цей запис посилаються інші записи. Спочатку видаліть пов’язані дані.');
        } else {
            error_log($ex->getMessage());
            flash('err', 'Помилка бази даних під час видалення');
        }
    }
    redirect('/' . $key . '/');
}
