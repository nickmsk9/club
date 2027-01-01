<?php
if (!defined('ADMIN_FILE')) {
    die('Illegal File Access');
}

function databaseMaintenanceQuery($mysqli, string $sql): mysqli_result
{
    $result = $mysqli->query($sql);
    if ($result === false) {
        throw new RuntimeException($mysqli->error);
    }
    return $result;
}

function StatusDB(): void
{
    global $admin_file, $mysql_db, $mysqli;

    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $quote = static fn(string $name): string => '`' . str_replace('`', '``', $name) . '`';
    $schema = $quote($mysql_db);
    try {
        $result = databaseMaintenanceQuery($mysqli, "SHOW TABLE STATUS FROM $schema");
        $tables = [];
        while ($row = $result->fetch_assoc()) {
            if ($row['Engine'] !== null) {
                $tables[$row['Name']] = $row['Engine'];
            }
        }
        $result->free();
    } catch (RuntimeException $error) {
        echo '<p>Не удалось загрузить список таблиц. ' . $escape($error->getMessage()) . '</p>';
        return;
    }

    $_SESSION['db_maintenance_token'] ??= bin2hex(random_bytes(32));
    echo '<form method="post" action="' . $escape($admin_file) . '.php">'
        . '<input type="hidden" name="op" value="StatusDB">'
        . '<input type="hidden" name="db_token" value="' . $escape($_SESSION['db_maintenance_token']) . '">'
        . '<p><label>Таблицы <select name="datatable[]" size="10" multiple>';
    foreach ($tables as $name => $engine) {
        echo '<option value="' . $escape((string)$name) . '" selected>'
            . $escape("$name ($engine)") . '</option>';
    }
    echo '</select></label></p>'
        . '<p><label><input type="radio" name="type" value="Optimize" checked> Оптимизация</label> '
        . '<label><input type="radio" name="type" value="Repair"> Проверка и ремонт</label></p>'
        . '<p>Оптимизация может заблокировать таблицы на время выполнения. '
        . 'Для InnoDB в режиме ремонта выполняется проверка.</p>'
        . '<button type="submit">Выполнить действие</button></form>';

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $token = $_POST['db_token'] ?? '';
    $type = $_POST['type'] ?? '';
    $selected = $_POST['datatable'] ?? [];
    if (!is_string($token) || !hash_equals($_SESSION['db_maintenance_token'], $token)) {
        echo '<p>Проверка формы не прошла. Обновите страницу и повторите действие.</p>';
        return;
    }
    if (!in_array($type, ['Optimize', 'Repair'], true) || !is_array($selected) || !$selected) {
        echo '<p>Выберите действие и хотя бы одну таблицу.</p>';
        return;
    }
    foreach ($selected as $name) {
        if (!is_string($name) || !isset($tables[$name])) {
            echo '<p>Список таблиц изменился. Проверьте выбор и повторите действие.</p>';
            return;
        }
    }

    set_time_limit(0);
    echo '<table width="100%"><thead><tr><th>Таблица</th><th>Действие</th>'
        . '<th>Результат</th><th>Сообщения MySQL</th></tr></thead><tbody>';
    foreach (array_unique($selected) as $name) {
        $engine = $tables[$name];
        $command = $type === 'Optimize' ? 'OPTIMIZE' : 'CHECK';
        if ($type === 'Repair' && in_array(strtoupper($engine), ['MYISAM', 'ARCHIVE', 'CSV', 'ARIA'], true)) {
            $command = 'REPAIR';
        }

        $messages = [];
        $ok = false;
        $errorReported = false;
        try {
            $result = databaseMaintenanceQuery($mysqli, "$command TABLE $schema." . $quote($name));
            while ($row = $result->fetch_assoc()) {
                $messageType = strtolower($row['Msg_type']);
                $message = $row['Msg_text'];
                $messages[] = $escape($row['Msg_type'] . ' — ' . $message);
                $errorReported = $errorReported || $messageType === 'error';
                if ($messageType === 'status') {
                    $ok = strcasecmp($message, 'OK') === 0
                        || ($command === 'OPTIMIZE' && strcasecmp($message, 'Table is already up to date') === 0);
                }
            }
            $result->free();
        } catch (RuntimeException $error) {
            $messages[] = $escape($error->getMessage());
        }

        $status = $ok && !$errorReported ? 'Выполнено' : 'Успех не подтверждён';
        echo '<tr><td>' . $escape($name) . '</td><td>' . $command . '</td><td>'
            . $status . '</td><td>' . implode('<br>', $messages) . '</td></tr>';
    }
    echo '</tbody></table>';
}

if ($op === 'StatusDB') {
    StatusDB();
}
