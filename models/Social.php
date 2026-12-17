<?php

final class Social
{
    public const THREAD_SIZE = 50;
    public function __construct(private mysqli $db) {}

    public function rows(string $sql, array $args = []): array
    {
        return Database::execute($this->db, $sql, $args)->fetch_all(MYSQLI_ASSOC);
    }

    public function settings(bool $lock = false): array
    {
        return $this->rows('SELECT comments, messaging FROM settings WHERE id=1' . ($lock ? ' FOR UPDATE' : ''))[0];
    }

    public function people(int $viewer): array
    {
        return $this->rows('SELECT id, username, display FROM users
            WHERE id<>? AND role=\'member\' AND password IS NOT NULL AND suspended=0 ORDER BY username', [$viewer]);
    }

    public function profile(int $target, int $viewer): array
    {
        $person = $this->rows("SELECT id, username, display, bio, profile_visibility,
            (password IS NOT NULL AND role='member') AS followable FROM users
            WHERE id=? AND suspended=0", [$target])[0] ?? throw new HttpError('Profile unavailable.', 404);
        $person['following'] = (bool)$this->rows('SELECT 1 FROM follows WHERE user_id=? AND target_id=?', [$viewer,$target]);
        $person['details'] = $viewer === $target || ($viewer > 0 && ($person['profile_visibility'] === 'members'
            || ($person['profile_visibility'] === 'mutual' && $this->mutual($viewer,$target))));
        return $person;
    }

    public function mutual(int $viewer, int $target): bool
    {
        return (bool)$this->rows('SELECT 1 FROM follows f JOIN follows r
            ON r.user_id=f.target_id AND r.target_id=f.user_id
            JOIN users u ON u.id=f.target_id WHERE f.user_id=? AND f.target_id=? AND u.suspended=0',
            [$viewer,$target]);
    }

    public function conversation(int $viewer, int $target, int $offset): array
    {
        return $this->rows('SELECT sender_id, content, created_at FROM messages
            WHERE (sender_id=? AND recipient_id=?) OR (sender_id=? AND recipient_id=?)
            ORDER BY id DESC LIMIT ? OFFSET ?', [$viewer,$target,$target,$viewer,self::THREAD_SIZE + 1,$offset]);
    }

    public function peers(int $viewer): array
    {
        return $this->rows('SELECT u.id,u.username,u.display FROM follows f JOIN follows r
             ON r.user_id=f.target_id AND r.target_id=f.user_id
             JOIN users u ON u.id=f.target_id WHERE f.user_id=? AND u.suspended=0 ORDER BY u.username', [$viewer]);
    }

    public function notices(int $viewer): array
    {
        return $this->rows('SELECT n.id,n.kind,n.post_id,a.username,n.id>v.notice_cursor AS unread
             FROM notices n JOIN users a ON a.id=n.actor_id JOIN users v ON v.id=n.recipient_id
             LEFT JOIN posts p ON p.id=n.post_id LEFT JOIN users u ON u.id=p.user_id
             WHERE n.recipient_id=? AND a.suspended=0 AND (n.post_id IS NULL OR (' . Posts::AUDIENCE . '))
             ORDER BY n.id DESC LIMIT 50', [$viewer,$viewer,$viewer,$viewer]);
    }

    public function transact(callable $operation): void
    {
        $this->db->begin_transaction();
        try {
            $operation();
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }

    public function write(string $action, int $viewer, int $target, array $input, ?array $post): void
    {
        switch ($action) {
            case 'profile-settings':
                $display = Input::text($input['display'] ?? '', 'Display name', 60);
                $bio = Input::text($input['bio'] ?? '', 'Bio', 240, false);
                $audience = Input::choice($input['privacy'] ?? null, ['members','mutual','private']);
                $favorite = ($input['favorite'] ?? '') === '' ? null : Input::id($input['favorite']);
                if ($favorite && !$this->rows('SELECT id FROM sections WHERE id=?', [$favorite])) {
                    throw new DomainException('Choose an available community.');
                }
                Database::execute($this->db, 'UPDATE users SET display=?,bio=?,profile_visibility=?,favorite_section=? WHERE id=?',
                    [$display,$bio,$audience,$favorite,$viewer]);
                break;
            case 'follow':
            case 'unfollow':
                if ($target === $viewer || !$this->rows(
                    "SELECT id FROM users WHERE id=? AND suspended=0 AND password IS NOT NULL AND role='member'", [$target]
                )) throw new DomainException('This member is unavailable.');
                if ($action === 'follow') {
                    Database::execute($this->db, 'INSERT IGNORE INTO follows VALUES (?,?)', [$viewer,$target]);
                    if ($this->db->affected_rows) $this->notify($target,$viewer,'follow');
                } else {
                    Database::execute($this->db, 'DELETE FROM follows WHERE user_id=? AND target_id=?', [$viewer,$target]);
                }
                break;
            case 'like':
            case 'unlike':
                if ($action === 'like') {
                    Database::execute($this->db, 'INSERT IGNORE INTO likes VALUES (?,?)', [$viewer,$target]);
                    if ($this->db->affected_rows) $this->notify((int)$post['user_id'],$viewer,'like',$target);
                } else {
                    Database::execute($this->db, 'DELETE FROM likes WHERE user_id=? AND post_id=?', [$viewer,$target]);
                }
                break;
            case 'comment':
                if (!$this->settings(true)['comments']) throw new DomainException('New comments are disabled.');
                Database::execute($this->db, 'INSERT INTO comments (user_id,post_id,content) VALUES (?,?,?)',
                    [$viewer,$target,Input::text($input['content'] ?? '', 'Comment', 500)]);
                $this->notify((int)$post['user_id'],$viewer,'comment',$target);
                break;
            case 'share':
                if ($post['visibility'] === 'private') throw new DomainException('An only-me post cannot be shared.');
                Database::execute($this->db, 'UPDATE posts SET shares=shares+1 WHERE id=?', [$target]);
                break;
            case 'message':
                if (!$this->settings(true)['messaging'] || !$this->mutual($viewer,$target)) {
                    throw new DomainException('Messaging requires mutual follows and an enabled inbox.');
                }
                Database::execute($this->db, 'INSERT INTO messages (sender_id,recipient_id,content) VALUES (?,?,?)',
                    [$viewer,$target,Input::text($input['content'] ?? '', 'Message', 600)]);
                $this->notify($target,$viewer,'message');
                break;
            case 'read':
                Database::execute($this->db, 'UPDATE users SET notice_cursor=
                    GREATEST(notice_cursor, COALESCE((SELECT MAX(id) FROM notices WHERE recipient_id=?),0)) WHERE id=?',
                    [$viewer,$viewer]);
                break;
        }
    }

    private function notify(int $recipient, int $actor, string $kind, ?int $post = null): void
    {
        if ($recipient === $actor) return;
        Database::execute($this->db, 'INSERT INTO notices (recipient_id,actor_id,kind,post_id) VALUES (?,?,?,?)',
            [$recipient,$actor,$kind,$post]);
    }
}
