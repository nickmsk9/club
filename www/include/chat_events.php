<?php
if (!defined('IN_TRACKER')) exit;

function chatToken(array $permissions, int $ttl): ?string
{
    $file = '/run/chat-key/secret';
    if (!is_readable($file)) return null;
    $key = trim(file_get_contents($file));
    if ($key === '') return null;
    $encode = static fn(string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    $jwt = $encode('{"alg":"HS256","typ":"JWT"}') . '.' . $encode(json_encode([
        'exp' => time() + $ttl, 'mercure' => $permissions,
    ], JSON_THROW_ON_ERROR));
    return $jwt . '.' . $encode(hash_hmac('sha256', $jwt, $key, true));
}

function chatSubscribe(int $user): bool
{
    $token = chatToken(['subscribe' => ["urn:club:chat:user:$user", 'urn:club:chat:room', 'urn:club:chat:news']], 3600);
    if (!$token) return false;
    return setcookie('mercureAuthorization', $token, [
        'expires' => time() + 3600, 'path' => '/chat-events',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Strict',
    ]);
}

function chatNotify(array $topics): void
{
    $token = chatToken(['publish' => $topics], 30);
    if (!$token) return;
    $fields = 'private=on&data=1';
    foreach ($topics as $topic) $fields .= '&topic=' . rawurlencode($topic);
    $curl = curl_init('http://chat-hub/.well-known/mercure');
    curl_setopt_array($curl, [
        CURLOPT_POSTFIELDS => $fields, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_CONNECTTIMEOUT_MS => 200, CURLOPT_TIMEOUT_MS => 500,
    ]);
    if (curl_exec($curl) === false || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 201
        && curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200) {
        error_log('TorrentChat: notification unavailable');
    }
}
