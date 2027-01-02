<?php
if (!defined('ADMIN_FILE') || $op !== 'Radio' || get_user_class() < UC_ADMINISTRATOR || !classAllows('admin')) return;
require_once __DIR__ . '/../../radio/station.php';
$_SESSION['radio_token'] ??= bin2hex(random_bytes(32));
?>
<style>
#radio-admin {max-width:680px;margin:0 auto;text-align:left;font:inherit}
#radio-admin .settings {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:8px 12px}
#radio-admin input:not([type=checkbox]),#radio-admin select {display:block;box-sizing:border-box;width:100%;padding:4px 6px;font:inherit}
#radio-admin button {cursor:pointer;padding:3px 8px;font:inherit}
#radio-admin .track {display:flex;align-items:center;gap:6px;padding:4px 0;flex-wrap:wrap;border-bottom:1px solid #ddd}
#radio-admin .track input {flex:1 1 200px;min-width:0}
#radio-admin audio {width:100%;height:34px}
#radio-admin output {display:block;font-weight:bold;margin:10px 0}
#radio-admin h2,#radio-admin h3 {font:inherit;font-weight:bold;margin:8px 0}
#radio-admin fieldset {border:0;padding:0}
</style>
<section id="radio-admin">
<h2>Аниме Радио</h2>
<p><a href="/radio/index.html">Открыть плеер радио</a></p>
<form id="radio-form">
<fieldset>
<div class="settings">
<label>Название станции<input name="station" maxlength="60" required></label>
<label>Режим вещания<select name="mode">
<option value="playlist">Плейлист по кругу</option><option value="live">Прямой эфир</option><option value="off">Выключено</option>
</select></label>
<label>Прямая ссылка на поток MP3 или AAC<input type="url" name="stream" placeholder="https://" pattern="https://.+"></label>
<label>Громкость по умолчанию, %<input type="number" min="0" max="100" name="volume" required></label>
</div>
<p>Чтобы слушать по ссылке, выберите «Прямой эфир». В режиме плейлиста звучат только загруженные треки.</p>
<p><label><input type="checkbox" name="fallback"> Включать плейлист при обрыве эфира</label></p>
<h3>Плейлист</h3>
<div id="radio-list"></div>
<p><button type="submit">Сохранить настройки и порядок</button></p>
<label>Добавить треки · MP3, M4A, OGG, WAV до 64 МБ каждый
<input type="file" id="radio-files" multiple accept=".mp3,.m4a,.ogg,.wav"></label>
<small>Выбранные файлы сразу добавятся в конец плейлиста.</small>
</fieldset>
<output role="status"></output>
</form>
</section>
<script type="application/json" id="radio-data"><?= json_encode(['radio'=>radioSettings(),'token'=>$_SESSION['radio_token']], JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
<script src="/radio/admin.js"></script>
