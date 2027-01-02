<?php
require_once 'include/bittorrent.php';
dbconn();
stdhead('Статистика трекера');
begin_main_frame();

function statsRows(string $name, int $columns): array
{
    $file = __DIR__ . '/google/csv/' . $name . '.csv';
    $rows = [];
    if (!is_readable($file) || !($stream = fopen($file, 'r'))) return [];
    while (($row = fgetcsv($stream, 0, ';', '"', '')) !== false) {
        if (count($row) !== $columns) continue;
        for ($i = 1; $i < $columns; $i++) {
            if (!is_numeric($row[$i])) continue 2;
            $row[$i] = max(0, (int) $row[$i]);
        }
        $rows[] = $row;
    }
    fclose($stream);
    return $rows;
}

$history = statsRows('visitors_3', 4);
?>
<h2>Посещаемость</h2>
<?php if ($history):
    $last = count($history) - 1;
    $series = [1 => 'Посетители', 'Просмотры страниц', 'Посещения'];
    $colors = [1 => '#299cd8', '#db8532', '#39ad78'];
?>
<p><?= htmlspecialchars($history[0][0]) ?> — <?= htmlspecialchars($history[$last][0]) ?></p>
<?php foreach ($series as $index => $label):
    $values = array_column($history, $index);
    $peak = max($values);
    $points = [];
    foreach ($values as $i => $value) {
        $points[] = round(900 * $i / max(1, $last), 2) . ',' . round(99 - 98 * $value / max(1, $peak), 2);
    }
?>
<strong><?= $label ?></strong> · максимум <?= $peak ?> · за последний день <?= $values[$last] ?>
<svg viewBox="0 0 900 100" width="100%" role="img" aria-label="<?= $label ?>">
    <polyline fill="none" stroke="<?= $colors[$index] ?>" points="<?= implode(' ', $points) ?>"/>
</svg>
<?php endforeach; ?>
<details>
<summary>Данные по дням</summary>
<div style="max-height:24em;overflow:auto">
<table width="100%"><tr><th>Дата</th><th>Посетители</th><th>Просмотры</th><th>Посещения</th></tr>
<?php foreach (array_reverse($history) as [$date, $users, $views, $visits]): ?>
<tr><td><?= htmlspecialchars($date) ?></td><td><?= $users ?></td><td><?= $views ?></td><td><?= $visits ?></td></tr>
<?php endforeach; ?>
</table></div></details>
<?php else: ?>
<p>Нет данных</p>
<?php endif; ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));gap:16px">
<?php foreach (['country'=>'Страны', 'city'=>'Города', 'browser'=>'Браузеры', 'os'=>'Операционные системы', 'resolution'=>'Разрешения экрана'] as $name => $title):
    $rows = statsRows($name, 2);
    $total = array_sum(array_column($rows, 1));
?>
<section><h3><?= $title ?></h3>
<?php if (!$rows) echo 'Нет данных'; ?>
<?php foreach ($rows as [$label, $count]): ?>
<div><?= htmlspecialchars($label) ?> · <?= $count ?> (<?= round(100 * $count / max(1, $total), 1) ?>%)
<progress style="width:100%" value="<?= $count ?>" max="<?= max(1, $total) ?>"></progress></div>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
</div>
<?php
end_main_frame();
stdfoot();
