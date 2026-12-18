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

    
    public function communities(): array
    {
        return $this->social->rows('SELECT s.*, (SELECT COUNT(*) FROM posts p WHERE p.section_id=s.id)
            AS post_count FROM sections s ORDER BY s.name, s.id');
    }

    public function saveCommunity(?int $id, array $input, ?array $file, ?array $iconFile = null, int $actor = 0): int
    {
        $name = Input::text($input['name'] ?? null, 'Community name', 40);
        $description = Input::text($input['description'] ?? null, 'Description', 240);
        $category = Input::text($input['category'] ?? '', 'Category', 60, false);
        $newImage = $oldImage = $image = $newIcon = $oldIcon = $icon = null;
        $rules = Input::text($input['rules'] ?? '', 'Rules', 1500, false);
        $listed = (int)(Input::choice($input['listing'] ?? 'listed', ['listed','unlisted']) === 'listed');

        $this->db->begin_transaction();
        try {
            if ($id !== null) {
                $community = $this->social->rows('SELECT image,icon_image FROM sections WHERE id=? FOR UPDATE', [$id])[0]
                    ?? throw new HttpError('Community unavailable.', 404);
                $oldImage = $community['image'];
                $oldIcon = $community['icon_image'];
            }

            $newImage = Media::save($file, true);
            $newIcon = Media::save($iconFile,true);
            $icon = $newIcon ?? (isset($input['remove_icon']) ? null : $oldIcon);
            $image = $newImage ?? (isset($input['remove_image']) ? null : $oldImage);

            if ($id === null) {
                Database::execute($this->db,
                    'INSERT INTO sections (name,description,category,image,icon_image,rules,listed,owner_id) VALUES (?,?,?,?,?,?,?,?)',
                    [$name,$description,$category ?: null,$image,$icon,$rules,$listed,$actor ?: null]);
                $id = (int)$this->db->insert_id;
                if ($actor) Database::execute($this->db,'INSERT INTO community_members (section_id,user_id) VALUES (?,?)',[$id,$actor]);
            } else {
                Database::execute($this->db,
                    'UPDATE sections SET name=?,description=?,category=?,image=?,icon_image=?,rules=?,listed=? WHERE id=?',
                    [$name,$description,$category ?: null,$image,$icon,$rules,$listed,$id]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollback();
            Media::remove($newImage);
            Media::remove($newIcon);
            if ($error instanceof mysqli_sql_exception && (int)$error->getCode() === 1062) {
                throw new DomainException('That community name is already in use.');
            }
            throw $error;
        }

        if ($image !== $oldImage) Media::remove($oldImage);
        if ($icon !== $oldIcon) Media::remove($oldIcon);
        return $id;
    }

    public function deleteCommunity(int $id): void
    {
        $image = $icon = null;
        $this->social->transact(function () use ($id, &$image, &$icon) {
            $community = $this->social->rows('SELECT image,icon_image FROM sections WHERE id=? FOR UPDATE', [$id])[0]
                ?? throw new HttpError('Community unavailable.', 404);
            if ($this->social->rows('SELECT id FROM posts WHERE section_id=? LIMIT 1 FOR UPDATE', [$id])) {
                throw new DomainException('This community still has posts. Its posts and community were kept.');
            }

            Database::execute($this->db, 'UPDATE users SET favorite_section=NULL WHERE favorite_section=?', [$id]);
            Database::execute($this->db, 'DELETE FROM section_fields WHERE section_id=?', [$id]);
            Database::execute($this->db, 'DELETE FROM sections WHERE id=?', [$id]);
            $image = $community['image'];
            $icon = $community['icon_image'];
        });
        Media::remove($image);
        Media::remove($icon);
    }

    public function postAction(string $action, int $viewer, int $id, array $input, array $post): void
    {
        if ($action === 'report-post') {
            if ((int)$post['user_id'] === $viewer) throw new DomainException('You cannot report your own post.');
            $reason = Input::text($input['reason'] ?? null,'Reason',320);
            Database::execute($this->db,'INSERT IGNORE INTO post_reports (post_id,reporter_id,reason) VALUES (?,?,?)',[$id,$viewer,$reason]);
            return;
        }
        $sql = $action === 'bookmark' ? 'INSERT IGNORE INTO bookmarks (user_id,post_id) VALUES (?,?)'
            : 'DELETE FROM bookmarks WHERE user_id=? AND post_id=?';
        Database::execute($this->db,$sql,[$viewer,$id]);
    }

    public function reports(): array
    {
        return $this->social->rows('SELECT r.*,p.title,u.username FROM post_reports r JOIN posts p ON p.id=r.post_id
            JOIN users u ON u.id=r.reporter_id WHERE r.reviewed_at IS NULL ORDER BY r.id LIMIT 100');
    }

    public function resolveReport(int $id): void
    {
        Database::execute($this->db,'UPDATE post_reports SET reviewed_at=CURRENT_TIMESTAMP WHERE id=? AND reviewed_at IS NULL',[$id]);
    }

    public function auditLog(): array
    {
        return $this->social->rows('SELECT l.*,u.username FROM moderation_log l LEFT JOIN users u ON u.id=l.actor_id
            ORDER BY l.id DESC LIMIT 50');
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
                    $profile = $this->social->rows('SELECT avatar_image,cover_image FROM users WHERE id=?',[$id])[0];
                    array_push($media,['media'=>$profile['avatar_image']],['media'=>$profile['cover_image']]);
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
