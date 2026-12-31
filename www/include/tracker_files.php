<?php
declare(strict_types=1);

require_once __DIR__.'/tracker_protocol.php';

function trackerUrls(string $key): array
{
    $configured = getenv('TRACKER_ANNOUNCE_URLS') ?: 'http://localhost:8080/announce.php';
    $urls = [];
    foreach (array_unique(array_map('trim', explode(',', $configured))) as $url) {
        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || isset($parts['user']) || isset($parts['query'])
            || isset($parts['fragment']) || !preg_match('~/announce(?:\.php)?$~D', $parts['path'] ?? '')
            || ($parts['scheme'] !== 'https' && !($parts['scheme'] === 'http'
                && in_array($parts['host'], ['localhost','127.0.0.1','[::1]','animeclub.local'], true)))) {
            throw new DomainException('Проверьте TRACKER_ANNOUNCE_URLS');
        }
        $urls[] = $url.'?passkey='.trackerPasskey($key);
    }
    return $urls;
}

function trackerDownload(array $dict, string $hash, string $key): string
{
    $info = $dict['value']['info'] ?? null;
    if (($info['type'] ?? '') !== 'dictionary' || !hash_equals($hash, sha1($info['string']))) {
        throw new DomainException('Файл не соответствует зарегистрированной раздаче');
    }
    $urls = trackerUrls($key);
    $tiers = '';
    foreach ($urls as $url) {
        $tiers .= 'l'.benc_str($url).'e';
    }
    // Preserve the registered info bytes even for older, noncanonical files.
    return 'd8:announce'.benc_str($urls[0]).'13:announce-listl'.$tiers.'e4:info'.$info['string'].'e';
}

function trackerPathPart(array $node): string
{
    $part = $node['value'] ?? '';
    if (($node['type'] ?? '') !== 'string' || $part === '' || $part === '.' || $part === '..'
        || strpbrk($part, "/\\:") !== false || preg_match('/[\x00-\x1f\x7f]/', $part)
        || !preg_match('//u', $part) || strlen($part) > 255 || strtolower($part) === 'thumbs.db') {
        throw new DomainException('Недопустимое имя файла в торренте');
    }
    return $part;
}

function trackerUpload(?array $dict): array
{
    $info = $dict['value']['info'] ?? [];
    if (($info['type'] ?? '') !== 'dictionary') {
        throw new DomainException('Некорректный torrent');
    }
    $data = $info['value'];
    $name = trackerPathPart($data['name'] ?? []);
    if (isset($data['meta version']) || isset($data['file tree']) || isset($data['length']) === isset($data['files'])
        || ($data['piece length']['type'] ?? '') !== 'integer' || ($plen = (int)$data['piece length']['value']) < 1
        || ($data['pieces']['type'] ?? '') !== 'string') {
        throw new DomainException('Требуется корректный BitTorrent v1');
    }
    $multi = isset($data['files']);
    if ($multi && ($data['files']['type'] ?? '') !== 'list') {
        throw new DomainException('Некорректный список файлов');
    }
    $files = $paths = $clean = [];
    $size = 0;
    foreach ($multi ? $data['files']['value'] : [$info] as $entry) {
        $file = $entry['value'];
        if (($file['length']['type'] ?? '') !== 'integer' || ($len = (int)$file['length']['value']) < 0
            || $len > PHP_INT_MAX - $size || isset($file['symlink path'])) {
            throw new DomainException('Некорректный файл');
        }
        $path = $name;
        if ($multi) {
            if (($file['path']['type'] ?? '') !== 'list' || !$file['path']['value']) {
                throw new DomainException('Пустой путь');
            }
            $path = implode('/', array_map('trackerPathPart', $file['path']['value']));
            if (isset($paths[$path]) || strlen($path) > 255) {
                throw new DomainException('Повторяющийся или слишком длинный путь');
            }
            $paths[$path] = true;
            $clean[] = ['type'=>'dictionary','value'=>['length'=>$file['length'],'path'=>$file['path']]];
        }
        $files[] = [$path,$len];
        $size += $len;
    }
    if (!$size || strlen($data['pieces']['value']) !== (intdiv($size-1,$plen)+1)*20) {
        throw new DomainException('Неверное количество хэшей частей');
    }
    $values = array_intersect_key($data, array_flip(['length','name','piece length','pieces']));
    if ($multi) {
        $values['files'] = ['type'=>'list','value'=>$clean];
    }
    $values['private'] = bdec('i1e');
    $values['source'] = bdec(benc_str(getenv('TRACKER_SOURCE') ?: 'AnimeClub'));
    $raw = benc_dict($values);
    return [$name,$size,$files,$multi ? 'multi' : 'single',sha1($raw),'d4:info'.$raw.'e'];
}

// Install only normalized metadata. Keep the prior file until the SQL commit succeeds.
function trackerPublish(mysqli $db, string $dir, int $id, string $bytes, array $files): void
{
    $path = "$dir/$id.torrent";
    $temp = $path.'.'.bin2hex(random_bytes(12)).'.tmp';
    $backup = $temp.'.bak';
    $installed = $committed = false;
    try {
        $db->query("DELETE FROM files WHERE torrent=$id");
        $stmt = $db->prepare('INSERT INTO files (torrent,filename,size) VALUES (?,?,?)');
        foreach ($files as [$name,$size]) {
            $stmt->bind_param('isi',$id,$name,$size);
            $stmt->execute();
        }
        if (@file_put_contents($temp,$bytes) !== strlen($bytes)
            || (is_file($path) && !@link($path,$backup)) || !@rename($temp,$path)) {
            throw new RuntimeException('Cannot install torrent');
        }
        $installed = true;
        $db->commit();
        $committed = true;
    } catch (Throwable $e) {
        if ($installed) {
            is_file($backup) ? rename($backup,$path) : unlink($path);
        }
        throw $e;
    } finally {
        if (is_file($temp)) {
            unlink($temp);
        }
        if (is_file($backup) && (!$installed || $committed)) {
            unlink($backup);
        }
    }
}
