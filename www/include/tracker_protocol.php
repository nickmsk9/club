<?php
declare(strict_types=1);

require_once __DIR__ . '/benc.php';

function trackerAddress(string $address): string
{
    $packed = @inet_pton($address);
    if ($packed === false) {
        throw new DomainException('Invalid address');
    }
    if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
        $packed = substr($packed, 12);
    }
    return inet_ntop($packed);
}

function trackerPasskey(mixed $key): string
{
    if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/Di', $key)) {
        throw new DomainException('Invalid passkey');
    }
    return $key;
}

function trackerAllowed(array $user, array $torrent): bool
{
    return $torrent['banned'] === 'no' && ($torrent['modded'] === 'yes'
        || (int)$user['id'] === (int)$torrent['owner']
        || (int)$user['class'] >= UC_MODERATOR
        || (int)($user['modcateg'] ?? 0) === (int)$torrent['category'] && (int)$torrent['category'] > 0);
}

function trackerRequest(array $query): array
{
    foreach (['peer_id','info_hash'] as $name) {
        if (!is_string($query[$name] ?? null) || strlen($query[$name]) !== 20) {
            throw new DomainException("Invalid $name");
        }
    }
    foreach (['port','uploaded','downloaded','left','numwant'] as $name) {
        $value = $query[$name] ?? ($name === 'numwant' ? '50' : null);
        if ($name === 'numwant' && $value === '-1') {
            $value = '50';
        }
        if (!is_string($value) || !preg_match('/^[0-9]{1,19}$/D', $value)
            || (strlen($value) === 19 && strcmp($value, (string)PHP_INT_MAX) > 0)) {
            throw new DomainException("Invalid $name");
        }
        $query[$name] = (int)$value;
    }
    $query['event'] ??= '';
    if (!in_array($query['event'], ['', 'started','completed','stopped'], true)
        || ($query['event'] === 'completed' && $query['left'] !== 0)) {
        throw new DomainException('Invalid event');
    }
    if ($query['port'] < 1 || $query['port'] > 65535) {
        throw new DomainException('Invalid port');
    }
    $query['numwant'] = $query['event'] === 'stopped' ? 0 : min(200, $query['numwant']);
    return $query;
}

// PHP collapses repeated query parameters, whereas scrape allows multiple hashes.
function trackerHashes(string $query): array
{
    $hashes = [];
    foreach (explode('&', $query) as $pair) {
        [$name,$value] = array_pad(explode('=', $pair, 2), 2, '');
        if (urldecode($name) !== 'info_hash') {
            continue;
        }
        $hash = urldecode($value);
        if (strlen($hash) !== 20 || count($hashes) >= 50) {
            throw new DomainException('Invalid scrape request');
        }
        $hashes[bin2hex($hash)] = true;
    }
    if (!$hashes) {
        throw new DomainException('Missing info_hash');
    }
    ksort($hashes, SORT_STRING);
    return array_keys($hashes);
}

function trackerResponse(array $q, array $rows, int $uid, int $cutoff, int $interval, int $seeds, int $leeches): string
{
    $compact = ($q['compact'] ?? '') === '1';
    $v4 = $v6 = $list = '';
    $remaining = $q['numwant'];
    foreach ($rows as $row) {
        if ((int)$row['userid'] === $uid || (!$q['left'] && $row['seeder'] === 'yes')) {
            continue;
        }
        foreach ([['ip','port','seen4',4], ['ipv6','port6','seen6',16]] as [$field,$port,$seen,$length]) {
            if (!$remaining) {
                break 2;
            }
            $ip = @inet_pton($row[$field]);
            if ($row[$seen] < $cutoff || !$ip || strlen($ip) !== $length || !$row[$port]) {
                continue;
            }
            --$remaining;
            if (!$compact) {
                $list .= 'd2:ip'.benc_str($row[$field])
                    . (($q['no_peer_id'] ?? '') === '1' ? '' : '7:peer id'.benc_str($row['peer_id']))
                    . '4:port'.benc_int($row[$port]).'e';
            } elseif ($length === 4) {
                $v4 .= $ip.pack('n', $row[$port]);
            } else {
                $v6 .= $ip.pack('n', $row[$port]);
            }
        }
    }
    return 'd8:complete'.benc_int($seeds).'10:incomplete'.benc_int($leeches)
        .'8:interval'.benc_int($interval).'12:min intervali300e5:peers'
        .($compact ? benc_str($v4).'6:peers6'.benc_str($v6) : 'l'.$list.'e').'e';
}
