<?php
defined('IN_TRACKER') or exit;

const CLASS_MODULES = [
    'Торренты' => [
        'upload' => 'Добавлять торренты', 'edit' => 'Редактировать торренты',
        'delete' => 'Удалять торренты', 'comment' => 'Добавлять комментарии',
    ],
    'Пользователи' => [
        'users' => 'Редактировать пользователей', 'warn' => 'Предупреждать пользователей',
        'remove' => 'Удалять пользователей', 'create' => 'Добавлять пользователей',
    ],
    'Сообщения' => ['pm' => 'Писать ЛС', 'mass' => 'Массовые рассылки'],
    'Управление' => ['admin' => 'Доступ в админку'],
];

function defaultClassPermissions(int $id): array
{
    $moderator = $id >= UC_MODERATOR;
    $admin = $id >= UC_ADMINISTRATOR;
    return [
        'upload' => true, 'comment' => true, 'pm' => true,
        'edit' => $moderator ? 'all' : 'own', 'delete' => $moderator ? 'all' : 'own',
        'users' => $moderator, 'warn' => $moderator, 'remove' => $admin,
        'create' => $admin, 'mass' => $admin, 'admin' => $admin,
    ];
}

function trackerClasses(bool $refresh = false): array
{
    static $classes;
    if (isset($classes) && !$refresh) {
        return $classes;
    }
    $rows = [];
    foreach ([UC_USER, UC_POWER_USER, UC_SPOWER, UC_VIP_P, UC_VIP, UC_UPLOADER,
        UC_CURATOR, UC_MODERATOR, UC_ADMINISTRATOR, UC_SYSOP] as $id) {
        $name = builtinClassName($id);
        if ($name !== '') {
            $rows[$id] = ['name' => $name, 'permissions' => defaultClassPermissions($id)];
        }
    }
    $result = sql_query('SELECT id, name, permissions FROM tracker_classes');
    if (!$result) {
        throw new RuntimeException('Не удалось загрузить права классов');
    }
    while ($row = $result->fetch_assoc()) {
        $rows[$row['id']] = [
            'name' => $row['name'],
            'permissions' => json_decode($row['permissions'], true, 16, JSON_THROW_ON_ERROR),
        ];
    }
    ksort($rows);
    return $classes = $rows;
}

function classAllows(string $action, ?int $owner = null): bool
{
    global $CURUSER;
    if (empty($CURUSER['id'])) {
        return false;
    }
    $permission = trackerClasses()[get_user_class()]['permissions'][$action] ?? false;
    return $permission === true || $permission === 'all'
        || ($permission === 'own' && $owner === (int)$CURUSER['id']);
}

function canModerateUser(int $target): bool
{
    return $target < get_user_class() && (classAllows('users') || classAllows('warn') || classAllows('remove'));
}

function canAssignClass(int $id): bool
{
    $actor = (int)get_user_class();
    if ($actor < UC_MODERATOR || $id >= $actor || !isset(trackerClasses()[$id])) {
        return false;
    }
    if ($actor === UC_SYSOP) {
        return true;
    }
    if ($actor === UC_ADMINISTRATOR && $id > UC_UPLOADER && builtinClassName($id) !== '') {
        return false;
    }
    return canGrantPermissions(trackerClasses()[$id]['permissions']);
}

function canGrantPermissions(array $permissions): bool
{
    global $CURUSER;
    foreach ($permissions as $key => $value) {
        if ($value && !classAllows($key, $value === 'own' ? (int)$CURUSER['id'] : null)) {
            return false;
        }
    }
    return true;
}
