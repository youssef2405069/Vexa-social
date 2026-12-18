<?php

final class Admin
{
    public function __construct(private mysqli $db, private Social $social) {}

    public function members(): array
    {
        return $this->social->rows("SELECT id,username,display,suspended,created_at FROM users
            WHERE role='member' AND password IS NOT NULL ORDER BY id DESC");
    }

    public function content(): array
    {
        return [
            'posts' => $this->social->rows('SELECT p.id,p.title,p.hidden,u.username FROM posts p
                JOIN users u ON u.id=p.user_id ORDER BY p.id DESC'),
            'comments' => $this->social->rows('SELECT c.id,c.content,c.hidden,u.username FROM comments c
                JOIN users u ON u.id=c.user_id ORDER BY c.id DESC'),
        ];
    }

    
    public function report(): array
    {
        return [
            'totals' => $this->social->rows("SELECT
                (SELECT COUNT(*) FROM users WHERE password IS NOT NULL AND role='member'
                    AND created_at>=CURRENT_TIMESTAMP-INTERVAL 30 DAY) AS members,
                (SELECT COUNT(*) FROM posts p JOIN users u ON u.id=p.user_id WHERE u.password IS NOT NULL
                    AND p.created_at>=CURRENT_TIMESTAMP-INTERVAL 30 DAY) AS posts,
                (SELECT COUNT(*) FROM messages WHERE created_at>=CURRENT_TIMESTAMP-INTERVAL 30 DAY) AS messages")[0],
            'popular' => $this->social->rows("SELECT p.title, p.shares,
                (SELECT COUNT(*) FROM likes l JOIN users lu ON lu.id=l.user_id
                    WHERE l.post_id=p.id AND lu.suspended=0) AS likes,
                (SELECT COUNT(*) FROM comments c JOIN users cu ON cu.id=c.user_id
                    WHERE c.post_id=p.id AND c.hidden=0 AND cu.suspended=0) AS comments
                FROM posts p JOIN users u ON u.id=p.user_id WHERE p.visibility IN ('public','members')
                    AND p.hidden=0 AND u.suspended=0 AND u.password IS NOT NULL
                    AND p.created_at>=CURRENT_TIMESTAMP-INTERVAL 30 DAY
                ORDER BY (likes+comments+p.shares) DESC,p.id DESC LIMIT 10"),
        ];
    }

    public function update(string $action, array $input): void
    {
        if ($action === 'features') {
            foreach (['comments','messaging'] as $feature) {
                if (isset($input[$feature]) && $input[$feature] !== 'on') {
                    throw new DomainException('Choose valid feature settings.');
                }
            }
            Database::execute($this->db, 'UPDATE settings SET comments=?,messaging=? WHERE id=1',
                [(int)isset($input['comments']),(int)isset($input['messaging'])]);
            return;
        }
        $id = Input::id($input['id'] ?? null);
        if (in_array($action, ['delete-member','suspend','reactivate'], true)) {
            $media = [];
            $this->social->transact(function () use ($action,$id,&$media) {
                if (!$this->social->rows("SELECT id FROM users WHERE id=? AND role='member'
                    AND password IS NOT NULL FOR UPDATE", [$id])) {
                    throw new HttpError('Registered member unavailable.', 404);
                }
                if ($action === 'delete-member') {
                    $media = $this->social->rows('SELECT media FROM posts WHERE user_id=? FOR UPDATE', [$id]);
                    Database::execute($this->db, 'DELETE FROM users WHERE id=?', [$id]);
                } else {
                    Database::execute($this->db, 'UPDATE users SET suspended=? WHERE id=?',
                        [(int)($action === 'suspend'),$id]);
                }
            });
            foreach ($media as $row) Media::remove($row['media']);
            return;
        }
        $table = in_array($action, ['hide-post','restore-post'], true) ? 'posts' : 'comments';
        $this->social->transact(function () use ($table,$id,$action) {
            if (!$this->social->rows("SELECT id FROM $table WHERE id=? FOR UPDATE", [$id])) {
                throw new HttpError('Content unavailable.', 404);
            }
            Database::execute($this->db, "UPDATE $table SET hidden=? WHERE id=?",
                [(int)str_starts_with($action, 'hide-'),$id]);
        });
    }
}
