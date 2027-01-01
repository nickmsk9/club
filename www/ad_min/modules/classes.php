<?php
if (!defined('ADMIN_FILE') || $op !== 'UserClasses' || get_user_class() < UC_ADMINISTRATOR || !classAllows('admin')) {
    return;
}

function saveTrackerClass(array $classes): string
{
    global $mysqli;
    if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['classes_token'], $_POST['token'])) {
        throw new InvalidArgumentException('Обновите страницу и повторите действие.');
    }
    $new = ($_POST['id'] ?? null) === 'new';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$new && ($id === false || !isset($classes[$id]) || $id >= get_user_class())) {
        throw new InvalidArgumentException('Выберите класс ниже своего.');
    }
    if ($new) {
        $available = array_diff(range(21, UC_MODERATOR - 1), array_keys($classes));
        $used = sql_query('SELECT DISTINCT class, override_class, oldclass FROM users');
        while ($row = $used->fetch_row()) {
            $available = array_diff($available, $row);
        }
        if (!$available) {
            throw new InvalidArgumentException('Свободных номеров классов нет.');
        }
        $id = reset($available);
    }
    if (isset($_POST['delete'])) {
        if ($new || builtinClassName($id) !== '') {
            throw new InvalidArgumentException('Удалять можно только пользовательские классы.');
        }
        sql_query("DELETE FROM tracker_classes WHERE id=$id AND NOT EXISTS
            (SELECT 1 FROM users WHERE class=$id OR override_class=$id OR oldclass=$id)");
        if ($mysqli->affected_rows !== 1) {
            throw new InvalidArgumentException('Класс используется. Сначала переведите пользователей в другой класс.');
        }
        return 'Класс удалён.';
    }
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    if (!preg_match('/^[\p{L}\p{N} ._()–-]{1,64}$/uD', $name)) {
        throw new InvalidArgumentException('Укажите название до 64 символов из букв, цифр, пробелов, точек, скобок и дефисов.');
    }
    foreach ($classes as $other => $class) {
        if ($other !== $id && mb_strtolower($class['name']) === mb_strtolower($name)) {
            throw new InvalidArgumentException('Такое название уже занято.');
        }
    }
    $rights = [];
    foreach (CLASS_MODULES as $group) {
        foreach ($group as $key => $label) {
            $value = $_POST['rights'][$key] ?? '';
            $rights[$key] = in_array($key, ['edit', 'delete'], true)
                ? (in_array($value, ['own', 'all'], true) ? $value : false)
                : $value === '1';
        }
    }
    if (get_user_class() < UC_SYSOP && !canGrantPermissions($rights)) {
        throw new InvalidArgumentException('Вы можете выдавать только собственные права.');
    }
    $json = sqlesc(json_encode($rights, JSON_THROW_ON_ERROR));
    $name = "'" . $mysqli->real_escape_string($name) . "'";
    $exists = !$new && sql_query("SELECT id FROM tracker_classes WHERE id=$id")->num_rows;
    if (!$exists && !$new && builtinClassName($id) === '') {
        throw new InvalidArgumentException('Класс уже удалён.');
    }
    $saved = $exists
        ? sql_query("UPDATE tracker_classes SET name=$name, permissions=$json WHERE id=$id")
        : sql_query("INSERT INTO tracker_classes (id,name,permissions) VALUES ($id,$name,$json)");
    if (!$saved) {
        throw new InvalidArgumentException('Не удалось сохранить класс.');
    }
    return $new ? 'Класс добавлен.' : 'Изменения сохранены.';
}

function renderClassForm($id, array $class): void
{
    $new = $id === 'new';
    $custom = !$new && builtinClassName($id) === '';
    $name = htmlspecialchars($class['name']);
    $rights = $class['permissions'];
    ?>
    <details style="padding:12px 0;border-bottom:1px solid #ddd">
        <summary style="cursor:pointer;font-weight:600"><?= $new ? '+ Добавить класс' : "$name · $id" ?></summary>
        <form method="post" action="admincp.php?op=UserClasses">
            <input type="hidden" name="token" value="<?= $_SESSION['classes_token'] ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <p><label>Название <input name="name" required maxlength="64" value="<?= $name ?>"></label></p>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:12px">
            <?php foreach (CLASS_MODULES as $title => $group): ?>
                <fieldset><legend><?= $title ?></legend>
                <?php foreach ($group as $key => $label): ?>
                    <label style="display:block;margin:8px 0">
                    <?php if ($key === 'edit' || $key === 'delete'): ?>
                        <?= $label ?>
                        <select name="rights[<?= $key ?>]">
                        <?php foreach (['' => 'Запретить', 'own' => 'Только свои', 'all' => 'Любые'] as $value => $text): ?>
                            <option value="<?= $value ?>" <?= $rights[$key] === $value ? 'selected' : '' ?>><?= $text ?></option>
                        <?php endforeach ?>
                        </select>
                    <?php else: ?>
                        <input type="checkbox" name="rights[<?= $key ?>]" value="1" <?= $rights[$key] ? 'checked' : '' ?>> <?= $label ?>
                    <?php endif ?>
                    </label>
                <?php endforeach ?>
                </fieldset>
            <?php endforeach ?>
            </div>
            <p><button type="submit">Сохранить</button>
            <?php if ($custom): ?>
                <button name="delete" value="1" formnovalidate onclick="return confirm('Удалить класс?')">Удалить класс</button>
            <?php endif ?></p>
        </form>
    </details>
    <?php
}

$_SESSION['classes_token'] ??= bin2hex(random_bytes(32));
echo '<h2>Классы пользователей</h2>';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $notice = saveTrackerClass(trackerClasses());
        trackerClasses(true);
        $_SESSION['classes_token'] = bin2hex(random_bytes(32));
    } catch (InvalidArgumentException $e) {
        $notice = $e->getMessage();
    } catch (mysqli_sql_exception $e) {
        $notice = 'Ошибка сохранения. Проверьте уникальность названия и обновите страницу.';
    }
    echo '<p role="status">' . htmlspecialchars($notice) . '</p>';
}
echo '<p>Чем выше номер, тем выше ранг. Модерировать можно пользователей ниже своего ранга. '
    . 'Назначайте класс в профиле пользователя через «Модерирование».</p>';
renderClassForm('new', ['name' => '', 'permissions' => defaultClassPermissions(UC_USER)]);
foreach (trackerClasses() as $rank => $definition) {
    if ($rank < get_user_class()) {
        renderClassForm($rank, $definition);
    }
}
