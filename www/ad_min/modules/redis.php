<?php
if (!defined('ADMIN_FILE') || $op !== 'Redis' || !classAllows('admin') || get_user_class() < UC_ADMINISTRATOR) {
    return;
}
startClubSession();
$_SESSION['redis_settings_token'] ??= bin2hex(random_bytes(32));
$settings = redisSettings();
$labels = ['blocks' => 'Данные и шаблоны блоков', 'menu' => 'Пункты главного меню',
    'details' => 'Карточка раздачи, описание и число комментариев', 'session' => 'Сессия PHP'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['redis_settings_token'], $_POST['token'])) {
        stderr('Ошибка', 'Обновите страницу и повторите действие.');
    }
    foreach ($labels as $key => $label) {
        $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < ($key === 'session' ? 60 : 0) || $value > 2592000) {
            stderr('Ошибка', 'Проверьте срок хранения для поля «' . $label . '».');
        }
        $settings[$key] = $value;
    }
    $settings['generation'] = bin2hex(random_bytes(8));
    if (!file_put_contents(REDIS_SETTINGS_FILE, json_encode($settings, JSON_THROW_ON_ERROR), LOCK_EX)) {
        stderr('Ошибка', 'Не удалось сохранить настройки Redis.');
    }
    echo '<p>Настройки сохранены.</p>';
}
?>
<h2>Кэш Redis и сессии</h2>
<p>Срок хранения в секундах. Для блоков, меню и карточек раздач 0 отключает кэш. Минимальный срок сессии — 60 секунд.</p>
<form action="admincp.php?op=Redis" method="post">
<input type="hidden" name="token" value="<?= $_SESSION['redis_settings_token'] ?>">
<?php foreach ($labels as $key => $label): ?>
<p><label><?= $label ?> <input required type="number" min="<?= $key === 'session' ? 60 : 0 ?>" max="2592000" name="<?= $key ?>" value="<?= (int)$settings[$key] ?>"></label></p>
<?php endforeach ?>
<button>Сохранить</button>
</form>
