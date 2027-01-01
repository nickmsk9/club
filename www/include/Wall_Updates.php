<?php
declare(strict_types=1);

final class Wall_Updates
{
    public const PAGE_SIZE = 10;

    public function __construct(private readonly mysqli $db) {}

    public function updates(int $user, int $before = 0): array
    {
        $sql = 'SELECT msg_id, uid_fk, message, created, uploads FROM wmessages WHERE uid_fk = ?';
        $params = [$user];
        if ($before > 0) {
            $sql .= ' AND msg_id < ?';
            $params[] = $before;
        }
        // One extra row tells the template whether to offer another page.
        $sql .= ' ORDER BY msg_id DESC LIMIT ' . (self::PAGE_SIZE + 1);
        return $this->db->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
    }

    public function comments(int $message): array
    {
        return $this->db->execute_query(
            'SELECT c.com_id, c.comment, c.created, c.uid_fk, u.username
             FROM wcomments c JOIN users u ON u.id = c.uid_fk WHERE c.msg_id_fk = ? ORDER BY c.com_id',
            [$message]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function profilePic(int $user): string
    {
        return $this->db->execute_query('SELECT avatar FROM users WHERE id = ?', [$user])->fetch_column()
            ?: 'icons/default.jpg';
    }

    public function gravatar(int $user): string
    {
        $email = $this->db->execute_query('SELECT email FROM users WHERE id = ?', [$user])->fetch_column();
        return $email ? 'https://www.gravatar.com/avatar/' . md5(strtolower($email)) : 'default.jpg';
    }

    public function insertUpdate(int $user, string $text, string $uploads): ?array
    {
        $last = $this->db->execute_query(
            'SELECT message FROM wmessages WHERE uid_fk = ? ORDER BY msg_id DESC LIMIT 1', [$user]
        )->fetch_column();
        if ($last === $text) {
            return null;
        }
        $ids = array_filter(array_unique(explode(',', $uploads)), 'ctype_digit');
        $this->db->execute_query(
            'INSERT INTO wmessages (message, uid_fk, ip, created, uploads) VALUES (?, ?, ?, ?, ?)',
            [$text, $user, getip(), time(), implode(',', $ids)]
        );
        return $this->db->execute_query(
            'SELECT m.*, u.username FROM wmessages m JOIN users u ON u.id = m.uid_fk WHERE m.msg_id = ?',
            [$this->db->insert_id]
        )->fetch_assoc();
    }

    public function insertComment(int $user, int $message, string $text): ?array
    {
        $last = $this->db->execute_query(
            'SELECT comment FROM wcomments WHERE uid_fk = ? AND msg_id_fk = ? ORDER BY com_id DESC LIMIT 1',
            [$user, $message]
        )->fetch_column();
        if ($last === $text) {
            return null;
        }
        $this->db->execute_query(
            'INSERT INTO wcomments (comment, uid_fk, msg_id_fk, ip, created) VALUES (?, ?, ?, ?, ?)',
            [$text, $user, $message, getip(), time()]
        );
        return $this->db->execute_query(
            'SELECT c.*, u.username FROM wcomments c JOIN users u ON u.id = c.uid_fk WHERE c.com_id = ?',
            [$this->db->insert_id]
        )->fetch_assoc();
    }

    public function deleteUpdate(int $user, int $message): bool
    {
        $this->db->execute_query(
            'DELETE m, c FROM wmessages m LEFT JOIN wcomments c ON c.msg_id_fk = m.msg_id
             WHERE m.msg_id = ? AND m.uid_fk = ?', [$message, $user]
        );
        return $this->db->affected_rows > 0;
    }

    public function deleteComment(int $user, int $comment): bool
    {
        $this->db->execute_query('DELETE FROM wcomments WHERE uid_fk = ? AND com_id = ?', [$user, $comment]);
        return $this->db->affected_rows > 0;
    }

    public function uploadImage(int $user, string $image): int
    {
        $this->db->execute_query('INSERT INTO user_uploads (image_path, uid_fk) VALUES (?, ?)', [$image, $user]);
        return $this->db->insert_id;
    }

    public function image(int $user, ?int $id = null): ?array
    {
        $sql = 'SELECT id, image_path FROM user_uploads WHERE uid_fk = ?';
        return ($id !== null
            ? $this->db->execute_query($sql . ' AND id = ?', [$user, $id])
            : $this->db->execute_query($sql . ' ORDER BY id DESC LIMIT 1', [$user])
        )->fetch_assoc();
    }
}
