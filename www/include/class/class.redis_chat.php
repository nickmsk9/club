<?php

final class RedisChat
{
    private const KEY = 'chat:2:messages';
    private const LIMIT = 25;
    private const TTL = 86400;

    public function __construct(private Redis $redis) {}

    public function messages(): array
    {
        $items = $this->redis->lRange(self::KEY, 0, self::LIMIT - 1);
        if ($items === false) {
            throw new RedisException('Cannot read chat');
        }
        $cutoff = time() - self::TTL;
        return array_filter($items, static fn($item) => $item['time'] > $cutoff);
    }

    public function add(array $message): void
    {
        $result = $this->redis->multi()
            ->lPush(self::KEY, $message)
            ->lTrim(self::KEY, 0, self::LIMIT - 1)
            ->expire(self::KEY, self::TTL)
            ->exec();
        if (!$result || in_array(false, $result, true)) {
            throw new RedisException('Cannot save chat message');
        }
    }

    public function delete(int $id, int $time): bool
    {
        foreach ($this->messages() as $item) {
            if ((int)$item['id'] === $id && (int)$item['time'] === $time) {
                return $this->redis->lRem(self::KEY, $item, 1) === 1;
            }
        }
        return false;
    }
}
