<?php

final class Social
{
    public const THREAD_SIZE = 50;
    public const NOTICE_SIZE = 50;

    // Username is public; display name and bio use the same privacy rule.
    private const DETAILS = "(u.id=? OR (? > 0 AND
        (u.profile_visibility='members' OR (u.profile_visibility='mutual' AND EXISTS (
            SELECT 1 FROM follows f JOIN follows r
            ON r.user_id=f.target_id AND r.target_id=f.user_id
            WHERE f.user_id=? AND f.target_id=u.id)))))";

    private const NOTICE_FILTER = ' FROM notices n
        JOIN users a ON a.id=n.actor_id JOIN users v ON v.id=n.recipient_id
        LEFT JOIN posts p ON p.id=n.post_id LEFT JOIN users u ON u.id=p.user_id
        WHERE n.recipient_id=? AND a.suspended=0 AND (n.post_id IS NULL OR (' . Posts::AUDIENCE . '))';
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
        return $this->rows("SELECT u.id,u.username,
            CASE WHEN " . self::DETAILS . " THEN u.display ELSE u.username END AS display
            FROM users u WHERE u.id<>? AND u.role='member' AND u.password IS NOT NULL
            AND u.suspended=0 ORDER BY u.username", [$viewer,$viewer,$viewer,$viewer]);
    }

    public function profile(int $target, int $viewer): array
    {
        $person = $this->rows("SELECT u.id,u.username,u.display,u.bio,
            " . self::DETAILS . " AS details,
            (u.password IS NOT NULL AND u.role='member') AS followable FROM users u
            WHERE u.id=? AND u.suspended=0", [$viewer,$viewer,$viewer,$target])[0]
            ?? throw new HttpError('Profile unavailable.', 404);
        $person['following'] = (bool)$this->rows('SELECT 1 FROM follows WHERE user_id=? AND target_id=?', [$viewer,$target]);
        if (!$person['details']) {
            $person['display'] = $person['username'];
            $person['bio'] = '';
        }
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
        return $this->rows('SELECT u.id,u.username FROM follows f JOIN follows r
             ON r.user_id=f.target_id AND r.target_id=f.user_id
             JOIN users u ON u.id=f.target_id WHERE f.user_id=? AND u.suspended=0 ORDER BY u.username', [$viewer]);
    }

    public function notices(int $viewer, int $offset = 0): array
    {
        return $this->rows('SELECT n.id,n.kind,n.post_id,a.username,n.id>v.notice_cursor AS unread'
            . self::NOTICE_FILTER . ' ORDER BY n.id DESC LIMIT ? OFFSET ?',
            [$viewer,$viewer,$viewer,$viewer,self::NOTICE_SIZE + 1,$offset]);
    }

    public function unreadCount(int $viewer): int
    {
        return (int)$this->rows('SELECT COUNT(*) AS total' . self::NOTICE_FILTER . ' AND n.id>v.notice_cursor',
            [$viewer,$viewer,$viewer,$viewer])[0]['total'];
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
                $this->saveProfile($viewer, $input);
                break;
            case 'follow':
            case 'unfollow':
                $this->changeFollow($action, $viewer, $target);
                break;
            case 'like':
            case 'unlike':
                $this->changeLike($action, $viewer, $target, $post);
                break;
            case 'comment':
                $this->addComment($viewer, $target, $input, $post);
                break;
            case 'share':
                $this->share($target, $post);
                break;
            case 'message':
                $this->sendMessage($viewer, $target, $input);
                break;
            case 'read':
                $this->markRead($viewer);
                break;
            default:
                throw new DomainException('Action unavailable.');
        }
    }

    private function saveProfile(int $viewer, array $input): void
    {
        $display = Input::text($input['display'] ?? '', 'Display name', Input::DISPLAY_LIMIT);
        $bio = Input::text($input['bio'] ?? '', 'Bio', Input::BIO_LIMIT, false);
        $audience = Input::choice($input['privacy'] ?? null, ['members','mutual','private']);
        $favorite = ($input['favorite'] ?? '') === '' ? null : Input::id($input['favorite']);
        if ($favorite && !$this->rows('SELECT id FROM sections WHERE id=?', [$favorite])) {
            throw new DomainException('Choose an available community.');
        }
        Database::execute($this->db, 'UPDATE users SET display=?,bio=?,profile_visibility=?,favorite_section=? WHERE id=?',
            [$display,$bio,$audience,$favorite,$viewer]);
    }

    private function changeFollow(string $action, int $viewer, int $target): void
    {
        if ($target === $viewer || !$this->rows(
            "SELECT id FROM users WHERE id=? AND suspended=0 AND password IS NOT NULL AND role='member'", [$target]
        )) throw new DomainException('This member is unavailable.');
        if ($action === 'follow') {
            Database::execute($this->db, 'INSERT IGNORE INTO follows VALUES (?,?)', [$viewer,$target]);
            if ($this->db->affected_rows) $this->notify($target,$viewer,'follow');
        } else {
            Database::execute($this->db, 'DELETE FROM follows WHERE user_id=? AND target_id=?', [$viewer,$target]);
        }
    }

    private function changeLike(string $action, int $viewer, int $target, array $post): void
    {
        if ($action === 'like') {
            Database::execute($this->db, 'INSERT IGNORE INTO likes VALUES (?,?)', [$viewer,$target]);
            if ($this->db->affected_rows) $this->notify((int)$post['user_id'],$viewer,'like',$target);
        } else {
            Database::execute($this->db, 'DELETE FROM likes WHERE user_id=? AND post_id=?', [$viewer,$target]);
        }
    }

    private function addComment(int $viewer, int $target, array $input, array $post): void
    {
        if (!$this->settings(true)['comments']) throw new DomainException('New comments are disabled.');
        $content = Input::text($input['content'] ?? '', 'Comment', Input::COMMENT_LIMIT);
        Database::execute($this->db, 'INSERT INTO comments (user_id,post_id,content) VALUES (?,?,?)',
            [$viewer,$target,$content]);
        $this->notify((int)$post['user_id'],$viewer,'comment',$target);
    }

    private function share(int $target, array $post): void
    {
        if ($post['visibility'] === 'private') throw new DomainException('An only-me post cannot be shared.');
        Database::execute($this->db, 'UPDATE posts SET shares=shares+1 WHERE id=?', [$target]);
    }

    private function sendMessage(int $viewer, int $target, array $input): void
    {
        if (!$this->settings(true)['messaging'] || !$this->mutual($viewer,$target)) {
            throw new DomainException('Messaging requires mutual follows and an enabled inbox.');
        }
        $content = Input::text($input['content'] ?? '', 'Message', Input::MESSAGE_LIMIT);
        Database::execute($this->db, 'INSERT INTO messages (sender_id,recipient_id,content) VALUES (?,?,?)',
            [$viewer,$target,$content]);
        $this->notify($target,$viewer,'message');
    }

    private function markRead(int $viewer): void
    {
        Database::execute($this->db, 'UPDATE users SET notice_cursor=
            GREATEST(notice_cursor, COALESCE((SELECT MAX(id) FROM notices WHERE recipient_id=?),0)) WHERE id=?',
            [$viewer,$viewer]);
    }

    private function notify(int $recipient, int $actor, string $kind, ?int $post = null): void
    {
        if ($recipient === $actor) return;
        Database::execute($this->db, 'INSERT INTO notices (recipient_id,actor_id,kind,post_id) VALUES (?,?,?,?)',
            [$recipient,$actor,$kind,$post]);
    }
}
