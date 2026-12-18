<?php

final class Social
{
    public const THREAD_SIZE = 50;
    public const NOTICE_SIZE = 50;

    // Username is public; display name and bio use the same privacy rule.
    public const DETAILS = "(u.id=? OR (? > 0 AND
        (u.profile_visibility='members' OR (u.profile_visibility='mutual' AND EXISTS (
            SELECT 1 FROM follows f JOIN follows r
            ON r.user_id=f.target_id AND r.target_id=f.user_id
            WHERE f.user_id=? AND f.target_id=u.id)))))";

    private const NOTICE_FILTER = ' FROM notices n
        JOIN users a ON a.id=n.actor_id JOIN users v ON v.id=n.recipient_id
        LEFT JOIN posts p ON p.id=n.post_id LEFT JOIN users u ON u.id=p.user_id
        WHERE n.recipient_id=? AND a.suspended=0 AND (n.comment_id IS NULL OR EXISTS(SELECT 1 FROM comments c WHERE c.id=n.comment_id AND c.hidden=0))
        AND (n.kind<>\'message\' OR (EXISTS(SELECT 1 FROM settings st WHERE st.id=1 AND st.messaging=1)
          AND EXISTS(SELECT 1 FROM follows f JOIN follows r ON r.user_id=f.target_id
            AND r.target_id=f.user_id WHERE f.user_id=n.recipient_id AND f.target_id=n.actor_id))) AND (n.post_id IS NULL OR (' . Posts::AUDIENCE . '))';
    public function __construct(private mysqli $db) {}

    public function rows(string $sql, array $args = []): array
    {
        return Database::execute($this->db, $sql, $args)->fetch_all(MYSQLI_ASSOC);
    }

    public function settings(bool $lock = false): array
    {
        return $this->rows('SELECT comments, messaging FROM settings WHERE id=1' . ($lock ? ' FOR UPDATE' : ''))[0];
    }

    public function people(int $viewer, string $query = '', string $sort = 'name', int $target = 0, bool $following = false): array
    {
        $relation = $following ? 'f.user_id=? AND f.target_id=u.id' : 'f.target_id=? AND f.user_id=u.id';
        $order = $sort === 'popular' ? 'followers DESC,u.username' : 'u.username';
        return $this->rows("SELECT u.id,u.username,
            CASE WHEN " . self::DETAILS . " THEN u.display ELSE u.username END AS display,
            (SELECT COUNT(*) FROM follows f JOIN users a ON a.id=f.user_id WHERE f.target_id=u.id AND a.suspended=0) AS followers,
            EXISTS(SELECT 1 FROM follows f WHERE f.user_id=? AND f.target_id=u.id) AS following
            FROM users u WHERE (u.id<>? OR ?>0) AND u.role='member' AND u.password IS NOT NULL
            AND u.suspended=0 AND (?=0 OR EXISTS(SELECT 1 FROM follows f WHERE $relation))
            AND (?='' OR LOCATE(?,u.username)>0 OR (" . self::DETAILS . " AND LOCATE(?,u.display)>0))
            ORDER BY $order LIMIT 60",
            [$viewer,$viewer,$viewer,$viewer,$viewer,$target,$target,$target,$query,$query,$viewer,$viewer,$viewer,$query]);
    }

    public function profile(int $target, int $viewer): array
    {
        $person = $this->rows("SELECT u.id,u.username,u.display,u.bio,u.created_at,u.avatar_image,u.cover_image,
            " . self::DETAILS . " AS details,
            (u.password IS NOT NULL AND u.role='member') AS followable FROM users u
            WHERE u.id=? AND u.suspended=0", [$viewer,$viewer,$viewer,$target])[0]
            ?? throw new HttpError('Profile unavailable.', 404);
        $person['following'] = (bool)$this->rows('SELECT 1 FROM follows WHERE user_id=? AND target_id=?', [$viewer,$target]);
        if (!$person['details']) {
            $person['display'] = $person['username'];
            $person['bio'] = '';
            $person['avatar_image'] = $person['cover_image'] = $person['created_at'] = null;
        }
        $person += $this->rows('SELECT
            (SELECT COUNT(*) FROM follows f JOIN users a ON a.id=f.user_id WHERE f.target_id=? AND a.suspended=0) AS followers,
            (SELECT COUNT(*) FROM follows f JOIN users a ON a.id=f.target_id WHERE f.user_id=? AND a.suspended=0) AS following_count',
            [$target,$target])[0];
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
        return $this->rows('SELECT id,sender_id,content,created_at,read_at FROM messages
            WHERE (sender_id=? AND recipient_id=? AND sender_deleted=0)
               OR (sender_id=? AND recipient_id=? AND recipient_deleted=0)
            ORDER BY id DESC LIMIT ? OFFSET ?', [$viewer,$target,$target,$viewer,self::THREAD_SIZE + 1,$offset]);
    }

    public function readThread(int $viewer, int $target, int $last): void
    {
        Database::execute($this->db,'UPDATE messages SET read_at=CURRENT_TIMESTAMP
            WHERE sender_id=? AND recipient_id=? AND id<=? AND read_at IS NULL AND recipient_deleted=0',[$target,$viewer,$last]);
    }

    public function peers(int $viewer, string $query = ''): array
    {
        return $this->rows('SELECT u.id,u.username,m.content AS preview,m.created_at,
             (SELECT COUNT(*) FROM messages x WHERE x.sender_id=u.id AND x.recipient_id=?
                AND x.read_at IS NULL AND x.recipient_deleted=0) AS unread
             FROM follows f JOIN follows r ON r.user_id=f.target_id AND r.target_id=f.user_id
             JOIN users u ON u.id=f.target_id LEFT JOIN messages m ON m.id=(SELECT MAX(x.id) FROM messages x
                 WHERE (x.sender_id=? AND x.recipient_id=u.id AND x.sender_deleted=0)
                    OR (x.sender_id=u.id AND x.recipient_id=? AND x.recipient_deleted=0))
             WHERE f.user_id=? AND u.suspended=0 AND (?=0 OR LOCATE(?,u.username)>0 OR LOCATE(?,m.content)>0)
             ORDER BY m.id DESC,u.username LIMIT 80',[$viewer,$viewer,$viewer,$viewer,(int)($query !== ''),$query,$query]);
    }

    public function deleteMessage(int $viewer, int $id): int
    {
        $entry = $this->rows('SELECT sender_id,recipient_id FROM messages WHERE id=?
            AND ((sender_id=? AND sender_deleted=0) OR (recipient_id=? AND recipient_deleted=0))',[$id,$viewer,$viewer])[0]
            ?? throw new HttpError('Message unavailable.',404);
        $mine = (int)$entry['sender_id'] === $viewer;
        $target = (int)$entry[$mine ? 'recipient_id' : 'sender_id'];
        if (!$this->mutual($viewer,$target)) throw new HttpError('Conversation unavailable.',403);
        Database::execute($this->db, 'UPDATE messages SET ' . ($mine ? 'sender_deleted' : 'recipient_deleted') . '=1 WHERE id=?',[$id]);
        return $target;
    }

    public function notices(int $viewer, int $offset = 0): array
    {
        return $this->rows('SELECT n.id,n.kind,n.post_id,n.section_id,n.comment_id,n.actor_id,n.created_at,a.username,
            (n.id>v.notice_cursor AND n.read_at IS NULL) AS unread'
            . self::NOTICE_FILTER . ' ORDER BY n.id DESC LIMIT ? OFFSET ?',
            [$viewer,$viewer,$viewer,$viewer,self::NOTICE_SIZE + 1,$offset]);
    }

    public function unreadCount(int $viewer): int
    {
        return (int)$this->rows('SELECT COUNT(*) AS total' . self::NOTICE_FILTER . ' AND n.id>v.notice_cursor AND n.read_at IS NULL',
            [$viewer,$viewer,$viewer,$viewer])[0]['total'];
    }

    public function changeNotice(string $action, int $viewer, int $id): void
    {
        $sql = $action === 'dismiss-notice' ? 'DELETE FROM notices' : 'UPDATE notices SET read_at=CURRENT_TIMESTAMP';
        Database::execute($this->db,$sql . ' WHERE id=? AND recipient_id=?',[$id,$viewer]);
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

    public function saveProfile(int $viewer, array $input, array $files = []): void
    {
        $display = Input::text($input['display'] ?? '', 'Display name', Input::DISPLAY_LIMIT);
        $bio = Input::text($input['bio'] ?? '', 'Bio', Input::BIO_LIMIT, false);
        $audience = Input::choice($input['privacy'] ?? null, ['members','mutual','private']);
        $favorite = ($input['favorite'] ?? '') === '' ? null : Input::id($input['favorite']);
        if ($favorite && !$this->rows('SELECT id FROM sections WHERE id=?', [$favorite])) {
            throw new DomainException('Choose an available community.');
        }
        $avatar = $cover = null;
        $this->db->begin_transaction();
        try {
            $existing = $this->rows('SELECT avatar_image,cover_image FROM users WHERE id=? AND suspended=0 FOR UPDATE',[$viewer])[0]
                ?? throw new HttpError('Profile unavailable.',404);
            $avatar = Media::save($files['avatar'] ?? null,true);
            $cover = Media::save($files['cover'] ?? null,true);
            $newAvatar = $avatar ?? (isset($input['remove_avatar']) ? null : $existing['avatar_image']);
            $newCover = $cover ?? (isset($input['remove_cover']) ? null : $existing['cover_image']);
            Database::execute($this->db, 'UPDATE users SET display=?,bio=?,profile_visibility=?,favorite_section=?,avatar_image=?,cover_image=? WHERE id=?',
                [$display,$bio,$audience,$favorite,$newAvatar,$newCover,$viewer]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollback();
            Media::remove($avatar);
            Media::remove($cover);
            throw $error;
        }
        if ($newAvatar !== $existing['avatar_image']) Media::remove($existing['avatar_image']);
        if ($newCover !== $existing['cover_image']) Media::remove($existing['cover_image']);
    }

    public function saveNoticePreferences(int $viewer, array $input): void
    {
        $muted = array_intersect(['follow','like','comment','message','mention','reply','join','announcement'],
            array_filter($input,'is_string'));
        Database::execute($this->db,'UPDATE users SET muted_notices=? WHERE id=?',[implode(',',$muted),$viewer]);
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
        $parent = !empty($input['parent']) ? Input::id($input['parent']) : null;
        $parentUser = 0;
        if ($parent) {
            $row = $this->rows('SELECT c.user_id FROM comments c JOIN users u ON u.id=c.user_id
                WHERE c.id=? AND c.post_id=? AND c.hidden=0 AND u.suspended=0 FOR UPDATE',[$parent,$target])[0]
                ?? throw new DomainException('This comment is unavailable.');
            $parentUser = (int)$row['user_id'];
        }
        Database::execute($this->db, 'INSERT INTO comments (user_id,post_id,content,parent_id) VALUES (?,?,?,?)',
            [$viewer,$target,$content,$parent]);
        $comment = (int)$this->db->insert_id;
        $author = (int)$post['user_id'];
        $this->notify($author,$viewer,$author === $parentUser ? 'reply' : 'comment',$target,comment: $comment);
        if ($parentUser && $author !== $parentUser) $this->notify($parentUser,$viewer,'reply',$target,comment: $comment);
        $this->mention($content,$viewer,$target,[$author,$parentUser],$comment);
    }

    public function deleteComment(int $viewer, int $comment): int
    {
        $row = $this->rows('SELECT post_id FROM comments WHERE id=? AND user_id=?',[$comment,$viewer])[0]
            ?? throw new HttpError('Only the author can delete this comment.',403);
        Database::execute($this->db,'DELETE FROM comments WHERE id=? AND user_id=?',[$comment,$viewer]);
        return (int)$row['post_id'];
    }

    public function mention(string $content, int $actor, int $post, array $skip = [], ?int $comment = null): void
    {
        preg_match_all('/(?<![a-z0-9_@])@([a-z0-9_]{3,30})/i',$content,$matches);
        foreach (array_slice(array_unique(array_map('strtolower',$matches[1])),0,15) as $username) {
            $row = $this->rows('SELECT id FROM users WHERE username=? AND suspended=0 AND password IS NOT NULL',[$username])[0] ?? null;
            $recipient = (int)($row['id'] ?? 0);
            if ($recipient && !in_array($recipient,$skip,true)) {
                $this->notify($recipient,$actor,'mention',$post,comment: $comment);
            }
        }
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

    public function announce(int $section, int $viewer, int $post): void
    {
        Database::execute($this->db, "INSERT INTO notices (recipient_id,actor_id,kind,post_id,section_id)
            SELECT u.id,?,'announcement',?,? FROM community_members cm JOIN users u ON u.id=cm.user_id
            WHERE cm.section_id=? AND cm.user_id<>? AND u.suspended=0 AND u.password IS NOT NULL
            AND FIND_IN_SET('announcement',u.muted_notices)=0",[$viewer,$post,$section,$section,$viewer]);
    }

    public function notify(int $recipient, int $actor, string $kind, ?int $post = null, ?int $section = null, ?int $comment = null): void
    {
        if ($recipient === $actor) return;
        if (in_array($kind,['follow','like'],true) && $this->rows('SELECT id FROM notices
            WHERE recipient_id=? AND actor_id=? AND kind=? AND COALESCE(post_id,0)=COALESCE(?,0)
            LIMIT 1',[$recipient,$actor,$kind,$post])) return;
        Database::execute($this->db, 'INSERT INTO notices (recipient_id,actor_id,kind,post_id,section_id,comment_id)
            SELECT id,?,?,?,?,? FROM users WHERE id=? AND suspended=0 AND password IS NOT NULL
            AND FIND_IN_SET(?,muted_notices)=0',[$actor,$kind,$post,$section,$comment,$recipient,$kind]);
    }
}
